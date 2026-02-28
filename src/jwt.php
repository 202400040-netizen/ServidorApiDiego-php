<?php

/* Clave secreta utilizada para firmar y verificar los tokens */
$SECRET_KEY = "DIEGOWAPO";

/* Codifica datos en formato Base64 URL seguro */
function base64url_encode($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

/* Decodifica datos en formato Base64 URL seguro */
function base64url_decode($data) {
    return base64_decode(strtr($data, '-_', '+/'));
}

/* Crea un token JWT firmado con el algoritmo HS256 */
function createJWT($payload) {
    global $SECRET_KEY;

    /* Genera el header del token */
    $header = base64url_encode(json_encode(["alg"=>"HS256","typ"=>"JWT"]));

    /* Codifica el payload */
    $payload = base64url_encode(json_encode($payload));

    /* Genera la firma usando HMAC SHA256 */
    $signature = hash_hmac(
        'sha256',
        "$header.$payload",
        $SECRET_KEY,
        true
    );

    /* Retorna el token completo */
    return "$header.$payload." . base64url_encode($signature);
}

/* Verifica que el token JWT sea válido y no esté expirado */
function verifyJWT($jwt) {
    global $SECRET_KEY;

    /* Divide el token en sus tres partes */
    $parts = explode('.', $jwt);
    if (count($parts) !== 3) return false;

    [$header, $payload, $signature] = $parts;

    /* Genera nuevamente la firma para compararla */
    $valid = base64url_encode(
        hash_hmac('sha256', "$header.$payload", $SECRET_KEY, true)
    );

    /* Si la firma no coincide el token es inválido */
    if ($signature !== $valid) return false;

    /* Decodifica el payload */
    $data = json_decode(base64url_decode($payload), true);

    /* Verifica si el token ha expirado */
    if ($data['exp'] < time()) return false;

    return $data;
}