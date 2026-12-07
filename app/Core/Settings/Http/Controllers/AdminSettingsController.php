<?php

namespace App\Core\Settings\Http\Controllers;

use App\Core\Audit\Enums\AuditModule;
use App\Core\Audit\Models\AuditLog;
use App\Core\Settings\Actions\UpdateSchoolSettingsAction;
use App\Core\Settings\Http\Requests\UpdateSettingsRequest;
use App\Core\Settings\Models\SchoolSetting;
use App\Core\Settings\SchoolSettingService;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AdminSettingsController extends Controller
{
    public function show(SchoolSettingService $settingService): Response
    {
        $profile = $settingService->getProfileSettings();
        $geofence = $settingService->getGeofenceConfig();
        $defaults = SchoolSettingService::defaultValues();

        $latestAudit = AuditLog::query()
            ->with('user:id,name')
            ->where('module', AuditModule::Core)
            ->where('action', 'update_geofencing')
            ->latest('created_at')
            ->orderByDesc('id')
            ->first();

        $latestSetting = $latestAudit === null
            ? SchoolSetting::query()
                ->with('updater:id,name')
                ->whereNotNull('updated_by')
                ->latest('updated_at')
                ->orderByDesc('id')
                ->first()
            : null;

        $lastUpdatedAt = $latestAudit?->created_at ?? $latestSetting?->updated_at;
        $lastUpdatedBy = $latestAudit?->user?->name ?? $latestSetting?->updater?->name;

        return Inertia::render('Core/SettingsGeofence', [
            'settings' => [
                'school_name' => $profile['school_name'],
                'npsn' => $profile['npsn'],
                'address' => $profile['address'],
                'email' => $profile['email'],
                'phone' => $profile['phone'],
                'visi' => $profile['visi'],
                'misi' => $profile['misi'],
                'school_latitude' => UpdateSchoolSettingsAction::formatCoordinate($geofence['latitude']),
                'school_longitude' => UpdateSchoolSettingsAction::formatCoordinate($geofence['longitude']),
                'geofence_radius_meters' => $geofence['radiusMeters'],
                'max_gps_accuracy_meters' => $geofence['maxAccuracyMeters'],
                'check_in_time' => $geofence['checkInTime'],
                'check_out_time' => $geofence['checkOutTime'],
                'gate_qr_token' => $geofence['gateQrToken'],
            ],
            'defaults' => [
                'school_latitude' => $defaults['school_latitude'],
                'school_longitude' => $defaults['school_longitude'],
                'geofence_radius_meters' => (int) $defaults['geofence_radius_meters'],
                'max_gps_accuracy_meters' => (int) $defaults['max_gps_accuracy_meters'],
                'check_in_time' => $defaults['check_in_time'],
                'check_out_time' => $defaults['check_out_time'],
            ],
            'lastUpdated' => [
                'at' => $lastUpdatedAt?->timezone('Asia/Jakarta')->format('d M Y, H:i'),
                'by' => $lastUpdatedBy,
            ],
        ]);
    }

    public function update(
        UpdateSettingsRequest $request,
        UpdateSchoolSettingsAction $updateAction,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        $changed = $updateAction->execute($request->validated(), $actor);

        if (! $changed) {
            return redirect()
                ->route('admin.settings.show')
                ->with('info', 'Tidak ada perubahan pada profil madrasah maupun konfigurasi geofencing.');
        }

        return redirect()
            ->route('admin.settings.show')
            ->with('success', 'Profil madrasah dan konfigurasi geofencing GPS berhasil diperbarui.');
    }
}
