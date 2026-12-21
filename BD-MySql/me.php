<?php
session_start();
header("Content-Type: application/json; charset=utf-8");

if (!empty($_SESSION["user"])) {
    echo json_encode([
        "ok" => true,
        "user" => $_SESSION["user"],
        "tema" => $_SESSION["user"]["tema"] ?? "dark"
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode([
    "ok" => true,
    "user" => null,
    "tema" => $_SESSION["tema"] ?? "dark"
], JSON_UNESCAPED_UNICODE);