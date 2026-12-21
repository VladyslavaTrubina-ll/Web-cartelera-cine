<?php
// Start session and protect admin panel by user role
session_start();

if (empty($_SESSION["user"]) || ($_SESSION["user"]["rol"] ?? "") !== "admin") {
    header("Location: index.html");
    exit;
}

require_once __DIR__ . "/BD-MySql/db.php";

// Helper function to safely escape HTML output
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

// Helper function to store flash messages and redirect (PRG pattern)
function redirectWithMessage(string $tab, string $type, string $text, array $extraParams = []): void
{
    $_SESSION["admin_flash"] = ["type" => $type, "text" => $text];
    $query = array_merge(["tab" => $tab], $extraParams);
    header("Location: admin.php?" . http_build_query($query));
    exit;
}

// Normalize poster path and verify file exists in img/
function normalizePosterPath(string $rawPath): string
{
    $path = trim(str_replace("\\", "/", $rawPath));
    if ($path === "") {
        return "";
    }

    // Keep relative img/... path if a full path was provided
    $imgPos = stripos($path, "/img/");
    if ($imgPos !== false) {
        $path = substr($path, $imgPos + 1);
    }

    $path = ltrim($path, "./");
    $path = ltrim($path, "/");

    if (!str_contains($path, "/")) {
        $path = "img/" . $path;
    }

    if (str_contains($path, "..")) {
        throw new RuntimeException("Invalid poster path.");
    }

    if (!is_file(__DIR__ . "/" . $path)) {
        throw new RuntimeException("Image file not found at '{$path}'. Place the file in 'img/' or upload it.");
    }

    return $path;
}

// Handle poster upload or fallback normalized text path
function handlePosterUpload(string $fallbackPath = "", string $unchangedPath = ""): string
{
    if (!isset($_FILES["foto_file"]) || $_FILES["foto_file"]["error"] === UPLOAD_ERR_NO_FILE) {
       return normalizePosterPath($fallbackPath);
    }

    if ($_FILES["foto_file"]["error"] !== UPLOAD_ERR_OK) {
        throw new RuntimeException("File upload failed.");
    }

    $allowedExt = ["jpg", "jpeg", "png", "webp", "avif"];
    $originalName = basename($_FILES["foto_file"]["name"]);
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    if (!in_array($ext, $allowedExt, true)) {
        throw new RuntimeException("Unsupported image format. Allowed: jpg, jpeg, png, webp, avif.");
    }

    $safeName = time() . "_" . preg_replace("/[^a-zA-Z0-9._-]/", "_", $originalName);
    $targetDir = __DIR__ . "/img/";
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    $targetPath = $targetDir . $safeName;
    if (!move_uploaded_file($_FILES["foto_file"]["tmp_name"], $targetPath)) {
        throw new RuntimeException("Could not save uploaded image.");
    }

    return "img/" . $safeName;
}

// Fetch hall seat capacity by hall ID
function getHallCapacity(mysqli $conn, int $idSala): int
{
    $stmt = $conn->prepare("SELECT numero_sillas FROM salas WHERE id_sala = ?");
    $stmt->bind_param("i", $idSala);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return $row ? (int) $row["numero_sillas"] : 0;
}

