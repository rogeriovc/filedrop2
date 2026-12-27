<?php
require __DIR__ . '/helpers.php';

header('Content-Type: application/json');

$allowed = ['jpg','jpeg','png','webp','bmp','gif'];

// Suporta JSON (Base64) ou FormData (Tradicional)
$input = json_decode(file_get_contents('php://input'), true);
$image_data = $input['image'] ?? $_FILES['image'] ?? null;
$level = $input['level'] ?? $_POST['level'] ?? 'medium';

if (!$image_data) json_err('Nenhuma imagem enviada.');

$quality_map = ['light' => 80, 'medium' => 55, 'strong' => 30];
$quality = $quality_map[$level] ?? 55;

$info     = save_upload($image_data, $allowed);
$src_path = $info['path'];
$src_ext  = $info['ext'];
$orig_size = filesize($src_path);

// Cria resource GD
$img = match($src_ext) {
    'jpg', 'jpeg' => imagecreatefromjpeg($src_path),
    'png'         => imagecreatefrompng($src_path),
    'webp'        => imagecreatefromwebp($src_path),
    'bmp'         => imagecreatefrombmp($src_path),
    'gif'         => imagecreatefromgif($src_path),
    default       => null
};

if (!$img) { @unlink($src_path); json_err('Não foi possível processar a imagem.'); }

// Fundo branco para transparência
$w = imagesx($img); $h = imagesy($img);
$bg = imagecreatetruecolor($w, $h);
imagefill($bg, 0, 0, imagecolorallocate($bg, 255, 255, 255));
imagecopy($bg, $img, 0, 0, 0, 0, $w, $h);
imagedestroy($img);

$uid     = bin2hex(random_bytes(16));
$outfile = $uid . '.jpg';
$outpath = PROCESSED_DIR . $outfile;

imagejpeg($bg, $outpath, $quality);
imagedestroy($bg);
@unlink($src_path);

$new_size  = filesize($outpath);
$reduction = round((1 - $new_size / $orig_size) * 100, 1);

$orig_name = 'comprimida';
json_out([
    'file'          => $outfile,
    'filename'      => $orig_name . '_comprimida.jpg',
    'original_size' => $orig_size,
    'new_size'      => $new_size,
    'reduction'     => $reduction
]);
