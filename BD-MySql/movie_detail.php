<?php
session_start();
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . "/db.php";

$id = (int) ($_GET["id"] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "Invalid movie ID"], JSON_UNESCAPED_UNICODE);
    exit;
}

$stmtMovie = $conn->prepare(
    "SELECT p.id_pelicula, p.titulo, p.id_categoria, c.nombre AS genero,
            p.duracion, p.precio, p.foto, p.sinopsis
     FROM peliculas p
     INNER JOIN categorias c ON p.id_categoria = c.id_categoria
     WHERE p.id_pelicula = ?"
);
$stmtMovie->bind_param("i", $id);
$stmtMovie->execute();
$pelicula = $stmtMovie->get_result()->fetch_assoc();

if (!$pelicula) {
    http_response_code(404);
    echo json_encode(["ok" => false, "error" => "Movie not found"], JSON_UNESCAPED_UNICODE);
    exit;
}

$stmtSessions = $conn->prepare(
    "SELECT s.id_sesion, s.id_pelicula, s.id_sala, s.fecha,
            TIME_FORMAT(s.hora_inicio, '%H:%i') AS hora_inicio,
            TIME_FORMAT(s.hora_fin, '%H:%i') AS hora_fin,
            s.precio, s.espectadores,
            sa.nombre AS sala_nombre, sa.numero_sillas
     FROM sesiones s
     INNER JOIN salas sa ON s.id_sala = sa.id_sala
     WHERE s.id_pelicula = ?
     ORDER BY s.fecha ASC, s.hora_inicio ASC"
);
$stmtSessions->bind_param("i", $id);
$stmtSessions->execute();
$sesiones = $stmtSessions->get_result()->fetch_all(MYSQLI_ASSOC);

echo json_encode([
    "ok" => true,
    "pelicula" => $pelicula,
    "sesiones" => $sesiones
], JSON_UNESCAPED_UNICODE);