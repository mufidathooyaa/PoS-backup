<?php

namespace App\Http\Controllers\Api;

use OpenApi\Attributes as OA;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;

class PaymentMethodController extends Controller
{
    #[OA\Get(
        path: "/payment-methods",
        summary: "index endpoint",
        tags: ["PaymentMethod"],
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
            'payment_methods' => PaymentMethod::where('is_active', true)->orderBy('nama')->get(['id', 'nama']),
        ]);
    }
}