// Handle POST CRUD operations
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";

    try {
        // --- CATEGORIES CRUD ---
        if ($action === "add_category") {
            $nombre = trim($_POST["nombre"] ?? "");
            $descripcion = trim($_POST["descripcion"] ?? "");

            if ($nombre === "") {
                redirectWithMessage("categories", "error", "Category name is required.");
            }

            $stmt = $conn->prepare("INSERT INTO categorias (nombre, descripcion) VALUES (?, ?)");
            $stmt->bind_param("ss", $nombre, $descripcion);
            $stmt->execute();

            redirectWithMessage("categories", "success", "Category added successfully.");
        }

        if ($action === "edit_category") {
            $id = (int) ($_POST["id_categoria"] ?? 0);
            $nombre = trim($_POST["nombre"] ?? "");
            $descripcion = trim($_POST["descripcion"] ?? "");

            if ($id <= 0 || $nombre === "") {
                redirectWithMessage("categories", "error", "Valid category ID and name are required.");
            }

            $stmt = $conn->prepare("UPDATE categorias SET nombre = ?, descripcion = ? WHERE id_categoria = ?");
            $stmt->bind_param("ssi", $nombre, $descripcion, $id);
            $stmt->execute();

            redirectWithMessage("categories", "success", "Category updated successfully.");
        }

        if ($action === "delete_category") {
            $id = (int) ($_POST["id_categoria"] ?? 0);
            if ($id <= 0) {
                redirectWithMessage("categories", "error", "Invalid category ID.");
            }

            $stmt = $conn->prepare("DELETE FROM categorias WHERE id_categoria = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();

            redirectWithMessage("categories", "success", "Category deleted successfully.");
        }

        // --- MOVIES CRUD ---
        if ($action === "add_movie") {
            $titulo = trim($_POST["titulo"] ?? "");
            $idCategoria = (int) ($_POST["id_categoria"] ?? 0);
            $duracion = (int) ($_POST["duracion"] ?? 0);
            $precio = (float) ($_POST["precio"] ?? 0);
            $sinopsis = trim($_POST["sinopsis"] ?? "");
            $foto = handlePosterUpload($_POST["foto"] ?? "");

            if ($titulo === "" || $idCategoria <= 0 || $duracion <= 0 || $precio <= 0 || $foto === "" || $sinopsis === "") {
                redirectWithMessage("movies", "error", "All movie fields and a poster image are required.");
            }

            $stmt = $conn->prepare(
                "INSERT INTO peliculas (titulo, id_categoria, duracion, precio, foto, sinopsis)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            $stmt->bind_param("siidss", $titulo, $idCategoria, $duracion, $precio, $foto, $sinopsis);
            $stmt->execute();

            redirectWithMessage("movies", "success", "Movie added successfully.");
        }

        if ($action === "edit_movie") {
            $id = (int) ($_POST["id_pelicula"] ?? 0);
            $titulo = trim($_POST["titulo"] ?? "");
            $idCategoria = (int) ($_POST["id_categoria"] ?? 0);
            $duracion = (int) ($_POST["duracion"] ?? 0);
            $precio = (float) ($_POST["precio"] ?? 0);
            $sinopsis = trim($_POST["sinopsis"] ?? "");
            $syncSessionsPrice = isset($_POST["sync_sessions_price"]);

            // Fetch current saved poster path before normalization
            $stmtPrev = $conn->prepare("SELECT foto FROM peliculas WHERE id_pelicula = ?");
            $stmtPrev->bind_param("i", $id);
            $stmtPrev->execute();
            $prevRow = $stmtPrev->get_result()->fetch_assoc();
            $currentFoto = $prevRow["foto"] ?? "";

            $foto = handlePosterUpload($_POST["foto"] ?? "", $currentFoto);

            if ($id <= 0 || $titulo === "" || $idCategoria <= 0 || $duracion <= 0 || $precio <= 0 || $foto === "" || $sinopsis === "") {
                redirectWithMessage("movies", "error", "Please fill in all movie fields correctly.");
            }

            $stmt = $conn->prepare(
                "UPDATE peliculas
                 SET titulo = ?, id_categoria = ?, duracion = ?, precio = ?, foto = ?, sinopsis = ?
                 WHERE id_pelicula = ?"
            );
            $stmt->bind_param("siidssi", $titulo, $idCategoria, $duracion, $precio, $foto, $sinopsis, $id);
            $stmt->execute();

            // Optionally update ticket price for all sessions of this movie
            if ($syncSessionsPrice) {
                $stmtSync = $conn->prepare("UPDATE sesiones SET precio = ? WHERE id_pelicula = ?");
                $stmtSync->bind_param("di", $precio, $id);
                $stmtSync->execute();
                redirectWithMessage("movies", "success", "Movie and all its session prices updated successfully.");
            }

            redirectWithMessage("movies", "success", "Movie updated successfully.");
        }

        if ($action === "delete_movie") {
            $id = (int) ($_POST["id_pelicula"] ?? 0);
            if ($id <= 0) {
                redirectWithMessage("movies", "error", "Invalid movie ID.");
            }

            // Delete related tickets first so sessions and movie can be safely removed
            $conn->begin_transaction();
            try {
                $stmtTickets = $conn->prepare(
                    "DELETE e FROM entradas e
                     INNER JOIN sesiones s ON e.id_sesion = s.id_sesion
                     WHERE s.id_pelicula = ?"
                );
                $stmtTickets->bind_param("i", $id);
                $stmtTickets->execute();

                $stmt = $conn->prepare("DELETE FROM peliculas WHERE id_pelicula = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();

                $conn->commit();
            } catch (Throwable $ex) {
                $conn->rollback();
                throw $ex;
            }

            redirectWithMessage("movies", "success", "Movie deleted successfully.");
        }

        // --- SESSIONS CRUD ---
        if ($action === "add_session") {
            $idPelicula = (int) ($_POST["id_pelicula"] ?? 0);
            $idSala = (int) ($_POST["id_sala"] ?? 0);
            $fecha = trim($_POST["fecha"] ?? "");
            $horaInicio = trim($_POST["hora_inicio"] ?? "");
            $horaFin = trim($_POST["hora_fin"] ?? "");
            $precio = (float) ($_POST["precio"] ?? 0);
            $availableRaw = trim($_POST["available_seats"] ?? "");

            if ($idPelicula <= 0 || $idSala <= 0 || $fecha === "" || $horaInicio === "" || $horaFin === "" || $precio <= 0) {
                redirectWithMessage("sessions", "error", "All session fields are required.");
            }

            $capacity = getHallCapacity($conn, $idSala);
            if ($capacity <= 0) {
                redirectWithMessage("sessions", "error", "Selected hall was not found.");
            }

            if ($availableRaw === "") {
                $espectadores = 0;
            } else {
                $availableSeats = (int) $availableRaw;
                if ($availableSeats < 0 || $availableSeats > $capacity) {
                    redirectWithMessage("sessions", "error", "Available seats must be between 0 and {$capacity} for the selected hall.");
                }
                $espectadores = $capacity - $availableSeats;
            }

            $stmt = $conn->prepare(
                "INSERT INTO sesiones (id_pelicula, id_sala, fecha, hora_inicio, hora_fin, precio, espectadores)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->bind_param("iisssdi", $idPelicula, $idSala, $fecha, $horaInicio, $horaFin, $precio, $espectadores);
            $stmt->execute();

            redirectWithMessage("sessions", "success", "Session added successfully.");
        }

        if ($action === "edit_session") {
            $id = (int) ($_POST["id_sesion"] ?? 0);
            $idPelicula = (int) ($_POST["id_pelicula"] ?? 0);
            $idSala = (int) ($_POST["id_sala"] ?? 0);
            $fecha = trim($_POST["fecha"] ?? "");
            $horaInicio = trim($_POST["hora_inicio"] ?? "");
            $horaFin = trim($_POST["hora_fin"] ?? "");
            $precio = (float) ($_POST["precio"] ?? 0);
            $availableRaw = trim($_POST["available_seats"] ?? "");
            $filterMovie = (int) ($_POST["return_filter_movie"] ?? 0);
            $extra = $filterMovie > 0 ? ["filter_movie" => $filterMovie] : [];

            if ($id <= 0 || $idPelicula <= 0 || $idSala <= 0 || $fecha === "" || $horaInicio === "" || $horaFin === "" || $precio <= 0 || $availableRaw === "") {
                redirectWithMessage("sessions", "error", "Please fill in all session fields correctly.", $extra);
            }

            $capacity = getHallCapacity($conn, $idSala);
            if ($capacity <= 0) {
                redirectWithMessage("sessions", "error", "Selected hall was not found.", $extra);
            }

            $availableSeats = (int) $availableRaw;
            if ($availableSeats < 0 || $availableSeats > $capacity) {
                redirectWithMessage("sessions", "error", "Available seats must be between 0 and {$capacity} for the selected hall.", $extra);
            }

            $espectadores = $capacity - $availableSeats;

            $stmt = $conn->prepare(
                "UPDATE sesiones
                 SET id_pelicula = ?, id_sala = ?, fecha = ?, hora_inicio = ?, hora_fin = ?, precio = ?, espectadores = ?
                 WHERE id_sesion = ?"
            );
            $stmt->bind_param("iisssdii", $idPelicula, $idSala, $fecha, $horaInicio, $horaFin, $precio, $espectadores, $id);
            $stmt->execute();

            redirectWithMessage("sessions", "success", "Session #" . $id . " updated successfully.", $extra);
        }

        if ($action === "delete_session") {
            $id = (int) ($_POST["id_sesion"] ?? 0);
            $filterMovie = (int) ($_POST["return_filter_movie"] ?? 0);
            $extra = $filterMovie > 0 ? ["filter_movie" => $filterMovie] : [];

            if ($id <= 0) {
                redirectWithMessage("sessions", "error", "Invalid session ID.", $extra);
            }

            // Delete tickets linked to this session first so foreign key constraint allows deletion
            $conn->begin_transaction();
            try {
                $stmtTickets = $conn->prepare("DELETE FROM entradas WHERE id_sesion = ?");
                $stmtTickets->bind_param("i", $id);
                $stmtTickets->execute();

                $stmt = $conn->prepare("DELETE FROM sesiones WHERE id_sesion = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();

                $conn->commit();
            } catch (Throwable $ex) {
                $conn->rollback();
                throw $ex;
            }

            redirectWithMessage("sessions", "success", "Session deleted successfully.", $extra);
        }
    } catch (mysqli_sql_exception $e) {
        $tab = str_contains($action, "category")
            ? "categories"
            : (str_contains($action, "session") ? "sessions" : "movies");

        if ($e->getCode() === 1451) {
            redirectWithMessage($tab, "error", "Cannot delete record because related items exist in the database.");
        }
        if ($e->getCode() === 1062) {
            redirectWithMessage($tab, "error", "A record with this unique value already exists.");
        }
        redirectWithMessage($tab, "error", "Database error: " . $e->getMessage());
    } catch (RuntimeException $e) {
        redirectWithMessage("movies", "error", $e->getMessage());
    }
}

// Active tab and flash notification
$allowedTabs = ["info", "categories", "movies", "sessions"];
$activeTab = $_GET["tab"] ?? "info";
if (!in_array($activeTab, $allowedTabs, true)) {
    $activeTab = "info";
}

$flash = $_SESSION["admin_flash"] ?? null;
unset($_SESSION["admin_flash"]);

// Scan img/ folder to suggest existing poster files
$availablePosters = [];
$imgDir = __DIR__ . "/img";
if (is_dir($imgDir)) {
    $allowedExt = ["jpg", "jpeg", "png", "webp", "avif"];
    foreach (scandir($imgDir) as $file) {
        if ($file === "." || $file === "..") {
            continue;
        }
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (in_array($ext, $allowedExt, true)) {
            $availablePosters[] = "img/" . $file;
        }
    }
    sort($availablePosters);
}

// Fetch records for display
$categories = $conn->query("SELECT id_categoria, nombre, descripcion FROM categorias ORDER BY id_categoria ASC")->fetch_all(MYSQLI_ASSOC);

$movies = $conn->query(
    "SELECT p.id_pelicula, p.titulo, p.id_categoria, c.nombre AS categoria_nombre,
            p.duracion, p.precio, p.foto, p.sinopsis
     FROM peliculas p
     INNER JOIN categorias c ON p.id_categoria = c.id_categoria
     ORDER BY p.id_pelicula ASC"
)->fetch_all(MYSQLI_ASSOC);

$halls = $conn->query("SELECT id_sala, nombre, numero_sillas FROM salas ORDER BY id_sala ASC")->fetch_all(MYSQLI_ASSOC);

// Optional movie filter for sessions tab
$filterMovieId = (int) ($_GET["filter_movie"] ?? 0);
if ($filterMovieId > 0) {
    $stmtSes = $conn->prepare(
        "SELECT s.id_sesion, s.id_pelicula, p.titulo AS pelicula_titulo, sa.nombre AS sala_nombre,
                s.fecha, TIME_FORMAT(s.hora_inicio, '%H:%i') AS hora_inicio,
                TIME_FORMAT(s.hora_fin, '%H:%i') AS hora_fin, s.precio, s.espectadores, sa.numero_sillas
         FROM sesiones s
         INNER JOIN peliculas p ON s.id_pelicula = p.id_pelicula
         INNER JOIN salas sa ON s.id_sala = sa.id_sala
         WHERE s.id_pelicula = ?
         ORDER BY s.fecha ASC, s.hora_inicio ASC"
    );
    $stmtSes->bind_param("i", $filterMovieId);
    $stmtSes->execute();
    $sessions = $stmtSes->get_result()->fetch_all(MYSQLI_ASSOC);
} else {
    $sessions = $conn->query(
        "SELECT s.id_sesion, s.id_pelicula, p.titulo AS pelicula_titulo, sa.nombre AS sala_nombre,
                s.fecha, TIME_FORMAT(s.hora_inicio, '%H:%i') AS hora_inicio,
                TIME_FORMAT(s.hora_fin, '%H:%i') AS hora_fin, s.precio, s.espectadores, sa.numero_sillas
         FROM sesiones s
         INNER JOIN peliculas p ON s.id_pelicula = p.id_pelicula
         INNER JOIN salas sa ON s.id_sala = sa.id_sala
         ORDER BY s.fecha DESC, s.hora_inicio ASC"
    )->fetch_all(MYSQLI_ASSOC);
}

$totalSessionsCount = (int) $conn->query("SELECT COUNT(*) AS total FROM sesiones")->fetch_assoc()["total"];
$usersCount = (int) $conn->query("SELECT COUNT(*) AS total FROM clientes")->fetch_assoc()["total"];

// Load item for editing if requested via GET
$editCategory = null;
if ($activeTab === "categories" && isset($_GET["edit_cat"])) {
    $editId = (int) $_GET["edit_cat"];
    $stmt = $conn->prepare("SELECT id_categoria, nombre, descripcion FROM categorias WHERE id_categoria = ?");
    $stmt->bind_param("i", $editId);
    $stmt->execute();
    $editCategory = $stmt->get_result()->fetch_assoc();
}

$editMovie = null;
if ($activeTab === "movies" && isset($_GET["edit_movie"])) {
    $editId = (int) $_GET["edit_movie"];
    $stmt = $conn->prepare(
        "SELECT id_pelicula, titulo, id_categoria, duracion, precio, foto, sinopsis
         FROM peliculas WHERE id_pelicula = ?"
    );
    $stmt->bind_param("i", $editId);
    $stmt->execute();
    $editMovie = $stmt->get_result()->fetch_assoc();
}

$editSession = null;
if ($activeTab === "sessions" && isset($_GET["edit_session"])) {
    $editId = (int) $_GET["edit_session"];
    $stmt = $conn->prepare(
        "SELECT s.id_sesion, s.id_pelicula, s.id_sala, s.fecha,
                TIME_FORMAT(s.hora_inicio, '%H:%i') AS hora_inicio,
                TIME_FORMAT(s.hora_fin, '%H:%i') AS hora_fin,
                s.precio, s.espectadores, sa.numero_sillas
         FROM sesiones s
         INNER JOIN salas sa ON s.id_sala = sa.id_sala
         WHERE s.id_sesion = ?"
    );
    $stmt->bind_param("i", $editId);
    $stmt->execute();
    $editSession = $stmt->get_result()->fetch_assoc();
}

$editSessionAvailable = $editSession
    ? max(0, (int) $editSession["numero_sillas"] - (int) $editSession["espectadores"])
    : "";

$currentTheme = $_SESSION["user"]["tema"] ?? "dark";
?>
<!doctype html>
<html lang="en" data-theme="<?= e($currentTheme) ?>">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Admin Panel</title>
    <link rel="stylesheet" href="css/estilos.css" />
    <script type="module" src="js/header.js"></script>
    <script type="module" src="js/futer.js"></script>
  </head>
  <body>
    <header id="header"></header>

    <main class="admin-container">
      <h1>Admin Panel</h1>

      <!-- Navigation tabs -->
      <nav class="admin-tabs" aria-label="Admin sections">
        <a href="admin.php?tab=info" class="<?= $activeTab === "info" ? "active" : "" ?>">Information</a>
        <a href="admin.php?tab=categories" class="<?= $activeTab === "categories" ? "active" : "" ?>">Categories</a>
        <a href="admin.php?tab=movies" class="<?= $activeTab === "movies" ? "active" : "" ?>">Movies</a>
        <a href="admin.php?tab=sessions" class="<?= $activeTab === "sessions" ? "active" : "" ?>">Sessions</a>
      </nav>

      <?php if ($flash): ?>
        <div class="admin-alert <?= e($flash["type"]) ?>">
          <?= e($flash["text"]) ?>
        </div>
      <?php endif; ?>

      <!-- TAB 1: INFORMATION -->
      <?php if ($activeTab === "info"): ?>
        <section class="admin-card">
          <h2>Welcome to the Admin Panel</h2>
          <p class="admin-intro">
            Signed in as <strong><?= e($_SESSION["user"]["nombre"] . " " . $_SESSION["user"]["apellidos"]) ?></strong> (Administrator).
            Use the tabs above to manage catalog categories, movies, and cinema sessions directly in MySQL.
          </p>

          <div class="admin-stats">
            <div class="stat-box">
              <span class="stat-number"><?= count($categories) ?></span>
              <span class="stat-label">Categories</span>
            </div>
            <div class="stat-box">
              <span class="stat-number"><?= count($movies) ?></span>
              <span class="stat-label">Movies</span>
            </div>
            <div class="stat-box">
              <span class="stat-number"><?= $totalSessionsCount ?></span>
              <span class="stat-label">Sessions</span>
            </div>
            <div class="stat-box">
              <span class="stat-number"><?= $usersCount ?></span>
              <span class="stat-label">Users</span>
            </div>
          </div>
        </section>
      <?php endif; ?>

      <!-- TAB 2: CATEGORIES CRUD -->
      <?php if ($activeTab === "categories"): ?>
        <section class="admin-card">
          <h2><?= $editCategory ? "Edit Category #" . e($editCategory["id_categoria"]) : "Add New Category" ?></h2>

          <form method="post" action="admin.php?tab=categories" class="admin-form" id="formCategory">
            <input type="hidden" name="action" value="<?= $editCategory ? "edit_category" : "add_category" ?>" />
            <?php if ($editCategory): ?>
              <input type="hidden" name="id_categoria" value="<?= e($editCategory["id_categoria"]) ?>" />
            <?php endif; ?>

            <div class="admin-field">
              <label for="cat_nombre">Category name:</label>
              <input type="text" id="cat_nombre" name="nombre" required maxlength="60" value="<?= e($editCategory["nombre"] ?? "") ?>" />
            </div>

            <div class="admin-field">
              <label for="cat_descripcion">Description:</label>
              <input type="text" id="cat_descripcion" name="descripcion" maxlength="255" value="<?= e($editCategory["descripcion"] ?? "") ?>" />
            </div>

            <div class="admin-form-actions">
              <button type="submit" class="admin-btn-primary">
                <?= $editCategory ? "Save changes" : "Add category" ?>
              </button>
              <?php if ($editCategory): ?>
                <a href="admin.php?tab=categories" class="admin-btn-secondary">Cancel</a>
              <?php endif; ?>
            </div>
            <p class="admin-validation-msg" id="categoryError"></p>
          </form>
        </section>

        <section class="admin-card">
          <h2>Categories List</h2>
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Name</th>
                  <th>Description</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($categories as $cat): ?>
                  <tr>
                    <td><?= e($cat["id_categoria"]) ?></td>
                    <td><?= e($cat["nombre"]) ?></td>
                    <td><?= e($cat["descripcion"] ?? "") ?></td>
                    <td>
                      <div class="admin-actions-wrap">
                        <a href="admin.php?tab=categories&edit_cat=<?= e($cat["id_categoria"]) ?>" class="btn-edit">Edit</a>
                        <form method="post" action="admin.php?tab=categories" class="inline-delete-form">
                          <input type="hidden" name="action" value="delete_category" />
                          <input type="hidden" name="id_categoria" value="<?= e($cat["id_categoria"]) ?>" />
                          <button type="submit" class="btn-delete" data-confirm="Delete category '<?= e($cat["nombre"]) ?>'?">Delete</button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>
      <?php endif; ?>

      <!-- TAB 3: MOVIES CRUD -->
      <?php if ($activeTab === "movies"): ?>
        <section class="admin-card">
          <h2><?= $editMovie ? "Edit Movie #" . e($editMovie["id_pelicula"]) : "Add New Movie" ?></h2>

          <form method="post" action="admin.php?tab=movies" enctype="multipart/form-data" class="admin-form" id="formMovie">
            <input type="hidden" name="action" value="<?= $editMovie ? "edit_movie" : "add_movie" ?>" />
            <?php if ($editMovie): ?>
              <input type="hidden" name="id_pelicula" value="<?= e($editMovie["id_pelicula"]) ?>" />
            <?php endif; ?>

            <div class="admin-form-grid">
              <div class="admin-field">
                <label for="mov_titulo">Title:</label>
                <input type="text" id="mov_titulo" name="titulo" required maxlength="150" value="<?= e($editMovie["titulo"] ?? "") ?>" />
              </div>

              <div class="admin-field">
                <label for="mov_categoria">Category:</label>
                <select id="mov_categoria" name="id_categoria" required>
                  <option value="">Select category...</option>
                  <?php foreach ($categories as $cat): ?>
                    <option value="<?= e($cat["id_categoria"]) ?>" <?= isset($editMovie) && (int)$editMovie["id_categoria"] === (int)$cat["id_categoria"] ? "selected" : "" ?>>
                      <?= e($cat["nombre"]) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="admin-field">
                <label for="mov_duracion">Duration (min):</label>
                <input type="number" id="mov_duracion" name="duracion" required min="1" max="500" value="<?= e($editMovie["duracion"] ?? "") ?>" />
              </div>

              <div class="admin-field">
                <label for="mov_precio">Base price (€):</label>
                <input type="number" id="mov_precio" name="precio" required min="0.50" step="0.01" value="<?= e($editMovie["precio"] ?? "") ?>" />
              </div>

              <div class="admin-field">
                <label for="mov_foto">Poster path (choose from img/ or type filename):</label>
                <input type="text" id="mov_foto" name="foto" list="existingPosters" placeholder="img/example.jpg" value="<?= e($editMovie["foto"] ?? "") ?>" />
                <datalist id="existingPosters">
                  <?php
              $selectedPoster = $editMovie["foto"] ?? "";
              if ($selectedPoster !== "" && !str_contains($selectedPoster, "/")) {
                  $selectedPoster = "img/" . $selectedPoster;
              }
              ?>
              <div class="admin-field">
                <label for="mov_foto">Choose poster from img/ folder:</label>
                <select id="mov_foto" name="foto">
                  <option value="">-- Select image from img/ --</option>
                  <?php foreach ($availablePosters as $posterPath): ?>
                    <option value="<?= e($posterPath) ?>" <?= $selectedPoster === $posterPath ? "selected" : "" ?>>
                      <?= e(basename($posterPath)) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
                </datalist>
              </div>

              

              <div class="admin-field">
                <label for="mov_foto_file">Or upload poster image:</label>
                <input type="file" id="mov_foto_file" name="foto_file" accept=".jpg,.jpeg,.png,.webp,.avif" />
              </div>
            </div>

            <?php if ($editMovie): ?>
              <label class="admin-checkbox-label">
                <input type="checkbox" name="sync_sessions_price" value="1" />
                <span>Also update ticket price for all existing sessions of this movie</span>
              </label>
            <?php endif; ?>

            <div class="admin-field">
              <label for="mov_sinopsis">Synopsis:</label>
              <textarea id="mov_sinopsis" name="sinopsis" rows="3" required><?= e($editMovie["sinopsis"] ?? "") ?></textarea>
            </div>

            <div class="admin-form-actions">
              <button type="submit" class="admin-btn-primary">
                <?= $editMovie ? "Save movie" : "Add movie" ?>
              </button>
              <?php if ($editMovie): ?>
                <a href="admin.php?tab=movies" class="admin-btn-secondary">Cancel</a>
              <?php endif; ?>
            </div>
            <p class="admin-validation-msg" id="movieError"></p>
          </form>
        </section>

        <section class="admin-card">
          <h2>Movies Catalog</h2>
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Poster</th>
                  <th>Title</th>
                  <th>Category</th>
                  <th>Duration</th>
                  <th>Base Price</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($movies as $movie): ?>
                  <tr>
                    <td><?= e($movie["id_pelicula"]) ?></td>
                    <td><img src="<?= e($movie["foto"]) ?>" alt="<?= e($movie["titulo"]) ?>" class="admin-thumb" /></td>
                    <td><?= e($movie["titulo"]) ?></td>
                    <td><?= e($movie["categoria_nombre"]) ?></td>
                    <td><?= e($movie["duracion"]) ?> min</td>
                    <td><?= e(number_format((float)$movie["precio"], 2)) ?> €</td>
                    <td>
                      <div class="admin-actions-wrap">
                        <a href="admin.php?tab=movies&edit_movie=<?= e($movie["id_pelicula"]) ?>" class="btn-edit">Edit</a>
                        <form method="post" action="admin.php?tab=movies" class="inline-delete-form">
                          <input type="hidden" name="action" value="delete_movie" />
                          <input type="hidden" name="id_pelicula" value="<?= e($movie["id_pelicula"]) ?>" />
                          <button type="submit" class="btn-delete" data-confirm="Delete movie '<?= e($movie["titulo"]) ?>'?">Delete</button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>
      <?php endif; ?>

      <!-- TAB 4: SESSIONS CRUD -->
      <?php if ($activeTab === "sessions"): ?>
        <section class="admin-card">
          <h2><?= $editSession ? "Edit Session #" . e($editSession["id_sesion"]) : "Add New Session" ?></h2>

          <form method="post" action="admin.php?tab=sessions" class="admin-form" id="formSession" data-mode="<?= $editSession ? "edit" : "add" ?>">
            <input type="hidden" name="action" value="<?= $editSession ? "edit_session" : "add_session" ?>" />
            <?php if ($editSession): ?>
              <input type="hidden" name="id_sesion" value="<?= e($editSession["id_sesion"]) ?>" />
              <input type="hidden" name="return_filter_movie" value="<?= e($filterMovieId) ?>" />
            <?php endif; ?>

            <div class="admin-form-grid">
              <div class="admin-field">
                <label for="ses_pelicula">Movie:</label>
                <select id="ses_pelicula" name="id_pelicula" required>
                  <option value="">Select movie...</option>
                  <?php foreach ($movies as $movie): ?>
                    <option value="<?= e($movie["id_pelicula"]) ?>" <?= isset($editSession) && (int)$editSession["id_pelicula"] === (int)$movie["id_pelicula"] ? "selected" : "" ?>>
                      <?= e($movie["titulo"]) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="admin-field">
                <label for="ses_sala">Hall:</label>
                <select id="ses_sala" name="id_sala" required>
                  <option value="" data-seats="0">Select hall...</option>
                  <?php foreach ($halls as $hall): ?>
                    <option
                      value="<?= e($hall["id_sala"]) ?>"
                      data-seats="<?= e($hall["numero_sillas"]) ?>"
                      <?= isset($editSession) && (int)$editSession["id_sala"] === (int)$hall["id_sala"] ? "selected" : "" ?>
                    >
                      <?= e($hall["nombre"]) ?> (<?= e($hall["numero_sillas"]) ?> seats)
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="admin-field">
                <label for="ses_fecha">Date:</label>
                <input type="date" id="ses_fecha" name="fecha" required value="<?= e($editSession["fecha"] ?? "") ?>" />
              </div>

              <div class="admin-field">
                <label for="ses_inicio">Start time:</label>
                <input type="time" id="ses_inicio" name="hora_inicio" required value="<?= e($editSession["hora_inicio"] ?? "") ?>" />
              </div>

              <div class="admin-field">
                <label for="ses_fin">End time:</label>
                <input type="time" id="ses_fin" name="hora_fin" required value="<?= e($editSession["hora_fin"] ?? "") ?>" />
              </div>

              <div class="admin-field">
                <label for="ses_precio">Ticket price (€):</label>
                <input type="number" id="ses_precio" name="precio" required min="0.50" step="0.01" value="<?= e($editSession["precio"] ?? "8.50") ?>" />
              </div>

              <div class="admin-field">
                <label for="ses_available">
                  Available seats <span id="hallCapacityHint"><?= $editSession ? "(0 – " . e($editSession["numero_sillas"]) . ")" : "" ?></span>:
                </label>
                <input
                  type="number"
                  id="ses_available"
                  name="available_seats"
                  required
                  min="0"
                  max="<?= $editSession ? e($editSession["numero_sillas"]) : "500" ?>"
                  placeholder="Select hall first"
                  value="<?= e($editSessionAvailable) ?>"
                />
              </div>
            </div>

            <div class="admin-form-actions">
              <button type="submit" class="admin-btn-primary">
                <?= $editSession ? "Save session" : "Add session" ?>
              </button>
              <?php if ($editSession): ?>
                <a href="admin.php?tab=sessions<?= $filterMovieId > 0 ? "&filter_movie=" . e($filterMovieId) : "" ?>" class="admin-btn-secondary">Cancel</a>
              <?php endif; ?>
            </div>
            <p class="admin-validation-msg" id="sessionError"></p>
          </form>
        </section>

        <section class="admin-card">
          <div class="admin-section-header">
            <h2>Scheduled Sessions</h2>
            <form method="get" action="admin.php" class="admin-filter-form">
              <input type="hidden" name="tab" value="sessions" />
              <select name="filter_movie" onchange="this.form.submit()" aria-label="Filter sessions by movie">
                <option value="0">All movies</option>
                <?php foreach ($movies as $movie): ?>
                  <option value="<?= e($movie["id_pelicula"]) ?>" <?= $filterMovieId === (int)$movie["id_pelicula"] ? "selected" : "" ?>>
                    <?= e($movie["titulo"]) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </form>
          </div>

          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Movie</th>
                  <th>Hall</th>
                  <th>Date</th>
                  <th>Time</th>
                  <th>Price</th>
                  <th>Available</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($sessions as $ses): ?>
                  <?php $available = max(0, (int) $ses["numero_sillas"] - (int) $ses["espectadores"]); ?>
                  <tr>
                    <td><?= e($ses["id_sesion"]) ?></td>
                    <td><?= e($ses["pelicula_titulo"]) ?></td>
                    <td><?= e($ses["sala_nombre"]) ?></td>
                    <td><?= e($ses["fecha"]) ?></td>
                    <td><?= e($ses["hora_inicio"]) ?> – <?= e($ses["hora_fin"]) ?></td>
                    <td><?= e(number_format((float)$ses["precio"], 2)) ?> €</td>
                    <td><?= e($available) ?></td>
                    <td>
                      <div class="admin-actions-wrap">
                        <a href="admin.php?tab=sessions&edit_session=<?= e($ses["id_sesion"]) ?><?= $filterMovieId > 0 ? "&filter_movie=" . e($filterMovieId) : "" ?>" class="btn-edit">Edit</a>
                        <form method="post" action="admin.php?tab=sessions" class="inline-delete-form">
                          <input type="hidden" name="action" value="delete_session" />
                          <input type="hidden" name="id_sesion" value="<?= e($ses["id_sesion"]) ?>" />
                          <input type="hidden" name="return_filter_movie" value="<?= e($filterMovieId) ?>" />
                          <button type="submit" class="btn-delete" data-confirm="Delete session #<?= e($ses["id_sesion"]) ?>?">Delete</button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>
      <?php endif; ?>
    </main>

    <script type="module" src="js/admin.js"></script>
  </body>
</html>