<?php
require __DIR__ . '/helpers.php';

header('Content-Type: application/json');

$allowed = ['jpg','jpeg','png','webp','bmp','gif'];

// Suporta JSON (Base64) ou FormData (Tradicional)
$input = json_decode(file_get_contents('php://input'), true);
$image_data = $input['image'] ?? $_FILES['image'] ?? null;
$format = strtolower(trim($input['format'] ?? $_POST['format'] ?? 'png'));

if (!$image_data) json_err('Nenhuma imagem enviada.');
if (!in_array($format, $allowed)) json_err('Formato de destino inválido.');

$info = save_upload($image_data, $allowed);
$src_path = $info['path'];
$src_ext  = $info['ext'];
$orig_name = 'convertida';

// Cria resource GD
$img = match($src_ext) {
    'jpg', 'jpeg' => imagecreatefromjpeg($src_path),
    'png'         => imagecreatefrompng($src_path),
    'webp'        => imagecreatefromwebp($src_path),
    'bmp'         => imagecreatefrombmp($src_path),
    'gif'         => imagecreatefromgif($src_path),
    default       => null
};

// Corrige imagecreampng -> imagecreatefrompng (typo fix via fallback)
if (!$img && $src_ext === 'png') $img = imagecreatefrompng($src_path);
if (!$img) { @unlink($src_path); json_err('Não foi possível processar a imagem.'); }

// Para JPG, fundo branco (sem transparência)
if (in_array($format, ['jpg','jpeg'])) {
    $w = imagesx($img); $h = imagesy($img);
    $bg = imagecreatetruecolor($w, $h);
    imagefill($bg, 0, 0, imagecolorallocate($bg, 255, 255, 255));
    imagecopy($bg, $img, 0, 0, 0, 0, $w, $h);
    imagedestroy($img);
    $img = $bg;
}

$uid     = bin2hex(random_bytes(16));
$out_ext = ($format === 'jpeg') ? 'jpg' : $format;
$outfile = $uid . '.' . $out_ext;
$outpath = PROCESSED_DIR . $outfile;

$ok = match($format) {
    'jpg', 'jpeg' => imagejpeg($img, $outpath, 92),
    'png'         => imagepng($img, $outpath),
    'webp'        => imagewebp($img, $outpath, 90),
    'bmp'         => imagebmp($img, $outpath),
    'gif'         => imagegif($img, $outpath),
    default       => false
};

imagedestroy($img);
@unlink($src_path);

if (!$ok) json_err('Erro ao converter imagem.');

json_out(['file' => $outfile, 'filename' => $orig_name . '.' . $out_ext]);
