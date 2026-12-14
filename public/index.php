<?php
//public/index.php

require_once __DIR__ . '/../vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../');
$dotenv->load();

header("Content-Type: application/json; charset=UTF-8");

// CORS
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// Preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Cargar servicio
require_once __DIR__ . '/../src/FacturaService.php';

$method = $_SERVER['REQUEST_METHOD'];
// Se ignora todo lo anterior a index.php: funciona en XAMPP, en Docker y con el servidor de PHP.
$uri = preg_replace('#^.*?/index\.php#', '', parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

/**
 * HEALTH CHECK
 */
if ($method === 'GET' && $uri === '/health') {
    echo json_encode([
        "status" => "ok",
        "service" => "facturacion-sunat",
        "version" => "1.0"
    ]);
    exit;
}

/**
 * ENDPOINT FACTURA
 */
if ($method === 'POST' && $uri === '/api/factura') {

    $rawInput = file_get_contents("php://input");

    // Validación: body vacío
    if (!$rawInput) {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "message" => "Body vacío"
        ]);
        exit;
    }

    // Decodificación JSON segura
    $input = json_decode($rawInput, true);

    // Validación JSON inválido
    if (json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "message" => "JSON inválido",
            "error" => json_last_error_msg()
        ]);
        exit;
    }

    try {
        $service = new FacturaService();
        $response = $service->procesarFactura($input);

        echo json_encode($response, JSON_UNESCAPED_UNICODE);
    } catch (Exception $e) {

        http_response_code(500);

        echo json_encode([
            "success" => false,
            "message" => "Error interno del servicio",
            "error" => $e->getMessage()
        ], JSON_UNESCAPED_UNICODE);
    }

    exit;
}

/**
 * 404
 */
http_response_code(404);

echo json_encode([
    "success" => false,
    "message" => "Endpoint no existe"
]);
