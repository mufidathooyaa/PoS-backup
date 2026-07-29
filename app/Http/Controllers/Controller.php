<?php

namespace App\Http\Controllers;

use OpenApi\Attributes as OA;

#[OA\Info(version: "1.0.0", description: "API Documentation for Point of Sales System", title: "POS API Documentation")]
#[OA\Server(url: "/api", description: "API Server")]
#[OA\SecurityScheme(securityScheme: "bearerAuth", type: "http", scheme: "bearer", bearerFormat: "Sanctum")]
abstract class Controller
{
    //
}