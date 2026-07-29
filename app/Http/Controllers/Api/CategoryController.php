<?php

namespace App\Http\Controllers\Api;

use OpenApi\Attributes as OA;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\OutletContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CategoryController extends Controller
{
    #[OA\Get(
        path: "/categories",
        summary: "index endpoint",
        tags: ["Category"],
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
        $outletId = OutletContext::resolve($request);

        return response()->json(['categories' => Category::where('outlet_id', $outletId)->orderBy('nama')->get()]);
    }

    #[OA\Post(
        path: "/categories",
        summary: "store endpoint",
        tags: ["Category"],
        security: [["bearerAuth" => []]],
        

            requestBody: new OA\RequestBody(

                required: true,

                content: new OA\JsonContent(

                    required: ["nama"], properties: [

                        new OA\Property(property: "nama", type: "string")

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
        $outletId = OutletContext::resolve($request);

        $validator = Validator::make($request->all(), [
            'nama' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => 'Validasi gagal', 'errors' => $validator->errors()], 422);
        }

        // Nama kategori cuma perlu unik DI DALAM outlet ini, bukan lintas outlet
        if (Category::where('outlet_id', $outletId)->where('nama', $request->nama)->exists()) {
            return response()->json(['message' => 'Validasi gagal', 'errors' => ['nama' => ['Kategori ini sudah ada di outlet ini']]], 422);
        }

        $category = Category::create(['nama' => $request->nama, 'outlet_id' => $outletId]);

        return response()->json(['message' => 'Kategori berhasil dibuat', 'category' => $category], 201);
    }

    #[OA\Put(
        path: "/categories/{id}",
        summary: "update endpoint",
        tags: ["Category"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "string"))
        ],
        

            requestBody: new OA\RequestBody(

                required: true,

                content: new OA\JsonContent(

                    required: ["nama"], properties: [

                        new OA\Property(property: "nama", type: "string")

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
    public function update(Request $request, int $id)
    {
        $outletId = OutletContext::resolve($request);
        $category = Category::where('outlet_id', $outletId)->find($id);
        if (! $category) {
            return response()->json(['message' => 'Kategori tidak ditemukan'], 404);
        }

        $validator = Validator::make($request->all(), [
            'nama' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => 'Validasi gagal', 'errors' => $validator->errors()], 422);
        }

        if ($request->nama !== $category->nama) {
            $conflict = Category::where('outlet_id', $outletId)->where('nama', $request->nama)->where('id', '!=', $id)->exists();
            if ($conflict) {
                return response()->json(['message' => 'Validasi gagal', 'errors' => ['nama' => ['Kategori ini sudah ada di outlet ini']]], 422);
            }
        }

        $category->update(['nama' => $request->nama]);

        return response()->json(['message' => 'Kategori berhasil diperbarui', 'category' => $category]);
    }

    #[OA\Post(
        path: "/categories/{id}/toggle-active",
        summary: "toggleActive endpoint",
        tags: ["Category"],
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
        $outletId = OutletContext::resolve($request);
        $category = Category::where('outlet_id', $outletId)->find($id);
        if (! $category) {
            return response()->json(['message' => 'Kategori tidak ditemukan'], 404);
        }

        $category->update(['is_active' => ! $category->is_active]);

        return response()->json([
            'message' => $category->is_active ? 'Kategori diaktifkan' : 'Kategori dinonaktifkan',
            'category' => $category->fresh(),
        ]);
    }
}