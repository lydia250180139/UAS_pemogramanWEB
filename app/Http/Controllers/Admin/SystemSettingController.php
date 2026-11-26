<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SystemSettingController extends Controller
{
    public function index(): View
    {
        return view('admin.settings.index', [
            'settings' => SystemSetting::with('updater')->orderBy('key')->get(),
            'groupConfig' => config('nextrack'),
        ]);
    }

    public function update(Request $request, AuditLogService $auditLogService): RedirectResponse
    {
        $validated = $request->validate([
            'delay_threshold_hours' => ['required', 'numeric', 'min:1', 'max:72'],
        ]);

        SystemSetting::updateOrCreate(
            ['key' => 'delay_threshold_hours'],
            [
                'value' => (string) $validated['delay_threshold_hours'],
                'description' => 'Group A delay threshold in hours',
                'updated_by' => $request->user()->id,
            ]
        );

        $auditLogService->log(
            $request->user(),
            'SYSTEM_SETTING_UPDATED',
            'SystemSetting',
            null,
            "Updated delay_threshold_hours to {$validated['delay_threshold_hours']} hours.",
            ['delay_threshold_hours' => $validated['delay_threshold_hours']],
            $request
        );

        return back()->with('success', 'System configuration updated.');
    }
}
