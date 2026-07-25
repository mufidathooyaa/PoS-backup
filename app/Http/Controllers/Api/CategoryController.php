<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\OutletContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $outletId = OutletContext::resolve($request);

        return response()->json(['categories' => Category::where('outlet_id', $outletId)->orderBy('nama')->get()]);
    }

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