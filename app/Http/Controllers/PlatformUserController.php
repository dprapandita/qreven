<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PlatformUserController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();

        $users = User::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('platform.users.index', compact('users', 'search'));
    }

    public function suspend(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        abort_if($user->isSuperAdmin(), 422, 'Akun Super Admin tidak dapat ditangguhkan dari panel.');

        if (! $user->isActive()) {
            return back()->with('success', 'Akun ini sudah ditangguhkan.');
        }

        DB::transaction(function () use ($request, $user, $data): void {
            $user->forceFill([
                'is_active' => false,
                'suspended_at' => now(),
                'suspension_reason' => $data['reason'],
            ])->save();

            AuditLog::record(
                $request->user(),
                'user.suspended',
                $user,
                $data['reason'],
                ['is_active' => true],
                ['is_active' => false],
            );
        });

        return back()->with('success', 'Akun pengguna berhasil ditangguhkan.');
    }

    public function restore(Request $request, User $user): RedirectResponse
    {
        if ($user->isActive()) {
            return back()->with('success', 'Akun ini sudah aktif.');
        }

        DB::transaction(function () use ($request, $user): void {
            $reason = $user->suspension_reason;

            $user->forceFill([
                'is_active' => true,
                'suspended_at' => null,
                'suspension_reason' => null,
            ])->save();

            AuditLog::record(
                $request->user(),
                'user.restored',
                $user,
                $reason,
                ['is_active' => false],
                ['is_active' => true],
            );
        });

        return back()->with('success', 'Akun pengguna berhasil diaktifkan kembali.');
    }
}
