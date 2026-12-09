<?php

namespace App\Http\Controllers;

use App\Enums\EventRole;
use App\Mail\EventInvitationMail;
use App\Mail\PasswordSetupMail;
use App\Models\Event;
use App\Models\EventInvitation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EventInvitationController extends Controller
{
    public function store(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeEventAccess($event, 'members');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'role' => ['required', Rule::enum(EventRole::class)],
        ]);

        $email = mb_strtolower(trim($data['email']));

        $hasActiveInvitation = $event->invitations()
            ->where('email', $email)
            ->whereNull('accepted_at')
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->exists();

        if ($hasActiveInvitation) {
            return back()
                ->withErrors(['email' => 'Undangan aktif sudah dikirim ke email ini.'])
                ->withInput();
        }

        $token = Str::random(64);

        $invitation = $event->invitations()->create([
            'invited_by' => $request->user()->id,
            'name' => $data['name'],
            'email' => $email,
            'role' => $data['role'],
            'token_hash' => EventInvitation::hashToken($token),
            'expires_at' => now()->addHours(24),
        ]);

        $link = route('invitations.show', ['token' => $token]);
        $sent = $this->sendInvitation($invitation, $link);

        return redirect()->route('members.index', $event)
            ->with($sent ? 'success' : 'error', $sent
                ? 'Undangan berhasil dibuat dan dikirim.'
                : 'Undangan dibuat, tetapi email gagal dikirim. Gunakan Kirim ulang.')
            ->with('invitation_link', $link)
            ->with('invitation_link_id', $invitation->id);
    }

    public function resend(Request $request, Event $event, string $invitation): RedirectResponse
    {
        $this->authorizeEventAccess($event, 'members');

        $invitation = $event->invitations()->findOrFail($invitation);

        if ($invitation->accepted_at !== null || $invitation->revoked_at !== null) {
            return back()->with('error', 'Undangan yang sudah diterima atau dicabut tidak dapat dikirim ulang.');
        }

        $token = Str::random(64);

        $invitation->forceFill([
            'token_hash' => EventInvitation::hashToken($token),
            'expires_at' => now()->addHours(24),
        ])->save();

        $link = route('invitations.show', ['token' => $token]);
        $sent = $this->sendInvitation($invitation, $link);

        return redirect()->route('members.index', $event)
            ->with($sent ? 'success' : 'error', $sent
                ? 'Undangan berhasil dikirim ulang.'
                : 'Email gagal dikirim. Periksa konfigurasi email.')
            ->with('invitation_link', $link)
            ->with('invitation_link_id', $invitation->id);
    }

    public function revoke(Request $request, Event $event, string $invitation): RedirectResponse
    {
        $this->authorizeEventAccess($event, 'members');

        $invitation = $event->invitations()->findOrFail($invitation);

        if ($invitation->accepted_at !== null) {
            return back()->with('error', 'Undangan yang sudah diterima tidak dapat dicabut.');
        }

        $invitation->forceFill(['revoked_at' => now()])->save();

        return redirect()->route('members.index', $event)
            ->with('success', 'Undangan berhasil dicabut.');
    }

    public function show(string $token): View
    {
        $invitation = EventInvitation::query()
            ->with(['event', 'invitedBy'])
            ->where('token_hash', EventInvitation::hashToken($token))
            ->firstOrFail();

        return view('invitations.show', [
            'invitation' => $invitation,
            'status' => $invitation->status(),
            'token' => $token,
        ]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $result = DB::transaction(function () use ($request, $token): array {
            $invitation = EventInvitation::query()
                ->where('token_hash', EventInvitation::hashToken($token))
                ->lockForUpdate()
                ->first();

            if ($invitation === null) {
                return ['error' => 'not_found'];
            }

            $invitation->loadMissing('event');

            if (! $invitation->isPending()) {
                return ['error' => 'invalid', 'message' => 'Undangan sudah kedaluwarsa, dicabut, atau pernah digunakan.'];
            }

            $email = mb_strtolower($invitation->email);
            $user = $request->user();
            $created = false;

            if ($user !== null) {
                if (mb_strtolower($user->email) !== $email) {
                    return ['error' => 'email_mismatch', 'message' => 'Email akun Anda tidak cocok dengan undangan ini.'];
                }
            } else {
                $existing = User::query()
                    ->whereRaw('LOWER(email) = ?', [$email])
                    ->lockForUpdate()
                    ->first();

                if ($existing !== null) {
                    return ['requires_login' => true];
                }

                $user = User::create([
                    'name' => $invitation->name,
                    'email' => $email,
                    'password' => Str::password(32),
                ]);

                $created = true;
            }

            $event = $invitation->event;

            if ($event->members()->whereKey($user->id)->exists()) {
                return ['error' => 'duplicate_membership', 'message' => 'Pengguna sudah menjadi anggota event ini.'];
            }

            $event->members()->attach($user->id, ['role' => $invitation->role->value]);

            $invitation->forceFill([
                'accepted_at' => now(),
                'accepted_by' => $user->id,
            ])->save();

            return [
                'user' => $user,
                'event' => $event,
                'created' => $created,
            ];
        });

        if (($result['error'] ?? null) === 'not_found') {
            abort(404);
        }

        if (isset($result['requires_login'])) {
            session()->put('url.intended', route('invitations.show', ['token' => $token]));

            return redirect()->route('login')
                ->with('success', 'Akun dengan email ini sudah ada. Masuk untuk menerima undangan.');
        }

        if (isset($result['error'])) {
            return redirect()->route('invitations.show', ['token' => $token])
                ->with('error', $result['message']);
        }

        /** @var User $user */
        $user = $result['user'];
        /** @var Event $event */
        $event = $result['event'];

        if ($result['created']) {
            $this->sendPasswordSetup($user);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('events.show', $event)
            ->with('success', 'Anda berhasil bergabung ke tim event.');
    }

    private function sendInvitation(EventInvitation $invitation, string $link): bool
    {
        try {
            $invitation->loadMissing(['event', 'invitedBy']);

            Mail::to($invitation->email)->send(new EventInvitationMail($invitation, $link));

            return true;
        } catch (\Throwable $exception) {
            Log::error('Gagal mengirim undangan tim', [
                'invitation_id' => $invitation->id,
                'message' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    private function sendPasswordSetup(User $user): void
    {
        try {
            $link = URL::temporarySignedRoute('password.setup', now()->addDay(), [
                'user' => $user->id,
            ]);

            Mail::to($user->email)->send(new PasswordSetupMail($user, $link));
        } catch (\Throwable $exception) {
            Log::error('Gagal mengirim tautan atur kata sandi', [
                'user_id' => $user->id,
                'message' => $exception->getMessage(),
            ]);
        }
    }
}
