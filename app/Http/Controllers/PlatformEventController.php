<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Event;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PlatformEventController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();
        $status = $request->string('status')->toString();

        $events = Event::query()
            ->with('user')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('nama_event', 'like', '%'.$search.'%')
                        ->orWhere('subdomain', 'like', '%'.$search.'%')
                        ->orWhereHas('user', function ($userQuery) use ($search): void {
                            $userQuery->where('name', 'like', '%'.$search.'%')
                                ->orWhere('email', 'like', '%'.$search.'%');
                        });
                });
            })
            ->when($status === 'suspended', fn ($query) => $query->where('is_suspended', true))
            ->when($status === 'active', fn ($query) => $query->where('is_suspended', false))
            ->when(in_array($status, ['draft', 'published'], true), fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('platform.events.index', compact('events', 'search', 'status'));
    }

    public function suspend(Request $request, Event $event): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        if ($event->is_suspended) {
            return back()->with('success', 'Event ini sudah ditangguhkan.');
        }

        DB::transaction(function () use ($request, $event, $data): void {
            $event->forceFill([
                'is_suspended' => true,
                'suspended_at' => now(),
                'suspension_reason' => $data['reason'],
            ])->save();

            AuditLog::record(
                $request->user(),
                'event.suspended',
                $event,
                $data['reason'],
                ['is_suspended' => false],
                ['is_suspended' => true],
            );
        });

        return back()->with('success', 'Event berhasil ditangguhkan dan halaman publik dinonaktifkan.');
    }

    public function restore(Request $request, Event $event): RedirectResponse
    {
        if (! $event->is_suspended) {
            return back()->with('success', 'Event ini sudah aktif.');
        }

        DB::transaction(function () use ($request, $event): void {
            $reason = $event->suspension_reason;

            $event->forceFill([
                'is_suspended' => false,
                'suspended_at' => null,
                'suspension_reason' => null,
            ])->save();

            AuditLog::record(
                $request->user(),
                'event.restored',
                $event,
                $reason,
                ['is_suspended' => true],
                ['is_suspended' => false],
            );
        });

        return back()->with('success', 'Event berhasil dipulihkan.');
    }
}
