<?php
require __DIR__ . '/helpers.php';

header("Content-Type: application/json");

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_err('Método não permitido.', 405);

    $input = json_decode(file_get_contents('php://input'), true);
    $pdf_data = $input['pdf'] ?? $_FILES['pdf'] ?? null;

    if (!$pdf_data) json_err('Nenhum PDF enviado.');

    $info      = save_upload($pdf_data, ['pdf']);
    $src_path  = $info['path'];
    $orig_size = filesize($src_path);

    $uid     = bin2hex(random_bytes(16));
    $outfile = $uid . '.pdf';
    $outpath = PROCESSED_DIR . $outfile;

    $gs_paths = [
        '"C:\\Program Files\\gs\\gs10.07.0\\bin\\gswin64c.exe"',
        '"C:\\Program Files (x86)\\gs\\gs10.07.0\\bin\\gswin32c.exe"',
        'gswin64c.exe',
        'gswin32c.exe',
        'gs'
    ];

    $gs_found = false;
    foreach ($gs_paths as $gs) {
        exec("$gs --version 2>&1", $test_out, $test_ret);
        if ($test_ret === 0) {
            $gs_found = true;
            $gs_cmd = "$gs -dBATCH -dNOPAUSE -dSAFER -dQUIET -sDEVICE=pdfwrite -dCompatibilityLevel=1.4 -dPDFSETTINGS=/ebook -dCompressFonts=true -dEmbedAllFonts=true -sOutputFile=" . escapeshellarg($outpath) . " " . escapeshellarg($src_path) . " 2>&1";
            break;
        }
    }

    if (!$gs_found) {
        @unlink($src_path);
        json_err('Ghostscript não encontrado.');
    }

    exec($gs_cmd, $out, $ret);
    @unlink($src_path);

    if ($ret !== 0 || !file_exists($outpath)) json_err('Erro ao comprimir PDF.');

    $new_size  = filesize($outpath);
    $reduction = round((1 - $new_size / $orig_size) * 100, 1);

    if ($reduction <= 0) {
        @unlink($outpath);
        json_err('Este PDF já está otimizado.');
    }

    json_out([
        'file'          => $outfile,
        'filename'      => 'comprimido.pdf',
        'original_size' => $orig_size,
        'new_size'      => $new_size,
        'reduction'     => $reduction
    ]);

} catch (Exception $e) {
    json_err('Erro: ' . $e->getMessage());
}
