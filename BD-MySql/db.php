<?php
// Подключение к локальной БД MySQL в XAMPP
$servidor = "localhost";
$puerto   = 3306;        // порт MySQL из XAMPP Control Panel
$usuario  = "root";
$pass     = "";
$bd       = "web_cine";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($servidor, $usuario, $pass, $bd, $puerto);
    $conn->set_charset("utf8mb4");
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode([
        "ok" => false,
        "error" => "Ошибка подключения к базе данных"
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
?>