<?php

namespace App\Http\Controllers\Api\Dev;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AppSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DevMaintenanceController extends Controller
{
    /**
     * Public endpoint: returns ONLY maintenance flag and message.
     */
    public function publicStatus(): JsonResponse
    {
        $maintenance = AppSetting::getMaintenance();

        return response()->json([
            'maintenance' => (bool) $maintenance['enabled'],
            'message' => $maintenance['enabled'] ? $maintenance['message'] : null,
        ]);
    }

    public function show(): JsonResponse
    {
        $maintenance = AppSetting::getMaintenance();
        $backup = AppSetting::getJson('last_backup_at', null);
        $lastBackupAt = is_array($backup) ? ($backup['date'] ?? null) : (is_string($backup) ? $backup : null);
        $backupStale = $lastBackupAt ? Carbon::parse($lastBackupAt)->lt(now()->subDays(7)) : false;

        return response()->json([
            'maintenance' => $maintenance,
            'last_backup_at' => $lastBackupAt,
            'backup_older_than_7_days' => $backupStale,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
            'message' => ['nullable', 'string', 'max:200'],
        ], [
            'message.max' => 'Le message de maintenance ne doit pas dépasser 200 caractères.',
        ]);

        $user = $request->user();
        $enabled = (bool) $validated['enabled'];
        $message = isset($validated['message']) ? trim($validated['message']) : null;
        if ($message === '') {
            $message = null;
        }

        $payload = [
            'enabled' => $enabled,
            'message' => $message,
            'enabled_at' => $enabled ? now()->toISOString() : null,
            'enabled_by' => $enabled ? $user?->id : null,
        ];

        AppSetting::setJson('maintenance', $payload, $user?->id);

        ActivityLog::record(
            $user,
            'maintenance',
            $enabled ? 'enabled' : 'disabled',
            $enabled
                ? 'Mode maintenance activé par le support technique.'
                : 'Mode maintenance désactivé par le support technique.',
            ['enabled' => $enabled, 'has_message' => $message !== null],
            $request->ip()
        );

        return response()->json([
            'message' => $enabled ? 'Mode maintenance activé.' : 'Mode maintenance désactivé.',
            'maintenance' => $payload,
        ]);
    }

    public function updateBackupDate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date'],
        ], [
            'date.required' => 'La date de sauvegarde est obligatoire.',
            'date.date' => 'La date de sauvegarde est invalide.',
        ]);

        $user = $request->user();
        $isoDate = Carbon::parse($validated['date'])->toDateString();

        AppSetting::setJson('last_backup_at', ['date' => $isoDate], $user?->id);

        ActivityLog::record(
            $user,
            'maintenance',
            'backup_date_updated',
            "Date de dernière sauvegarde TiDB mise à jour : {$isoDate}",
            ['last_backup_at' => $isoDate],
            $request->ip()
        );

        return response()->json([
            'message' => 'Date de dernière sauvegarde enregistrée.',
            'last_backup_at' => $isoDate,
            'backup_older_than_7_days' => Carbon::parse($isoDate)->lt(now()->subDays(7)),
        ]);
    }
}
