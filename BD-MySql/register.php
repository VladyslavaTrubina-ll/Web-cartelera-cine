<?php
session_start();
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . "/db.php";

$data = json_decode(file_get_contents("php://input"), true);

$dni       = trim($data["dni"] ?? $_POST["dni"] ?? "");
$nombre    = trim($data["nombre"] ?? $_POST["nombre"] ?? "");
$apellidos = trim($data["apellidos"] ?? $_POST["apellidos"] ?? "");
$email     = trim($data["email"] ?? $_POST["email"] ?? "");
$password  = trim($data["password"] ?? $_POST["password"] ?? "");

if ($dni === "" || $nombre === "" || $apellidos === "" || $email === "" || $password === "") {
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "All fields are required"], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "Invalid email format"], JSON_UNESCAPED_UNICODE);
    exit;
}

// Проверка на дубликат email или DNI
$check = $conn->prepare("SELECT id_cliente FROM clientes WHERE email = ? OR dni = ?");
$check->bind_param("ss", $email, $dni);
$check->execute();
if ($check->get_result()->num_rows > 0) {
    http_response_code(409);
    echo json_encode(["ok" => false, "error" => "Email or DNI is already registered"], JSON_UNESCAPED_UNICODE);
    exit;
}

$stmt = $conn->prepare(
    "INSERT INTO clientes (dni, nombre, apellidos, email, `password`, rol, tema)
     VALUES (?, ?, ?, ?, ?, 'user', 'dark')"
);
$stmt->bind_param("sssss", $dni, $nombre, $apellidos, $email, $password);
$stmt->execute();

echo json_encode([
    "ok" => true,
    "id_cliente" => $conn->insert_id
], JSON_UNESCAPED_UNICODE);