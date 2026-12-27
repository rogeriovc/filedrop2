<?php

// Habilita CORS total
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

error_reporting(0);
ini_set('display_errors', 0);

define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('PROCESSED_DIR', __DIR__ . '/../processed/');

if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0777, true);
if (!is_dir(PROCESSED_DIR)) mkdir(PROCESSED_DIR, 0777, true);

function json_out($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function json_err($msg, $code = 400) {
    json_out(['error' => $msg], $code);
}

/**
 * Salva upload (suporta arquivo normal ou Base64 para maior estabilidade no celular)
 */
function save_upload($file_data, $allowed_exts) {
    // Se for Base64 (enviado como string no JSON)
    if (is_string($file_data) && strpos($file_data, 'base64,') !== false) {
        list($header, $data) = explode('base64,', $file_data);
        $decoded = base64_decode($data);
        if (!$decoded) json_err('Erro ao decodificar arquivo Base64.');
        
        $ext = 'pdf'; // Default para PDFs problemáticos
        if (strpos($header, 'image/jpeg') !== false) $ext = 'jpg';
        if (strpos($header, 'image/png') !== false) $ext = 'png';
        
        $uid = bin2hex(random_bytes(16));
        $path = UPLOAD_DIR . $uid . '.' . $ext;
        file_put_contents($path, $decoded);
        return ['path' => $path, 'uid' => $uid, 'ext' => $ext];
    } 
    
    // Se for upload tradicional via $_FILES
    if (is_array($file_data) && isset($file_data['tmp_name'])) {
        $ext = strtolower(pathinfo($file_data['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed_exts)) json_err('Formato não permitido: ' . $ext);
        
        $uid = bin2hex(random_bytes(16));
        $path = UPLOAD_DIR . $uid . '.' . $ext;
        if (!move_uploaded_file($file_data['tmp_name'], $path)) json_err('Erro ao salvar arquivo.');
        return ['path' => $path, 'uid' => $uid, 'ext' => $ext];
    }

    json_err('Dados de arquivo inválidos.');
}

function cleanup() {
    $limit = time() - 300;
    foreach ([UPLOAD_DIR, PROCESSED_DIR] as $dir) {
        if (!is_dir($dir)) continue;
        foreach (glob($dir . '*') as $f) {
            if (is_file($f) && filemtime($f) < $limit) @unlink($f);
        }
    }
}

cleanup();
