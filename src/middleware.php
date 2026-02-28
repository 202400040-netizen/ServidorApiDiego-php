<?php
require_once "jwt.php";

/* Verifica que el usuario esté autenticado mediante un token JWT */
function requireAuth() {
    $headers = getallheaders();

    /* Verifica que exista el header Authorization */
    if (!isset($headers['Authorization'])) {
        http_response_code(401);
        echo json_encode(["error" => "Token requerido"]);
        exit;
    }

    /* Extrae el token quitando la palabra Bearer */
    $token = str_replace("Bearer ", "", $headers['Authorization']);

    /* Valida el token */
    $payload = verifyJWT($token);

    /* Si el token no es válido devuelve error 401 */
    if (!$payload) {
        http_response_code(401);
        echo json_encode(["error" => "Token inválido o expirado"]);
        exit;
    }

    return $payload;
}