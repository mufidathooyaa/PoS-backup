<?php

namespace App\Http\Controllers\Api;

use OpenApi\Attributes as OA;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    // Pendaftaran mandiri: bikin outlet baru + akun Admin/pemilik pertama sekaligus.
    // Endpoint publik (tidak perlu login) — dibatasi rate limit di routes/api.php.
    #[OA\Post(
        path: "/register",
        operationId: "register",
        summary: "Register new store and admin",
        description: "Registers a new outlet along with its first admin user.",
        tags: ["Auth"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["nama_toko","kode_toko","nama_pemilik","username","email","password","password_confirmation"],
                properties: [
                    new OA\Property(property: "nama_toko", type: "string", example: "Toko Berkah"),
                    new OA\Property(property: "kode_toko", type: "string", example: "TKB"),
                    new OA\Property(property: "alamat_toko", type: "string", example: "Jl. Sudirman 1"),
                    new OA\Property(property: "nama_pemilik", type: "string", example: "Budi"),
                    new OA\Property(property: "username", type: "string", example: "adminbudi"),
                    new OA\Property(property: "email", type: "string", format: "email", example: "admin@budi.com"),
                    new OA\Property(property: "password", type: "string", format: "password", example: "rahasia123"),
                    new OA\Property(property: "password_confirmation", type: "string", format: "password", example: "rahasia123")
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: "Successful operation"),
            new OA\Response(response: 422, description: "Validation error")
        ]
    )]
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nama_toko' => 'required|string|max:255',
            'kode_toko' => 'required|string|max:10|unique:outlets,kode',
            'alamat_toko' => 'nullable|string',
            'nama_pemilik' => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users,username',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => 'Validasi gagal', 'errors' => $validator->errors()], 422);
        }

        $adminRole = Role::where('nama_peran', 'Admin')->first();
        if (! $adminRole) {
            // Harusnya tidak pernah kejadian kalau seeder role sudah dijalankan, tapi dijaga just in case
            return response()->json(['message' => 'Konfigurasi sistem belum lengkap (role Admin tidak ditemukan). Hubungi pengelola sistem.'], 500);
        }

        [$outlet, $user] = DB::transaction(function () use ($request, $adminRole) {
            $outlet = Outlet::create([
                'nama' => $request->nama_toko,
                'kode' => strtoupper($request->kode_toko),
                'alamat' => $request->alamat_toko,
                'is_active' => true,
            ]);

            $user = User::create([
                'nama' => $request->nama_pemilik,
                'username' => $request->username,
                'email' => $request->email,
                'password_hash' => $request->password, 
                'role_id' => $adminRole->id,
                'outlet_id' => $outlet->id,
                'is_active' => true,
            ]);

            // UPDATE toko pertama ini agar tahu siapa Admin/Ownernya
            $outlet->owner_id = $user->id;
            $outlet->save();

            return [$outlet, $user];
        });

        $token = $user->createToken('pos-token')->plainTextToken;

        AuditLogger::log(
            $request,
            'register_store',
            'outlets',
            $outlet->id,
            'success',
            null,
            ['nama_toko' => $outlet->nama, 'kode_toko' => $outlet->kode, 'admin_username' => $user->username],
            $user->id,
        );

        return response()->json([
            'message' => 'Toko berhasil didaftarkan',
            'user' => [
                'id' => $user->id,
                'nama' => $user->nama,
                'username' => $user->username,
                'role' => $adminRole->nama_peran,
                'outlet_id' => $outlet->id,
                'outlet_nama' => $outlet->nama,
            ],
            'token' => $token,
        ], 201);
    }

    #[OA\Post(
        path: "/login",
        operationId: "login",
        summary: "Login to the application",
        description: "Logs in a user using email or username and returns a token.",
        tags: ["Auth"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["login","password"],
                properties: [
                    new OA\Property(property: "login", type: "string", example: "adminbudi"),
                    new OA\Property(property: "password", type: "string", format: "password", example: "rahasia123")
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Successful login"),
            new OA\Response(response: 401, description: "Invalid credentials"),
            new OA\Response(response: 422, description: "Validation error")
        ]
    )]
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'login' => 'required|string', // bisa diisi username ATAU email
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => 'Validasi gagal', 'errors' => $validator->errors()], 422);
        }

        $user = User::where('username', $request->login)
            ->orWhere('email', $request->login)
            ->first();

        // Cek user ada, password cocok, DAN akun masih aktif
        if (! $user || ! Hash::check($request->password, $user->password_hash)) {
            return response()->json(['message' => 'Username atau password salah'], 401);
        }

        if (! $user->is_active) {
            return response()->json(['message' => 'Akun tidak aktif, hubungi admin'], 403);
        }

        // Hapus token lama supaya tidak menumpuk (opsional, sesuai kebijakan tim)
        $user->tokens()->delete();

        $token = $user->createToken('pos-token')->plainTextToken;

        $user->load('outlet');

        return response()->json([
            'message' => 'Login berhasil',
            'user' => [
                'id' => $user->id,
                'nama' => $user->nama,
                'username' => $user->username,
                'role' => $user->role->nama_peran,
                'outlet_id' => $user->outlet_id,
                'outlet_nama' => $user->outlet->nama,
            ],
            'token' => $token,
        ]);
    }

    #[OA\Post(
        path: "/logout",
        summary: "logout endpoint",
        tags: ["Auth"],
        security: [["bearerAuth" => []]],
        responses: [
            new OA\Response(response: 200, description: "Success"),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 403, description: "Forbidden"),
            new OA\Response(response: 404, description: "Not Found"),
            new OA\Response(response: 422, description: "Validation Error")
        ]
    )]
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logout berhasil']);
    }

    #[OA\Get(
        path: "/me",
        summary: "me endpoint",
        tags: ["Auth"],
        security: [["bearerAuth" => []]],
        responses: [
            new OA\Response(response: 200, description: "Success"),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 403, description: "Forbidden"),
            new OA\Response(response: 404, description: "Not Found"),
            new OA\Response(response: 422, description: "Validation Error")
        ]
    )]
    public function me(Request $request)
    {
        $user = $request->user()->load('role', 'outlet');

        return response()->json([
            'id' => $user->id,
            'nama' => $user->nama,
            'username' => $user->username,
            'email' => $user->email,
            'role' => $user->role->nama_peran,
            'outlet' => $user->outlet->nama,
            'is_active' => $user->is_active,
        ]);
    }

    #[OA\Post(
        path: "/price-overrides/authorize",
        summary: "authorizePriceOverride endpoint",
        tags: ["Auth"],
        security: [["bearerAuth" => []]],
        

            requestBody: new OA\RequestBody(

                required: true,

                content: new OA\JsonContent(

                    required: ["login", "password", "product_id", "harga_baru", "alasan"], properties: [

                        new OA\Property(property: "login", type: "string"),

                        new OA\Property(property: "password", type: "string"),

                        new OA\Property(property: "product_id", type: "string"),

                        new OA\Property(property: "harga_baru", type: "number"),

                        new OA\Property(property: "alasan", type: "string")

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
    public function authorizePriceOverride(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'login' => 'required|string',
            'password' => 'required|string',
            'product_id' => 'required|uuid|exists:products,id',
            'harga_baru' => 'required|numeric|min:0',
            'alasan' => 'required|string',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => 'Validasi gagal', 'errors' => $validator->errors()], 422);
        }

        $admin = User::where('username', $request->login)->orWhere('email', $request->login)->first();

        if (! $admin || ! Hash::check($request->password, $admin->password_hash)) {
            AuditLogger::log($request, 'authorize_price_override', 'products', $request->product_id, 'failed', null, ['login_dicoba' => $request->login, 'alasan_gagal' => 'kredensial salah']);
            return response()->json(['message' => 'Username/email atau password salah'], 401);
        }
        if (! $admin->is_active) {
            AuditLogger::log($request, 'authorize_price_override', 'products', $request->product_id, 'failed', null, ['login_dicoba' => $request->login, 'alasan_gagal' => 'akun nonaktif'], $admin->id);
            return response()->json(['message' => 'Akun tidak aktif'], 403);
        }

        $hasPermission = $admin->role()->whereHas('permissions', function ($q) {
            $q->where('nama_izin', 'override_price');
        })->exists();

        if (! $hasPermission) {
            AuditLogger::log($request, 'authorize_price_override', 'products', $request->product_id, 'failed', null, ['login_dicoba' => $request->login, 'alasan_gagal' => 'tidak punya izin override_price'], $admin->id);
            return response()->json(['message' => 'Akun ini tidak memiliki izin mengubah harga'], 403);
        }

        $token = (string) \Illuminate\Support\Str::uuid();
        \Illuminate\Support\Facades\Cache::put("price_override:{$token}", [
            'user_id' => $admin->id,
            'nama_admin' => $admin->nama,
            'product_id' => $request->product_id,
            'harga_baru' => $request->harga_baru,
            'alasan' => $request->alasan,
        ], now()->addMinutes(10));

        AuditLogger::log(
            $request,
            'authorize_price_override',
            'products',
            $request->product_id,
            'success',
            null,
            ['harga_baru' => $request->harga_baru, 'alasan' => $request->alasan, 'kasir_id' => $request->user()->id, 'kasir_nama' => $request->user()->nama],
            $admin->id,
        );

        return response()->json([
            'message' => "Diotorisasi oleh {$admin->nama}",
            'token' => $token,
            'nama_admin' => $admin->nama,
        ]);
    }

    #[OA\Post(
        path: "/me/change-password",
        summary: "changePassword endpoint",
        tags: ["Auth"],
        security: [["bearerAuth" => []]],
        

            requestBody: new OA\RequestBody(

                required: true,

                content: new OA\JsonContent(

                    required: ["password_lama", "password_baru"], properties: [

                        new OA\Property(property: "password_lama", type: "string"),

                        new OA\Property(property: "password_baru", type: "string")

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
    public function changePassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'password_lama' => 'required|string',
            'password_baru' => 'required|string|min:6|different:password_lama',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => 'Validasi gagal', 'errors' => $validator->errors()], 422);
        }

        $user = $request->user();

        if (! Hash::check($request->password_lama, $user->password_hash)) {
            return response()->json(['message' => 'Password lama tidak sesuai'], 422);
        }

        $user->password_hash = $request->password_baru; // otomatis di-hash oleh cast 'hashed'
        $user->save();

        // Logout dari semua sesi lain demi keamanan, kecuali token yang sedang dipakai saat ini
        $user->tokens()->where('id', '!=', $request->user()->currentAccessToken()->id)->delete();

        AuditLogger::log($request, 'change_own_password', 'users', $user->id, 'success', null, null);

        return response()->json(['message' => 'Password berhasil diubah']);
    }
}