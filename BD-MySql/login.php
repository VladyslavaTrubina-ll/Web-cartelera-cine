<?php
session_start();
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . "/db.php";

$data = json_decode(file_get_contents("php://input"), true);
$email = trim($data["email"] ?? $_POST["email"] ?? "");
$password = $data["password"] ?? $_POST["password"] ?? "";

if ($email === "" || $password === "") {
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "Fill in email and password"]);
    exit;
}

$stmt = $conn->prepare(
    "SELECT id_cliente, dni, nombre, apellidos, email, password, rol, tema
     FROM clientes
     WHERE email = ?"
);
$stmt->bind_param("s", $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user || $user["password"] !== $password) {
    http_response_code(401);
    echo json_encode(["ok" => false, "error" => "Invalid email or password"]);
    exit;
}

unset($user["password"]);
$_SESSION["user"] = $user;
$_SESSION["tema"] = $user["tema"];

echo json_encode(["ok" => true, "user" => $user], JSON_UNESCAPED_UNICODE);