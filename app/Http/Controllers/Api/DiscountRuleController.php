<?php

namespace App\Http\Controllers\Api;

use OpenApi\Attributes as OA;

use App\Http\Controllers\Controller;
use App\Models\DiscountRule;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DiscountRuleController extends Controller
{
    // Endpoint publik (semua role yang login) — untuk dropdown pilih diskon saat transaksi
    #[OA\Get(
        path: "/discount-rules/active",
        summary: "active endpoint",
        tags: ["DiscountRule"],
        security: [["bearerAuth" => []]],
        responses: [
            new OA\Response(response: 200, description: "Success"),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 403, description: "Forbidden"),
            new OA\Response(response: 404, description: "Not Found"),
            new OA\Response(response: 422, description: "Validation Error")
        ]
    )]
    public function active()
    {
        return response()->json([
            'discount_rules' => DiscountRule::where('is_active', true)
                                ->orderBy('nama')
                                ->get(),
        ]);
    }

    // Endpoint admin — daftar semua rule termasuk yang nonaktif
    #[OA\Get(
        path: "/discount-rules",
        summary: "index endpoint",
        tags: ["DiscountRule"],
        security: [["bearerAuth" => []]],
        responses: [
            new OA\Response(response: 200, description: "Success"),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 403, description: "Forbidden"),
            new OA\Response(response: 404, description: "Not Found"),
            new OA\Response(response: 422, description: "Validation Error")
        ]
    )]
    public function index()
    {
        return response()->json([
            'discount_rules' => DiscountRule::orderBy('nama')->get(),
        ]);
    }

    #[OA\Post(
        path: "/discount-rules",
        summary: "store endpoint",
        tags: ["DiscountRule"],
        security: [["bearerAuth" => []]],
        

            requestBody: new OA\RequestBody(

                required: true,

                content: new OA\JsonContent(

                    required: ["nama", "kategori", "tipe", "nilai"], properties: [

                        new OA\Property(property: "nama", type: "string"),

                        new OA\Property(property: "kategori", type: "string"),

                        new OA\Property(property: "tipe", type: "string"),

                        new OA\Property(property: "nilai", type: "number"),

                        new OA\Property(property: "product_id", type: "string"),

                        new OA\Property(property: "min_qty", type: "number"),

                        new OA\Property(property: "max_qty", type: "number"),

                        new OA\Property(property: "get_qty", type: "number")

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
            'nama'  => 'required|string|max:255|unique:discount_rules,nama',
            'kategori' => 'required|in:item,tiering,bogo,transaction',
            'tipe'  => 'required|in:persentase,nominal,harga_baru',
            'nilai' => 'required|numeric|min:0',
            'product_id' => 'nullable|uuid|exists:products,id',
            'min_qty' => 'nullable|integer|min:0',
            'max_qty' => 'nullable|integer|min:1',
            'get_qty' => 'nullable|integer|min:0',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => 'Validasi gagal', 'errors' => $validator->errors()], 422);
        }

        // Validasi tambahan: diskon persentase tidak boleh melebihi 100%
        if ($request->tipe === 'persentase' && $request->nilai > 100) {
            return response()->json(['message' => 'Diskon persentase tidak boleh melebihi 100%'], 422);
        }

        $rule = DiscountRule::create([
            'nama'      => $request->nama,
            'kategori'  => $request->kategori,
            'tipe'      => $request->tipe,
            'nilai'     => $request->nilai,
            'product_id'=> $request->product_id,
            'min_qty'   => $request->input('min_qty', 0),
            'max_qty'   => $request->input('max_qty'),
            'get_qty'   => $request->input('get_qty', 0),
            'is_active' => true,
        ]);

        AuditLogger::log($request, 'create_discount_rule', 'discount_rules', $rule->id, 'success', null, [
            'nama' => $rule->nama, 'tipe' => $rule->tipe, 'nilai' => $rule->nilai,
        ]);

        return response()->json(['message' => 'Aturan diskon berhasil dibuat', 'discount_rule' => $rule], 201);
    }

    #[OA\Put(
        path: "/discount-rules/{id}",
        summary: "update endpoint",
        tags: ["DiscountRule"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "string"))
        ],
        

            requestBody: new OA\RequestBody(

                required: true,

                content: new OA\JsonContent(

                    properties: [

                        new OA\Property(property: "nama", type: "string"),

                        new OA\Property(property: "kategori", type: "string"),

                        new OA\Property(property: "tipe", type: "string"),

                        new OA\Property(property: "nilai", type: "number"),

                        new OA\Property(property: "product_id", type: "string"),

                        new OA\Property(property: "min_qty", type: "number"),

                        new OA\Property(property: "max_qty", type: "number"),

                        new OA\Property(property: "get_qty", type: "number")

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
        $rule = DiscountRule::find($id);
        if (! $rule) {
            return response()->json(['message' => 'Aturan diskon tidak ditemukan'], 404);
        }

        $validator = Validator::make($request->all(), [
            'nama'  => 'sometimes|string|max:255|unique:discount_rules,nama,' . $id,
            'kategori' => 'sometimes|in:item,tiering,bogo,transaction',
            'tipe'  => 'sometimes|in:persentase,nominal,harga_baru',
            'nilai' => 'sometimes|numeric|min:0',
            'product_id' => 'nullable|uuid|exists:products,id',
            'min_qty' => 'sometimes|integer|min:0',
            'max_qty' => 'nullable|integer|min:1',
            'get_qty' => 'sometimes|integer|min:0',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => 'Validasi gagal', 'errors' => $validator->errors()], 422);
        }

        $tipe  = $request->input('tipe', $rule->tipe);
        $nilai = $request->input('nilai', $rule->nilai);
        if ($tipe === 'persentase' && $nilai > 100) {
            return response()->json(['message' => 'Diskon persentase tidak boleh melebihi 100%'], 422);
        }

        $oldData = $rule->only(['nama', 'kategori', 'tipe', 'nilai', 'product_id', 'min_qty', 'max_qty', 'get_qty']);
        $rule->update([
            'nama' => $request->input('nama', $rule->nama), 
            'kategori' => $request->input('kategori', $rule->kategori),
            'tipe' => $tipe, 
            'nilai' => $nilai,
            'product_id' => $request->input('product_id', $rule->product_id),
            'min_qty' => $request->input('min_qty', $rule->min_qty),
            'max_qty' => $request->input('max_qty', $rule->max_qty),
            'get_qty' => $request->input('get_qty', $rule->get_qty),
        ]);

        AuditLogger::log($request, 'update_discount_rule', 'discount_rules', $rule->id, 'success', $oldData, $rule->only(['nama', 'tipe', 'nilai']));

        return response()->json(['message' => 'Aturan diskon berhasil diperbarui', 'discount_rule' => $rule]);
    }

    #[OA\Post(
        path: "/discount-rules/{id}/toggle-active",
        summary: "toggleActive endpoint",
        tags: ["DiscountRule"],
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
        $rule = DiscountRule::find($id);
        if (! $rule) {
            return response()->json(['message' => 'Aturan diskon tidak ditemukan'], 404);
        }

        $rule->update(['is_active' => ! $rule->is_active]);

        AuditLogger::log($request, $rule->is_active ? 'activate_discount_rule' : 'deactivate_discount_rule', 'discount_rules', $rule->id, 'success', null, ['is_active' => $rule->is_active]);

        return response()->json([
            'message'       => $rule->is_active ? 'Aturan diskon diaktifkan' : 'Aturan diskon dinonaktifkan',
            'discount_rule' => $rule,
        ]);
    }
}