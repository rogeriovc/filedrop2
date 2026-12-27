<?php
require __DIR__ . '/helpers.php';

$file     = $_GET['file']     ?? '';
$filename = $_GET['filename'] ?? 'arquivo';

// Segurança: apenas alfanumérico + ponto + hífen
if (!preg_match('/^[a-zA-Z0-9.\-_]+$/', $file)) {
    http_response_code(400);
    echo 'Arquivo inválido.';
    exit;
}

$path = PROCESSED_DIR . basename($file);

if (!file_exists($path)) {
    http_response_code(404);
    echo 'Arquivo não encontrado ou expirado.';
    exit;
}

$ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));
$mime = match($ext) {
    'pdf'  => 'application/pdf',
    'jpg', 'jpeg' => 'image/jpeg',
    'png'  => 'image/png',
    'webp' => 'image/webp',
    'bmp'  => 'image/bmp',
    'gif'  => 'image/gif',
    'doc'  => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    default => 'application/octet-stream',
};

header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . addslashes(basename($filename)) . '"');
header('Content-Length: ' . filesize($path));
readfile($path);
