<?php

namespace App\Http\Controllers;

use App\Enums\EventRole;
use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EventMemberController extends Controller
{
    public function index(
        Request $request,
        Event $event
    ): Collection|View {
        $this->authorizeEventAccess($event, 'members');

        $members = $event->members()->orderBy('name')->get();

        if ($request->expectsJson()) {
            return $members;
        }

        $roles = EventRole::cases();
        $invitations = $event->invitations()
            ->with(['invitedBy', 'acceptedBy'])
            ->latest()
            ->get();

        return view('members.index', compact('event', 'members', 'roles', 'invitations'));
    }

    public function store(Request $request, Event $event): JsonResponse|RedirectResponse
    {
        $this->authorizeEventAccess($event, 'members');

        $isUi = $request->boolean('_ui');

        $data = $request->validate([
            'user_id' => ['required_without:email', 'nullable', 'uuid', 'exists:users,id'],
            'email' => ['required_without:user_id', 'nullable', 'email', 'exists:users,email'],
            'role' => ['required', Rule::enum(EventRole::class)],
        ]);

        $user = ! empty($data['user_id'])
            ? User::query()->findOrFail($data['user_id'])
            : User::query()->where('email', $data['email'])->firstOrFail();

        if ($event->isOwnedBy($user)) {
            if ($isUi) {
                return back()->withErrors(['email' => 'Pemilik event tidak perlu menjadi anggota.'])->withInput();
            }

            abort(422, 'Pemilik event tidak perlu menjadi anggota.');
        }

        if ($event->members()->whereKey($user->id)->exists()) {
            if ($isUi) {
                return back()->withErrors(['email' => 'Pengguna sudah menjadi anggota event.'])->withInput();
            }

            abort(422, 'Pengguna sudah menjadi anggota event.');
        }

        $event->members()->attach($user->id, ['role' => $data['role']]);

        if ($isUi) {
            return redirect()->route('members.index', $event)
                ->with('success', 'Anggota tim berhasil ditambahkan.');
        }

        return response()->json([
            'message' => 'Anggota event ditambahkan',
            'data' => $event->members()->whereKey($user->id)->firstOrFail(),
        ], 201);
    }

    public function destroy(Request $request, Event $event, string $user): JsonResponse|RedirectResponse
    {
        $this->authorizeEventAccess($event, 'members');

        $member = User::query()->findOrFail($user);

        abort_if($event->isOwnedBy($member), 422, 'Pemilik event tidak dapat dihapus dari anggota.');
        abort_unless($event->members()->whereKey($member->id)->exists(), 404);

        $event->members()->detach($member->id);

        if ($request->boolean('_ui')) {
            return redirect()->route('members.index', $event)
                ->with('success', 'Anggota tim berhasil dihapus.');
        }

        return response()->json([
            'message' => 'Anggota event dihapus',
        ]);
    }
}
