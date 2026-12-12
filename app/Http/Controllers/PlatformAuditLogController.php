<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class PlatformAuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $action = $request->string('action')->trim()->toString();
        $subjectType = $request->string('subject_type')->trim()->toString();

        $logs = AuditLog::query()
            ->with('actor')
            ->when($action !== '', fn ($query) => $query->where('action', $action))
            ->when($subjectType !== '', fn ($query) => $query->where('subject_type', $subjectType))
            ->latest('created_at')
            ->paginate(30)
            ->withQueryString();

        return view('platform.audit-logs.index', compact('logs', 'action', 'subjectType'));
    }
}
