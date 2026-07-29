<?php

namespace App\Http\Controllers\Api;

use OpenApi\Attributes as OA;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class OutletController extends Controller
{
    #[OA\Get(
        path: "/outlets",
        summary: "index endpoint",
        tags: ["Outlet"],
        security: [["bearerAuth" => []]],
        responses: [
            new OA\Response(response: 200, description: "Success"),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 403, description: "Forbidden"),
            new OA\Response(response: 404, description: "Not Found"),
            new OA\Response(response: 422, description: "Validation Error")
        ]
    )]
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Outlet::query();

        if ($user->role->nama_peran === 'Admin') {
            // Jika Admin, tampilkan semua cabang yang dia buat, 
            // PLUS toko utama tempat dia mendaftar pertama kali.
            $query->where('owner_id', $user->id)
                  ->orWhere('id', $user->outlet_id);
        } else {
            // Kasir / Staff hanya boleh lihat toko tempat dia ditugaskan
            $query->where('id', $user->outlet_id);
        }

        if (! $request->boolean('include_inactive')) {
            $query->where('is_active', true);
        }

        return response()->json(['outlets' => $query->orderBy('nama')->get()]);
    }

    #[OA\Post(
        path: "/outlets",
        summary: "store endpoint",
        tags: ["Outlet"],
        security: [["bearerAuth" => []]],
        

            requestBody: new OA\RequestBody(

                required: true,

                content: new OA\JsonContent(

                    required: ["nama", "kode"], properties: [

                        new OA\Property(property: "nama", type: "string"),

                        new OA\Property(property: "kode", type: "string"),

                        new OA\Property(property: "alamat", type: "string")

                    ]

                )

            ),

            responses: [
            new OA\Response(response: 200, description: "Success"),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 403, description: "Forbidden"),
            new OA\Response(response: 404, description: "Not Found"),
            new OA\Response(response: 422, description: "Validation Error")
        ]
    )]
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nama' => 'required|string|max:255|unique:outlets,nama',
            'kode' => 'required|string|max:10|unique:outlets,kode',
            'alamat' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => 'Validasi gagal', 'errors' => $validator->errors()], 422);
        }

        $outlet = Outlet::create([
            'nama' => $request->nama,
            'kode' => strtoupper($request->kode),
            'alamat' => $request->alamat,
            'is_active' => true,
            'owner_id' => $request->user()->id,
        ]);

        AuditLogger::log($request, 'create_outlet', 'outlets', $outlet->id, 'success', null, [
            'nama' => $outlet->nama,
            'kode' => $outlet->kode,
        ]);

        return response()->json(['message' => 'Outlet berhasil dibuat', 'outlet' => $outlet], 201);
    }

    #[OA\Put(
        path: "/outlets/{id}",
        summary: "update endpoint",
        tags: ["Outlet"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "string"))
        ],
        

            requestBody: new OA\RequestBody(

                required: true,

                content: new OA\JsonContent(

                    required: ["nama", "kode"], properties: [

                        new OA\Property(property: "nama", type: "string"),

                        new OA\Property(property: "kode", type: "string"),

                        new OA\Property(property: "alamat", type: "string")

                    ]

                )

            ),

            responses: [
            new OA\Response(response: 200, description: "Success"),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 403, description: "Forbidden"),
            new OA\Response(response: 404, description: "Not Found"),
            new OA\Response(response: 422, description: "Validation Error")
        ]
    )]
    public function update(Request $request, string $id)
    {
        $outlet = Outlet::find($id);
        if (! $outlet) {
            return response()->json(['message' => 'Outlet tidak ditemukan'], 404);
        }

        $validator = Validator::make($request->all(), [
            'nama' => 'required|string|max:255|unique:outlets,nama,' . $id,
            'kode' => 'required|string|max:10|unique:outlets,kode,' . $id,
            'alamat' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => 'Validasi gagal', 'errors' => $validator->errors()], 422);
        }

        $oldData = ['nama' => $outlet->nama, 'kode' => $outlet->kode, 'alamat' => $outlet->alamat];

        $outlet->update([
            'nama' => $request->nama,
            'kode' => strtoupper($request->kode),
            'alamat' => $request->alamat,
        ]);

        AuditLogger::log($request, 'update_outlet', 'outlets', $outlet->id, 'success', $oldData, [
            'nama' => $outlet->nama,
            'kode' => $outlet->kode,
            'alamat' => $outlet->alamat,
        ]);

        return response()->json(['message' => 'Outlet berhasil diperbarui', 'outlet' => $outlet->fresh()]);
    }

    #[OA\Post(
        path: "/outlets/{id}/toggle-active",
        summary: "toggleActive endpoint",
        tags: ["Outlet"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "string"))
        ],
        responses: [
            new OA\Response(response: 200, description: "Success"),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 403, description: "Forbidden"),
            new OA\Response(response: 404, description: "Not Found"),
            new OA\Response(response: 422, description: "Validation Error")
        ]
    )]
    public function toggleActive(Request $request, string $id)
    {
        $admin = $request->user();
        $outlet = Outlet::find($id);
        if (! $outlet) {
            return response()->json(['message' => 'Outlet tidak ditemukan'], 404);
        }

        // Cegah admin menonaktifkan outlet tempat dirinya sendiri login,
        // supaya tidak terkunci keluar dari sistem
        if ($outlet->is_active && $outlet->id === $admin->outlet_id) {
            return response()->json([
                'message' => 'Anda tidak dapat menonaktifkan outlet tempat Anda sedang login',
            ], 422);
        }

        $outlet->update(['is_active' => ! $outlet->is_active]);

        AuditLogger::log(
            $request,
            $outlet->is_active ? 'activate_outlet' : 'deactivate_outlet',
            'outlets',
            $outlet->id,
            'success',
            null,
            ['is_active' => $outlet->is_active]
        );

        return response()->json([
            'message' => $outlet->is_active ? 'Outlet diaktifkan' : 'Outlet dinonaktifkan',
            'outlet' => $outlet->fresh(),
        ]);
    }
}