<?php
session_start();
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . "/db.php";

if (empty($_SESSION["user"])) {
    http_response_code(401);
    echo json_encode(["ok" => false, "error" => "Unauthorized"], JSON_UNESCAPED_UNICODE);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

$idSesion      = (int) ($data["id_sesion"] ?? 0);
$cantidad      = (int) ($data["cantidad"] ?? 0);
$importePagado = (float) ($data["importe_pagado"] ?? 0);
$descuento     = (float) ($data["descuento_aplicado"] ?? 0);

if ($idSesion <= 0 || $cantidad <= 0) {
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "Invalid session or ticket quantity"], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($descuento < 0 || $descuento > 0.5) {
    $descuento = 0.0;
}

$idCliente = (int) $_SESSION["user"]["id_cliente"];

try {
    $conn->begin_transaction();

    $stmt = $conn->prepare(
        "SELECT s.id_sesion, s.precio, s.espectadores, sa.numero_sillas
         FROM sesiones s
         INNER JOIN salas sa ON s.id_sala = sa.id_sala
         WHERE s.id_sesion = ?
         FOR UPDATE"
    );
    $stmt->bind_param("i", $idSesion);
    $stmt->execute();
    $sesion = $stmt->get_result()->fetch_assoc();

    if (!$sesion) {
        $conn->rollback();
        http_response_code(404);
        echo json_encode(["ok" => false, "error" => "Session not found"], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $disponibles = (int) $sesion["numero_sillas"] - (int) $sesion["espectadores"];
    if ($cantidad > $disponibles) {
        $conn->rollback();
        http_response_code(409);
        echo json_encode(["ok" => false, "error" => "Only $disponibles seats available"], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $precioTotal = round((float) $sesion["precio"] * $cantidad * (1 - $descuento), 2);
    if ($importePagado + 0.001 < $precioTotal) {
        $conn->rollback();
        http_response_code(400);
        echo json_encode(["ok" => false, "error" => "Insufficient payment amount"], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $cambio = max(0, round($importePagado - $precioTotal, 2));

    // 1. Actualizar espectadores de la sesión
    $stmtUpdate = $conn->prepare("UPDATE sesiones SET espectadores = espectadores + ? WHERE id_sesion = ?");
    $stmtUpdate->bind_param("ii", $cantidad, $idSesion);
    $stmtUpdate->execute();

    // 2. Registrar la compra (factura)
    $stmtCompra = $conn->prepare(
        "INSERT INTO compras (id_cliente, fecha, hora, precio_total, descuento_aplicado, importe_pagado, cambio)
         VALUES (?, CURDATE(), CURTIME(), ?, ?, ?, ?)"
    );
    $stmtCompra->bind_param("idddd", $idCliente, $precioTotal, $descuento, $importePagado, $cambio);
    $stmtCompra->execute();
    $idCompra = $conn->insert_id;

    // 3. Registrar las entradas individuales
    $precioEntrada = round($precioTotal / $cantidad, 2);
    $stmtEntrada = $conn->prepare(
        "INSERT INTO entradas (id_compra, id_sesion, precio_entrada)
         VALUES (?, ?, ?)"
    );

    for ($i = 0; $i < $cantidad; $i++) {
        $stmtEntrada->bind_param("iid", $idCompra, $idSesion, $precioEntrada);
        $stmtEntrada->execute();
    }

    $conn->commit();

    echo json_encode([
        "ok" => true,
        "id_compra" => $idCompra,
        "precio_total" => $precioTotal,
        "cambio" => $cambio
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode(["ok" => false, "error" => "Error processing purchase"], JSON_UNESCAPED_UNICODE);
}