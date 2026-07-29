<?php

namespace App\Http\Controllers\Api;

use OpenApi\Attributes as OA;

use App\Http\Controllers\Controller;
use App\Models\TaxRule;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TaxRuleController extends Controller
{
    // Endpoint publik (semua role yang login) — ambil satu tarif pajak aktif untuk transaksi
    #[OA\Get(
        path: "/tax-rules/active",
        summary: "active endpoint",
        tags: ["TaxRule"],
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
        // Ambil satu tax rule aktif pertama — asumsi hanya ada satu tarif pajak berlaku sekaligus
        $taxRule = TaxRule::where('is_active', true)->first();

        return response()->json(['tax_rule' => $taxRule]);
    }

    // Endpoint admin — daftar semua rule termasuk yang nonaktif
    #[OA\Get(
        path: "/tax-rules",
        summary: "index endpoint",
        tags: ["TaxRule"],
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
            'tax_rules' => TaxRule::orderBy('nama')->get(),
        ]);
    }

    #[OA\Post(
        path: "/tax-rules",
        summary: "store endpoint",
        tags: ["TaxRule"],
        security: [["bearerAuth" => []]],
        

            requestBody: new OA\RequestBody(

                required: true,

                content: new OA\JsonContent(

                    required: ["nama", "persentase"], properties: [

                        new OA\Property(property: "nama", type: "string"),

                        new OA\Property(property: "persentase", type: "number")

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
            'nama'       => 'required|string|max:255|unique:tax_rules,nama',
            'persentase' => 'required|numeric|min:0|max:100',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => 'Validasi gagal', 'errors' => $validator->errors()], 422);
        }

        $rule = TaxRule::create([
            'nama'       => $request->nama,
            'persentase' => $request->persentase,
            'is_active'  => false, // default nonaktif — Admin aktifkan secara eksplisit
        ]);

        AuditLogger::log($request, 'create_tax_rule', 'tax_rules', $rule->id, 'success', null, [
            'nama' => $rule->nama, 'persentase' => $rule->persentase,
        ]);

        return response()->json(['message' => 'Aturan pajak berhasil dibuat (nonaktif, aktifkan secara eksplisit)', 'tax_rule' => $rule], 201);
    }

    #[OA\Put(
        path: "/tax-rules/{id}",
        summary: "update endpoint",
        tags: ["TaxRule"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "string"))
        ],
        

            requestBody: new OA\RequestBody(

                required: true,

                content: new OA\JsonContent(

                    properties: [

                        new OA\Property(property: "nama", type: "string"),

                        new OA\Property(property: "persentase", type: "number")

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
        $rule = TaxRule::find($id);
        if (! $rule) {
            return response()->json(['message' => 'Aturan pajak tidak ditemukan'], 404);
        }

        $validator = Validator::make($request->all(), [
            'nama'       => 'sometimes|string|max:255|unique:tax_rules,nama,' . $id,
            'persentase' => 'sometimes|numeric|min:0|max:100',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => 'Validasi gagal', 'errors' => $validator->errors()], 422);
        }

        $oldData = $rule->only(['nama', 'persentase']);
        $rule->update($request->only(['nama', 'persentase']));

        AuditLogger::log($request, 'update_tax_rule', 'tax_rules', $rule->id, 'success', $oldData, $rule->only(['nama', 'persentase']));

        return response()->json(['message' => 'Aturan pajak berhasil diperbarui', 'tax_rule' => $rule]);
    }

    #[OA\Post(
        path: "/tax-rules/{id}/toggle-active",
        summary: "toggleActive endpoint",
        tags: ["TaxRule"],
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
        $rule = TaxRule::find($id);
        if (! $rule) {
            return response()->json(['message' => 'Aturan pajak tidak ditemukan'], 404);
        }

        DB::transaction(function () use ($rule) {
            if (! $rule->is_active) {
                // Nonaktifkan semua rule lain dulu — hanya boleh satu aktif sekaligus
                TaxRule::where('id', '!=', $rule->id)->update(['is_active' => false]);
            }
            $rule->update(['is_active' => ! $rule->is_active]);
        });

        AuditLogger::log($request, $rule->is_active ? 'activate_tax_rule' : 'deactivate_tax_rule', 'tax_rules', $rule->id, 'success', null, ['is_active' => $rule->is_active]);

        return response()->json([
            'message'  => $rule->is_active
                ? 'Aturan pajak diaktifkan (aturan lain otomatis dinonaktifkan)'
                : 'Aturan pajak dinonaktifkan',
            'tax_rule' => $rule,
        ]);
    }
}