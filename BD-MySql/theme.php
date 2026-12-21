<?php
session_start();
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . "/db.php";

$data = json_decode(file_get_contents("php://input"), true);
$tema = ($data["tema"] ?? "") === "light" ? "light" : "dark";

$_SESSION["tema"] = $tema;

if (!empty($_SESSION["user"])) {
    $_SESSION["user"]["tema"] = $tema;
    $idCliente = (int) $_SESSION["user"]["id_cliente"];

    $stmt = $conn->prepare("UPDATE clientes SET tema = ? WHERE id_cliente = ?");
    $stmt->bind_param("si", $tema, $idCliente);
    $stmt->execute();
}

echo json_encode(["ok" => true, "tema" => $tema], JSON_UNESCAPED_UNICODE);