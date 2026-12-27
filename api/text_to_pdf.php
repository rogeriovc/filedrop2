<?php
require __DIR__ . '/helpers.php';
require __DIR__ . '/../vendor/setasign/fpdf/fpdf.php';

header('Content-Type: application/json');

// Suporta JSON ou FormData (Tradicional)
$input = json_decode(file_get_contents('php://input'), true);
$text  = trim($input['text'] ?? $_POST['text'] ?? '');
$title = trim($input['title'] ?? $_POST['title'] ?? '') ?: 'Documento';

if (!$text) json_err('Texto vazio.');

// Classe estendida para header/footer
class PDF extends FPDF {
    public string $doc_title = '';

    function Header() {
        $this->SetFont('Arial', 'B', 14);
        $this->SetTextColor(30, 30, 60);
        $this->Cell(0, 12, iconv('UTF-8', 'windows-1252//TRANSLIT', $this->doc_title), 0, 1, 'L');
        $this->SetDrawColor(91, 138, 240);
        $this->SetLineWidth(0.5);
        $this->Line(15, 22, 195, 22);
        $this->Ln(6);
    }

    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(120, 120, 150);
        $this->Cell(0, 10, 'Página ' . $this->PageNo(), 0, 0, 'C');
    }
}

$pdf = new PDF();
$pdf->doc_title = $title;
$pdf->SetMargins(20, 30, 20);
$pdf->AddPage();
$pdf->SetFont('Arial', '', 11);
$pdf->SetTextColor(45, 45, 45);

$lines = explode("\n", $text);
foreach ($lines as $line) {
    $line = iconv('UTF-8', 'windows-1252//TRANSLIT', $line);
    if (trim($line) === '') {
        $pdf->Ln(4);
    } else {
        $pdf->MultiCell(0, 7, $line, 0, 'L');
    }
}

$uid     = bin2hex(random_bytes(16));
$outfile = $uid . '.pdf';
$outpath = PROCESSED_DIR . $outfile;
$pdf->Output('F', $outpath);

$safe_title = preg_replace('/[^a-zA-Z0-9_\- ]/', '', $title);
json_out(['file' => $outfile, 'filename' => $safe_title . '.pdf']);