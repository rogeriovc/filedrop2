<?php
require __DIR__ . '/helpers.php';
require __DIR__ . '/../vendor/setasign/fpdf/fpdf.php';
require __DIR__ . '/../vendor/autoload.php';

header("Content-Type: application/json");

use setasign\Fpdi\Fpdi;

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_err('Método não permitido.', 405);
    }

    // Suporta JSON (Base64) ou FormData (Tradicional)
    $input = json_decode(file_get_contents('php://input'), true);
    $pdfs = $input['pdfs'] ?? $_FILES['pdfs'] ?? null;

    if (!$pdfs) json_err('Nenhum PDF enviado.');

    $paths = [];
    
    // Se for Base64 (Array de strings)
    if (isset($input['pdfs']) && is_array($input['pdfs'])) {
        foreach ($input['pdfs'] as $base64) {
            $info = save_upload($base64, ['pdf']);
            $paths[] = $info['path'];
        }
    } 
    // Se for $_FILES (Tradicional)
    else if (isset($_FILES['pdfs'])) {
        for ($i = 0; $i < count($_FILES['pdfs']['name']); $i++) {
            if ($_FILES['pdfs']['error'][$i] !== UPLOAD_ERR_OK) continue;
            $file = [
                'name' => $_FILES['pdfs']['name'][$i],
                'tmp_name' => $_FILES['pdfs']['tmp_name'][$i]
            ];
            $info = save_upload($file, ['pdf']);
            $paths[] = $info['path'];
        }
    }

    if (count($paths) < 2) json_err('Pelo menos 2 PDFs válidos são necessários.');

    $pdf = new Fpdi();
    $pdf->SetAutoPageBreak(false);

    foreach ($paths as $path) {
        try {
            $pageCount = $pdf->setSourceFile($path);
            for ($p = 1; $p <= $pageCount; $p++) {
                $tpl  = $pdf->importPage($p);
                $size = $pdf->getTemplateSize($tpl);
                $pdf->AddPage($size['width'] > $size['height'] ? 'L' : 'P', [$size['width'], $size['height']]);
                $pdf->useTemplate($tpl);
            }
        } catch (Exception $e) {
            $msg = $e->getMessage();
            if (strpos($msg, 'compression technique') !== false) {
                json_err("Erro: Um dos PDFs usa compressão não suportada. Dica: Salve o PDF novamente no Chrome antes de enviar.");
            }
            throw $e;
        }     
    }

    foreach ($paths as $p) @unlink($p);

    $uid = bin2hex(random_bytes(16));
    $outfile = $uid . '.pdf';
    $outpath = PROCESSED_DIR . $outfile;
    $pdf->Output('F', $outpath);

    json_out(['file' => $outfile, 'filename' => 'merged.pdf']);

} catch (Exception $e) {
    if (isset($paths)) foreach ($paths as $p) @unlink($p);
    json_err('Erro ao processar PDF: ' . $e->getMessage());
}
