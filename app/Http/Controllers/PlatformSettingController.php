<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PlatformSetting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PlatformSettingController extends Controller
{
    public function edit(): View
    {
        $settings = PlatformSetting::query()->findOrFail(1);

        return view('platform.settings.edit', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'platform_name' => ['required', 'string', 'max:100'],
            'support_email' => ['nullable', 'email', 'max:255'],
            'support_url' => ['nullable', 'url', 'regex:/^https?:\\/\\//i', 'max:2048'],
        ]);

        DB::transaction(function () use ($request, $data): void {
            $settings = PlatformSetting::query()->lockForUpdate()->findOrFail(1);
            $oldValues = $settings->only(['platform_name', 'support_email', 'support_url']);
            $settings->fill($data);
            $settings->updated_by = $request->user()->id;
            $settings->save();

            AuditLog::record(
                $request->user(),
                'platform.settings.updated',
                $settings,
                null,
                $oldValues,
                $settings->only(['platform_name', 'support_email', 'support_url']),
            );
        });

        return redirect()->route('platform.settings.edit')
            ->with('success', 'Pengaturan platform berhasil disimpan.');
    }
}
