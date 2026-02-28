<?php
// router.php

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// Debug (opcional - comentar en producción)
error_log("URI solicitada: " . $uri);

// Servir openapi.yaml
if ($uri === '/openapi.yaml' || $uri === '/openapi.yml') {
    $yamlFile = __DIR__ . '/openapi.yaml';
    if (file_exists($yamlFile)) {
        header('Content-Type: application/x-yaml');
        header('Access-Control-Allow-Origin: *');
        readfile($yamlFile);
        exit;
    }
}

// Servir archivos de Swagger UI
if (strpos($uri, '/swagger') === 0) {
    // Redirigir /swagger a /swagger/
    if ($uri === '/swagger') {
        header('Location: /swagger/');
        exit;
    }
    
    // Construir la ruta completa del archivo
    $filePath = __DIR__ . $uri;
    
    // Si el archivo existe, servirlo
    if (file_exists($filePath) && !is_dir($filePath)) {
        // Determinar el Content-Type
        $extension = pathinfo($filePath, PATHINFO_EXTENSION);
        $contentTypes = [
            'html' => 'text/html',
            'css' => 'text/css',
            'js' => 'application/javascript',
            'json' => 'application/json',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            'ico' => 'image/x-icon'
        ];
        
        if (isset($contentTypes[$extension])) {
            header('Content-Type: ' . $contentTypes[$extension]);
        }
        
        readfile($filePath);
        exit;
    }
    
    // Si no se encuentra el archivo específico, servir index.html
    $indexFile = __DIR__ . '/swagger/index.html';
    if (file_exists($indexFile)) {
        header('Content-Type: text/html');
        readfile($indexFile);
        exit;
    }
}

// Servir archivos estáticos (imágenes, css, js)
$staticFile = __DIR__ . $uri;
if (file_exists($staticFile) && !is_dir($staticFile)) {
    return false; // Dejar que el servidor PHP maneje el archivo
}

// Todas las demás rutas van a index.php (API)
require_once __DIR__ . '/index.php';