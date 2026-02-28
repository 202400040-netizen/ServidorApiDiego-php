<?php
header("Content-Type: application/json");

/* Maneja la solicitud OPTIONS para CORS */
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once "middleware.php";
require_once "jwt.php";

/* Conexión a la base de datos SQLite */
$dbPath = getenv('SQLITE_PATH');
$db = new PDO("sqlite:$dbPath");
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

/* Crea la tabla de usuarios si no existe */
$db->exec("
    CREATE TABLE IF NOT EXISTS usuarios (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        email TEXT UNIQUE NOT NULL,
        password TEXT NOT NULL,
        role TEXT NOT NULL DEFAULT 'user',
        creado_en DATETIME DEFAULT CURRENT_TIMESTAMP
    )
");

/* Crea la tabla de mensajes si no existe */
$db->exec("
    CREATE TABLE IF NOT EXISTS mensajes (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        texto TEXT NOT NULL,
        creado_en DATETIME DEFAULT CURRENT_TIMESTAMP
    )
");

/* Obtiene datos de la petición */
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];
$data = json_decode(file_get_contents("php://input"), true);

/* Registro de usuario */
if ($uri === '/register' && $method === 'POST') {
    $hash = password_hash($data['password'], PASSWORD_BCRYPT);

    $stmt = $db->prepare(
        "INSERT INTO usuarios (email, password) VALUES (:email, :password)"
    );
    $stmt->execute([
        'email' => $data['email'],
        'password' => $hash
    ]);

    echo json_encode(["ok" => true]);
    exit;
}

/* Inicio de sesión y generación de token */
if ($uri === '/login' && $method === 'POST') {
    $stmt = $db->prepare(
        "SELECT * FROM usuarios WHERE email = :email"
    );
    $stmt->execute(['email' => $data['email']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    /* Verifica credenciales */
    if (!$user || !password_verify($data['password'], $user['password'])) {
        http_response_code(401);
        echo json_encode(["error" => "Credenciales incorrectas"]);
        exit;
    }

    /* Crea el token JWT con expiración de 1 hora */
    $token = createJWT([
        "user_id" => $user['id'],
        "email" => $user['email'],
        "role" => $user['role'],
        "exp" => time() + 3600
    ]);

    echo json_encode(["token" => $token]);
    exit;
}

/* Devuelve datos del usuario autenticado */
if ($uri === '/me' && $method === 'GET') {
    $user = requireAuth();

    echo json_encode([
        "id" => $user['user_id'],
        "email" => $user['email'],
        "role" => $user['role']
    ]);
    exit;
}

/* Lista todos los usuarios solo para admin */
if ($uri === '/usuarios' && $method === 'GET') {
    requireAdmin();

    $stmt = $db->query("SELECT id, email, role, creado_en FROM usuarios");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

/* Obtiene todos los mensajes */
if ($uri === '/' && $method === 'GET') {
    $stmt = $db->query("SELECT * FROM mensajes ORDER BY id DESC");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

/* Crea un mensaje (requiere autenticación) */
if ($uri === '/' && $method === 'POST') {
    requireAuth();

    $stmt = $db->prepare(
        "INSERT INTO mensajes (texto) VALUES (:texto)"
    );
    $stmt->execute(['texto' => $data['texto']]);

    echo json_encode(["ok" => true]);
    exit;
}

/* Actualiza un mensaje por ID (requiere autenticación) */
if (preg_match('#^/mensajes/(\d+)$#', $uri, $m) && $method === 'PATCH') {
    requireAuth();

    $stmt = $db->prepare(
        "UPDATE mensajes SET texto = :texto WHERE id = :id"
    );
    $stmt->execute([
        'texto' => $data['texto'],
        'id' => $m[1]
    ]);

    echo json_encode(["ok" => true]);
    exit;
}

/* Elimina un mensaje por ID (solo admin) */
if (preg_match('#^/mensajes/(\d+)$#', $uri, $m) && $method === 'DELETE') {
    requireAdmin();

    $stmt = $db->prepare("DELETE FROM mensajes WHERE id = :id");
    $stmt->execute(['id' => $m[1]]);

    echo json_encode(["ok" => true]);
    exit;
}

/* Respuesta por defecto si la ruta no existe */
http_response_code(404);
echo json_encode(["error" => "Ruta no encontrada"]);