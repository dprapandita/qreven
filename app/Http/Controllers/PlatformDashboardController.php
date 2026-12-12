<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\PlatformSetting;
use App\Models\TicketOrder;
use App\Models\User;
use Illuminate\View\View;

class PlatformDashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('platform.dashboard', [
            'userCount' => User::query()->count(),
            'eventCount' => Event::query()->count(),
            'publishedEventCount' => Event::query()->where('status', 'published')->count(),
            'pendingOrderCount' => TicketOrder::query()
                ->where('status_pembayaran', 'pending')
                ->count(),
            'recentEvents' => Event::query()
                ->with('user')
                ->latest()
                ->limit(10)
                ->get(),
            'recentUsers' => User::query()
                ->latest()
                ->limit(10)
                ->get(),
            'settings' => PlatformSetting::query()->findOrFail(1),
        ]);
    }
}
