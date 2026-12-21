<?php
// Return all categories and movies from MySQL with optional search and category filter
session_start();
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
require_once __DIR__ . "/db.php";

$search   = trim($_GET["search"] ?? "");
$category = (int) ($_GET["category"] ?? 0);

// 1. Load categories for filter dropdown
$categories = [];
$catRes = $conn->query("SELECT id_categoria, nombre FROM categorias ORDER BY nombre ASC");
while ($row = $catRes->fetch_assoc()) {
    $categories[] = $row;
}

// 2. Load movies using LEFT JOIN so no movie is ever hidden
$sql = "SELECT p.id_pelicula, p.titulo, p.id_categoria,
               COALESCE(c.nombre, 'Uncategorized') AS genero,
               p.duracion, p.precio, p.foto, p.sinopsis
        FROM peliculas p
        LEFT JOIN categorias c ON p.id_categoria = c.id_categoria
        WHERE 1=1";

$types = "";
$params = [];

if ($search !== "") {
    $sql .= " AND p.titulo LIKE ?";
    $types .= "s";
    $params[] = "%" . $search . "%";
}

if ($category > 0) {
    $sql .= " AND p.id_categoria = ?";
    $types .= "i";
    $params[] = $category;
}

$sql .= " ORDER BY p.id_pelicula ASC";

$stmt = $conn->prepare($sql);
if ($types !== "") {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();

$movies = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Ensure poster paths always point to the img/ folder
foreach ($movies as &$movie) {
    $foto = trim(str_replace("\\", "/", $movie["foto"] ?? ""));
    if ($foto !== "" && !str_contains($foto, "/") && !str_starts_with($foto, "http")) {
        $movie["foto"] = "img/" . $foto;
    }
}
unset($movie);

echo json_encode([
    "ok" => true,
    "total" => count($movies),
    "categories" => $categories,
    "movies" => $movies
], JSON_UNESCAPED_UNICODE);