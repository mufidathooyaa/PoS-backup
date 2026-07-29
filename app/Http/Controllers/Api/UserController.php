<?php

namespace App\Http\Controllers\Api;

use OpenApi\Attributes as OA;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Services\AuditLogger;

class UserController extends Controller
{
    #[OA\Get(
        path: "/users",
        summary: "index endpoint",
        tags: ["User"],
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
        $admin = $request->user();

        $query = User::with(['role', 'outlet']);

        // Default (tanpa filter): tampilkan pengguna di semua outlet, karena Admin
        // mengelola organisasi secara keseluruhan, bukan cuma outlet tempatnya login.
        // Ini juga tidak mengubah perilaku pada pilot dengan 1 outlet saja.
        if ($request->filled('outlet_id')) {
            $query->where('outlet_id', $request->outlet_id);
        }

        $users = $query->orderBy('nama')->get();

        return response()->json(['users' => $users]);
    }

    #[OA\Post(
        path: "/users",
        summary: "store endpoint",
        tags: ["User"],
        security: [["bearerAuth" => []]],
        

            requestBody: new OA\RequestBody(

                required: true,

                content: new OA\JsonContent(

                    required: ["nama", "username", "email", "password", "role_id"], properties: [

                        new OA\Property(property: "nama", type: "string"),

                        new OA\Property(property: "username", type: "string"),

                        new OA\Property(property: "email", type: "string"),

                        new OA\Property(property: "password", type: "string"),

                        new OA\Property(property: "role_id", type: "number"),

                        new OA\Property(property: "outlet_id", type: "string")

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
        $admin = $request->user();

        $validator = Validator::make($request->all(), [
            'nama' => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users,username',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:6',
            'role_id' => 'required|integer|exists:roles,id',
            'outlet_id' => 'nullable|uuid|exists:outlets,id',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => 'Validasi gagal', 'errors' => $validator->errors()], 422);
        }

        $user = User::create([
            'nama' => $request->nama,
            'username' => $request->username,
            'email' => $request->email,
            'password_hash' => $request->password, // otomatis di-hash oleh cast 'hashed' di model
            'role_id' => $request->role_id,
            'outlet_id' => $request->outlet_id ?? $admin->outlet_id,
            'is_active' => true,
        ]);

        AuditLogger::log($request, 'create_user', 'users', $user->id, 'success', null, ['nama' => $user->nama, 'role_id' => $user->role_id, 'outlet_id' => $user->outlet_id]);

        return response()->json(['message' => 'Pengguna berhasil dibuat', 'user' => $user->load('role', 'outlet')], 201);
    }

    #[OA\Put(
        path: "/users/{id}",
        summary: "update endpoint",
        tags: ["User"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "string"))
        ],
        

            requestBody: new OA\RequestBody(

                required: true,

                content: new OA\JsonContent(

                    properties: [

                        new OA\Property(property: "nama", type: "string"),

                        new OA\Property(property: "username", type: "string"),

                        new OA\Property(property: "email", type: "string"),

                        new OA\Property(property: "password", type: "string"),

                        new OA\Property(property: "role_id", type: "number"),

                        new OA\Property(property: "outlet_id", type: "string")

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
        $admin = $request->user();
        $user = User::find($id);
        if (! $user) {
            return response()->json(['message' => 'Pengguna tidak ditemukan'], 404);
        }

        $validator = Validator::make($request->all(), [
            'nama' => 'sometimes|string|max:255',
            'username' => 'sometimes|string|max:255|unique:users,username,' . $id,
            'email' => 'sometimes|email|max:255|unique:users,email,' . $id,
            'password' => 'nullable|string|min:6',
            'role_id' => 'sometimes|integer|exists:roles,id',
            'outlet_id' => 'sometimes|uuid|exists:outlets,id',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => 'Validasi gagal', 'errors' => $validator->errors()], 422);
        }

        if ($request->filled('outlet_id') && $user->id === $admin->id && $request->outlet_id !== $admin->outlet_id) {
            return response()->json(['message' => 'Anda tidak dapat memindahkan outlet akun Anda sendiri'], 422);
        }

        $oldData = ['nama' => $user->nama, 'username' => $user->username, 'email' => $user->email, 'role_id' => $user->role_id, 'outlet_id' => $user->outlet_id];

        $user->fill($request->only(['nama', 'username', 'email', 'role_id', 'outlet_id']));
        if ($request->filled('password')) {
            $user->password_hash = $request->password;
        }
        $user->save();

        AuditLogger::log($request, 'update_user', 'users', $user->id, 'success', $oldData, ['nama' => $user->nama, 'username' => $user->username, 'email' => $user->email, 'role_id' => $user->role_id, 'outlet_id' => $user->outlet_id]);

        return response()->json(['message' => 'Pengguna berhasil diperbarui', 'user' => $user->load('role', 'outlet')]);
    }

    #[OA\Post(
        path: "/users/{id}/toggle-active",
        summary: "toggleActive endpoint",
        tags: ["User"],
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
        $user = User::find($id);
        if (! $user) {
            return response()->json(['message' => 'Pengguna tidak ditemukan'], 404);
        }

        if ($user->id === $admin->id) {
            return response()->json(['message' => 'Anda tidak dapat menonaktifkan akun Anda sendiri'], 422);
        }

        $user->update(['is_active' => ! $user->is_active]);

        AuditLogger::log($request, $user->is_active ? 'activate_user' : 'deactivate_user', 'users', $user->id, 'success', null, ['is_active' => $user->is_active]);

        return response()->json([
            'message' => $user->is_active ? 'Pengguna diaktifkan' : 'Pengguna dinonaktifkan',
            'user' => $user->fresh(['role', 'outlet']),
        ]);
    }

    // COMNFR-02: Anonimisasi data pribadi user — mengganti nama/email/username dengan nilai anonim
    // agar data transaksi, shift, dan audit log tetap utuh (FK tidak rusak),
    // tapi data pribadi sudah tidak bisa diidentifikasi.
    #[OA\Post(
        path: "/users/{id}/anonymize",
        summary: "anonymize endpoint",
        tags: ["User"],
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
    public function anonymize(Request $request, string $id)
    {
        $admin = $request->user();
        $user  = User::find($id);

        if (! $user) {
            return response()->json(['message' => 'Pengguna tidak ditemukan'], 404);
        }

        // Tidak boleh anonimkan diri sendiri
        if ($user->id === $admin->id) {
            return response()->json(['message' => 'Anda tidak dapat menganonimkan akun Anda sendiri'], 422);
        }

        // Tidak boleh anonimkan user yang sudah dianonimkan sebelumnya
        if ($user->isAnonymized()) {
            return response()->json(['message' => 'Pengguna ini sudah pernah dianonimkan'], 422);
        }

        // Tidak boleh anonimkan Admin lain (lindungi akun pengelola sistem)
        if ($user->role && $user->role->nama_peran === 'Admin') {
            return response()->json(['message' => 'Akun Admin tidak dapat dianonimkan'], 422);
        }

        $token = substr($user->id, 0, 8); // 8 karakter pertama UUID sebagai penanda unik

        $user->update([
            'nama'           => '[Dihapus]',
            'email'          => "anon-{$token}@deleted.invalid",
            'username'       => "anon-{$token}",
            'password_hash'  => \Illuminate\Support\Str::random(64), // acak, tidak bisa dipakai login
            'is_active'      => false,
            'anonymized_at'  => now(),
        ]);

        // Cabut semua token aktif agar tidak bisa login lagi
        $user->tokens()->delete();

        AuditLogger::log(
            $request,
            'anonymize_user',
            'users',
            $user->id,
            'success',
            null,
            ['token_penanda' => $token, 'anonymized_at' => $user->anonymized_at]
        );

        return response()->json([
            'message' => 'Data pribadi pengguna berhasil dianonimkan. Riwayat transaksi dan shift tetap tersimpan.',
        ]);
    }
}