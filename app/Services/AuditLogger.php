<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogger
{
    public static function log(
        Request $request,
        string $action,
        ?string $tableName = null,
        ?string $recordId = null,
        string $hasil = 'success',
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $actorId = null,
        ?string $outletId = null, // <-- Tambahan parameter outlet
    ): AuditLog {
        // Jika outletId tidak dikirim manual, coba ambil dari OutletContext jika request-nya valid
        $resolvedOutletId = $outletId;
        if (! $resolvedOutletId && method_exists(Request::class, 'user') && $request->user()) {
            try {
                $resolvedOutletId = OutletContext::resolve($request);
            } catch (\Throwable $e) {
                $resolvedOutletId = $request->user()->outlet_id;
            }
        }

        return AuditLog::create([
            'user_id' => $actorId ?? $request->user()?->id,
            'outlet_id' => $resolvedOutletId, // <-- Simpan ID outlet yang aktif
            'action' => $action,
            'table_name' => $tableName,
            'record_id' => $recordId,
            'hasil' => $hasil,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'correlation_id' => $request->attributes->get('correlation_id'),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }
}