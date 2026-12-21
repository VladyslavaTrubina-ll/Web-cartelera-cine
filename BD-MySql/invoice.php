<?php
session_start();
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . "/db.php";

if (empty($_SESSION["user"])) {
    http_response_code(401);
    echo json_encode(["ok" => false, "error" => "Unauthorized"], JSON_UNESCAPED_UNICODE);
    exit;
}

$idCompra = (int) ($_GET["idCompra"] ?? 0);
if ($idCompra <= 0) {
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "Invalid invoice ID"], JSON_UNESCAPED_UNICODE);
    exit;
}

$stmtCompra = $conn->prepare(
    "SELECT c.id_compra, c.id_cliente, c.fecha, TIME_FORMAT(c.hora, '%H:%i') AS hora,
            c.precio_total, c.descuento_aplicado, c.importe_pagado, c.cambio,
            cl.nombre, cl.apellidos
     FROM compras c
     INNER JOIN clientes cl ON c.id_cliente = cl.id_cliente
     WHERE c.id_compra = ?"
);
$stmtCompra->bind_param("i", $idCompra);
$stmtCompra->execute();
$compra = $stmtCompra->get_result()->fetch_assoc();

if (!$compra) {
    http_response_code(404);
    echo json_encode(["ok" => false, "error" => "Invoice not found"], JSON_UNESCAPED_UNICODE);
    exit;
}

$esPropietario = (int) $compra["id_cliente"] === (int) $_SESSION["user"]["id_cliente"];
$esAdmin = ($_SESSION["user"]["rol"] ?? "") === "admin";
if (!$esPropietario && !$esAdmin) {
    http_response_code(403);
    echo json_encode(["ok" => false, "error" => "Access denied"], JSON_UNESCAPED_UNICODE);
    exit;
}

$stmtEntradas = $conn->prepare(
    "SELECT e.id_entrada, e.precio_entrada,
            s.id_sesion, s.fecha AS sesion_fecha,
            TIME_FORMAT(s.hora_inicio, '%H:%i') AS hora_inicio,
            TIME_FORMAT(s.hora_fin, '%H:%i') AS hora_fin,
            p.titulo AS pelicula_titulo,
            sa.nombre AS sala_nombre
     FROM entradas e
     INNER JOIN sesiones s ON e.id_sesion = s.id_sesion
     INNER JOIN peliculas p ON s.id_pelicula = p.id_pelicula
     INNER JOIN salas sa ON s.id_sala = sa.id_sala
     WHERE e.id_compra = ?
     ORDER BY e.id_entrada ASC"
);
$stmtEntradas->bind_param("i", $idCompra);
$stmtEntradas->execute();
$entradas = $stmtEntradas->get_result()->fetch_all(MYSQLI_ASSOC);

echo json_encode([
    "ok" => true,
    "compra" => $compra,
    "entradas" => $entradas
], JSON_UNESCAPED_UNICODE);