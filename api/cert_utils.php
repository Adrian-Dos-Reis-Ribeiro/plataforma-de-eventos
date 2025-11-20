<?php
// utilitários para geração de certificados
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../vendor/autoload.php';

if (false) {
    // stub para análise estática (intelephense)
    class TCPDF {}
}

/**
 * Gera um certificado PDF para a inscrição especificada e retorna array with keys: code, relative_path
 * Lance Exception em caso de falha.
 */
function generate_certificate_for_registration(PDO $pdo, int $registration_id): array
{
    // buscar inscrição
    $stmt = $pdo->prepare("SELECT r.id, u.name as user_name, u.email, e.title as event_title, e.start_at FROM registrations r JOIN users u ON u.id=r.user_id JOIN events e ON e.id=r.event_id WHERE r.id = :rid");
    $stmt->execute([':rid' => $registration_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) throw new RuntimeException('registration_not_found');

    // montar diretório
    $certsDir = __DIR__ . '/../certs';
    if (!is_dir($certsDir) && !mkdir($certsDir, 0755, true) && !is_dir($certsDir)) {
        throw new RuntimeException('cannot_create_certs_dir');
    }

    $code = bin2hex(random_bytes(10));
    $filename = "cert_{$registration_id}_" . time() . ".pdf";
    $filepath = $certsDir . '/' . $filename;
    $relativeUrl = '/certs/' . $filename;

    if (!class_exists('\\TCPDF')) {
        throw new RuntimeException('tcpdf_missing');
    }

    /** @var \TCPDF $pdf */
    $pdf = new \TCPDF('L', 'mm', 'A4', true, 'UTF-8', false);
    $pdf->SetCreator('UninCor');
    $pdf->SetAuthor('UninCor');
    $pdf->SetTitle('Certificado');
    $pdf->SetMargins(15, 15, 15);
    $pdf->AddPage();

    $html = "
      <h1 style='color:#0f172a;text-align:center'>Certificado de Participação</h1>
      <h2 style='text-align:center'>{$row['event_title']}</h2>
      <p style='text-align:center;font-size:16px'>Concedido a <strong>{$row['user_name']}</strong></p>
      <p style='text-align:center'>Data do evento: " . date('d/m/Y', strtotime($row['start_at'])) . "</p>
      <p style='text-align:center;font-size:12px'>Código de validação: <strong>{$code}</strong></p>
    ";

    $pdf->writeHTML($html, true, false, true, false, '');
    $pdfData = $pdf->Output('', 'S');

    // save atomically
    $tmp = $filepath . '.tmp';
    if (file_put_contents($tmp, $pdfData, LOCK_EX) === false) {
        throw new RuntimeException('write_failed');
    }
    if (!rename($tmp, $filepath)) {
        @unlink($tmp);
        throw new RuntimeException('atomic_move_failed');
    }
    @chmod($filepath, 0644);

    // insert certificate record
    $stmt = $pdo->prepare("INSERT INTO certificates (registration_id, code, pdf_path) VALUES (:rid,:code,:path)");
    $stmt->execute([':rid' => $registration_id, ':code' => $code, ':path' => $relativeUrl]);

    return ['code' => $code, 'relative' => $relativeUrl];
}
