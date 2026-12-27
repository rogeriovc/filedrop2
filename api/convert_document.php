<?php
require __DIR__ . '/helpers.php';

$input = json_decode(file_get_contents('php://input'), true);
$encoded = $input['file'] ?? '';
$direction = $input['direction'] ?? '';
$originalName = basename($input['name'] ?? 'documento');

if (!$encoded || !preg_match('/^data:[^;]+;base64,(.*)$/s', $encoded, $matches)) {
    json_err('Arquivo inválido ou ausente.');
}
if (!in_array($direction, ['doc-to-pdf', 'pdf-to-doc'], true)) {
    json_err('Sentido de conversão inválido.');
}

$ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
$allowed = $direction === 'doc-to-pdf' ? ['doc', 'docx'] : ['pdf'];
if (!in_array($ext, $allowed, true)) {
    json_err($direction === 'doc-to-pdf' ? 'Envie um arquivo DOC ou DOCX.' : 'Envie um arquivo PDF.');
}

$binary = base64_decode($matches[1], true);
if ($binary === false || strlen($binary) === 0) {
    json_err('Não foi possível ler o arquivo enviado.');
}
if (strlen($binary) > 50 * 1024 * 1024) {
    json_err('O arquivo excede o limite local de 50 MB.');
}

$uid = bin2hex(random_bytes(16));
$inputPath = UPLOAD_DIR . $uid . '.' . $ext;
file_put_contents($inputPath, $binary);

$base = pathinfo($originalName, PATHINFO_FILENAME);
$base = preg_replace('/[^a-zA-Z0-9_-]+/', '-', $base) ?: 'documento';
$base = trim($base, '-_');
$outputExt = $direction === 'doc-to-pdf' ? 'pdf' : 'docx';
$outputFile = $uid . '.' . $outputExt;
$outputPath = PROCESSED_DIR . $outputFile;
$converted = false;
$errors = [];

function run_word_conversion($inputPath, $outputPath, $direction) {
    if (!class_exists('COM')) return false;
    try {
        $word = new COM('Word.Application');
        $word->Visible = false;
        $word->DisplayAlerts = 0;
        $doc = $word->Documents->Open($inputPath, false, true, false);
        if ($direction === 'doc-to-pdf') {
            // 17 = wdExportFormatPDF
            $doc->ExportAsFixedFormat($outputPath, 17, false, 0, 0, 1, 1, 0, true, false, 0, true, true, false);
        } else {
            // 12 = wdFormatXMLDocument (.docx)
            $doc->SaveAs2($outputPath, 12);
        }
        $doc->Close(false);
        $word->Quit();
        return file_exists($outputPath) && filesize($outputPath) > 0;
    } catch (Throwable $e) {
        try { if (isset($doc)) $doc->Close(false); } catch (Throwable $ignored) {}
        try { if (isset($word)) $word->Quit(); } catch (Throwable $ignored) {}
        return false;
    }
}

function find_office_executable() {
    $candidates = [
        'C:\\Program Files\\LibreOffice\\program\\soffice.exe',
        'C:\\Program Files (x86)\\LibreOffice\\program\\soffice.exe',
        '/usr/bin/libreoffice',
        '/usr/bin/soffice'
    ];
    foreach ($candidates as $candidate) {
        if (is_file($candidate)) return $candidate;
    }
    $found = trim((string) @shell_exec(PHP_OS_FAMILY === 'Windows' ? 'where soffice 2>NUL' : 'command -v soffice 2>/dev/null'));
    return $found !== '' ? strtok($found, "\r\n") : null;
}

function run_libreoffice_conversion($inputPath, $outputDir, $outputPath, $direction) {
    $office = find_office_executable();
    if (!$office) return false;
    $filter = $direction === 'doc-to-pdf' ? 'pdf' : 'docx';
    $profile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'filedrop-lo-' . bin2hex(random_bytes(6));
    @mkdir($profile, 0700, true);
    $command = escapeshellarg($office) . ' --headless --nologo --nodefault --nofirststartwizard'
        . ' -env:UserInstallation=' . escapeshellarg('file:///' . str_replace('\\', '/', $profile))
        . ' --convert-to ' . escapeshellarg($filter)
        . ' --outdir ' . escapeshellarg($outputDir)
        . ' ' . escapeshellarg($inputPath) . ' 2>&1';
    @shell_exec($command);
    $generated = $outputDir . pathinfo($inputPath, PATHINFO_FILENAME) . '.' . $filter;
    $ok = is_file($generated) && filesize($generated) > 0;
    if ($ok && $generated !== $outputPath) @rename($generated, $outputPath);
    @rmdir($profile);
    return $ok && is_file($outputPath);
}

$converted = run_word_conversion($inputPath, $outputPath, $direction);
if (!$converted) {
    $converted = run_libreoffice_conversion($inputPath, PROCESSED_DIR, $outputPath, $direction);
}
@unlink($inputPath);

if (!$converted) {
    $message = 'Nenhum conversor local compatível foi encontrado. Instale o Microsoft Word ou o LibreOffice no computador e tente novamente.';
    json_err($message, 503);
}

json_out([
    'file' => $outputFile,
    'filename' => $base . '.' . $outputExt
]);
