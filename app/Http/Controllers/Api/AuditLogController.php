<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = AuditLog::with(['user.outlet'])->orderByDesc('created_at');

        // ==========================================
        // FILTER TENANCY / SCOPING DATA
        // ==========================================
        if ($user->role->nama_peran === 'Admin') {
            // 1. Ambil semua ID outlet yang dimiliki/dikelola oleh Admin ini
            $ownedOutlets = \App\Models\Outlet::where('owner_id', $user->id)
                ->orWhere('id', $user->outlet_id)
                ->pluck('id');

            // 2. Jika Admin memilih cabang tertentu dari dropdown frontend (?outlet_id=...)
            if ($request->filled('outlet_id') && $ownedOutlets->contains($request->outlet_id)) {
                $query->where(function ($q) use ($request, $user) {
                    $q->whereHas('user', function ($uQ) use ($request) {
                        $uQ->where('outlet_id', $request->outlet_id);
                    })->orWhere('user_id', $user->id); // Pastikan aksi admin sendiri tetap terlihat
                });
            } else {
                // 3. Jika tidak milih cabang (default view), tampilkan log dari SEMUA cabangnya
                $query->where(function ($q) use ($ownedOutlets, $user) {
                    $q->whereHas('user', function ($uQ) use ($ownedOutlets) {
                        $uQ->whereIn('outlet_id', $ownedOutlets);
                    })->orWhere('user_id', $user->id);
                });
            }
        } else {
            // Kasir / Operator hanya boleh melihat log di outlet tempat mereka berada
            $activeOutletId = \App\Services\OutletContext::resolve($request);
            $query->whereHas('user', function ($uQ) use ($activeOutletId) {
                $uQ->where('outlet_id', $activeOutletId);
            });
        }
        // ==========================================

        // Filter bawaan dari pencarian
        if ($request->filled('tanggal_mulai')) {
            $query->whereDate('created_at', '>=', $request->tanggal_mulai);
        }
        if ($request->filled('tanggal_selesai')) {
            $query->whereDate('created_at', '<=', $request->tanggal_selesai);
        }
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }
        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }
        if ($request->filled('table_name')) {
            $query->where('table_name', $request->table_name);
        }
        if ($request->filled('record_id')) {
            $query->where('record_id', $request->record_id);
        }

        return response()->json(['logs' => $query->paginate(50)]);
    }
}