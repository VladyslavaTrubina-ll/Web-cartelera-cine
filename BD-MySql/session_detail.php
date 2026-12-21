<?php
session_start();
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . "/db.php";

if (empty($_SESSION["user"])) {
    http_response_code(401);
    echo json_encode(["ok" => false, "error" => "Unauthorized"], JSON_UNESCAPED_UNICODE);
    exit;
}

$idSesion = (int) ($_GET["sesion"] ?? 0);
if ($idSesion <= 0) {
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "Invalid session ID"], JSON_UNESCAPED_UNICODE);
    exit;
}

$stmt = $conn->prepare(
    "SELECT s.id_sesion, s.id_pelicula, s.id_sala, s.fecha,
            TIME_FORMAT(s.hora_inicio, '%H:%i') AS hora_inicio,
            TIME_FORMAT(s.hora_fin, '%H:%i') AS hora_fin,
            s.precio, s.espectadores,
            p.titulo AS pelicula_titulo,
            sa.nombre AS sala_nombre, sa.numero_sillas
     FROM sesiones s
     INNER JOIN peliculas p ON s.id_pelicula = p.id_pelicula
     INNER JOIN salas sa ON s.id_sala = sa.id_sala
     WHERE s.id_sesion = ?"
);
$stmt->bind_param("i", $idSesion);
$stmt->execute();
$sesion = $stmt->get_result()->fetch_assoc();

if (!$sesion) {
    http_response_code(404);
    echo json_encode(["ok" => false, "error" => "Session not found"], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(["ok" => true, "sesion" => $sesion], JSON_UNESCAPED_UNICODE);