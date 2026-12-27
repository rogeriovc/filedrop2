<?php
require __DIR__ . '/helpers.php';

header('Content-Type: application/json');

$allowed = ['jpg','jpeg','png','webp','bmp','gif'];

// Suporta JSON (Base64) ou FormData (Tradicional)
$input = json_decode(file_get_contents('php://input'), true);
$images_data = $input['images'] ?? $_FILES['images'] ?? null;

if (!$images_data) json_err('Nenhuma imagem enviada.');

// Processa imagens (Base64 ou arquivo)
$images = [];
if (is_array($images_data)) {
    foreach ($images_data as $img_data) {
        $info = save_upload($img_data, $allowed);
        $images[] = $info['path'];
    }
}

if (empty($images)) json_err('Nenhuma imagem válida enviada.');

// Gera PDF com FPDF
require __DIR__ . '/../vendor/setasign/fpdf/fpdf.php';

$pdf = new FPDF();
$pdf->SetAutoPageBreak(false);

foreach ($images as $img_path) {
    [$w_px, $h_px] = getimagesize($img_path);
    if (!$w_px || !$h_px) continue;

    // Converte pixels para mm usando A4 como referência
    // Calcula escala para caber na página mantendo proporção
    $margin = 0;
    $page_w = 210 - $margin * 2; // A4 largura em mm
    $page_h = 297 - $margin * 2; // A4 altura em mm

    $ratio_w = $page_w / $w_px;
    $ratio_h = $page_h / $h_px;
    $ratio   = min($ratio_w, $ratio_h);

    $w_mm = $w_px * $ratio;
    $h_mm = $h_px * $ratio;

    $pdf->AddPage('P', [210, 297]);

    $x = (210 - $w_mm) / 2;
    $y = (297 - $h_mm) / 2;

    $ext = strtolower(pathinfo($img_path, PATHINFO_EXTENSION));

    // FPDF aceita JPG e PNG nativamente; converte outros para JPG
    if (!in_array($ext, ['jpg','jpeg','png'])) {
        $converted = UPLOAD_DIR . pathinfo($img_path, PATHINFO_FILENAME) . '_conv.jpg';
        $src = match($ext) {
            'webp' => imagecreatefromwebp($img_path),
            'bmp'  => imagecreatefrombmp($img_path),
            'gif'  => imagecreatefromgif($img_path),
            default => null
        };
        if ($src) { imagejpeg($src, $converted, 90); imagedestroy($src); $img_path = $converted; $ext = 'jpg'; }
    }

    $type = ($ext === 'png') ? 'PNG' : 'JPEG';
    $pdf->Image($img_path, $x, $y, $w_mm, $h_mm, $type);
    @unlink($img_path); // Limpa arquivo convertido imediatamente
}

// Remove uploads temporários e conversões
foreach ($images as $p) @unlink($p);
foreach (glob(UPLOAD_DIR . '*_conv.jpg') as $p) @unlink($p);
foreach (glob(UPLOAD_DIR . 'test_*.jpg') as $p) @unlink($p);

$uid     = bin2hex(random_bytes(16));
$outfile = $uid . '.pdf';
$outpath = PROCESSED_DIR . $outfile;
$pdf->Output('F', $outpath);

json_out(['file' => $outfile, 'filename' => 'imagens.pdf']);