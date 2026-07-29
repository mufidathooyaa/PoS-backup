<?php

namespace App\Http\Controllers\Api;

use OpenApi\Attributes as OA;

use App\Http\Controllers\Controller;
use App\Models\Role;

class RoleController extends Controller
{
    #[OA\Get(
        path: "/roles",
        summary: "index endpoint",
        tags: ["Role"],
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
        return response()->json(['roles' => Role::orderBy('nama_peran')->get(['id', 'nama_peran'])]);
    }
}