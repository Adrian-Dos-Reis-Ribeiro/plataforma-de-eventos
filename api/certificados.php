<?php
// certificates.php
require_once __DIR__.'/config.php';
require_once __DIR__.'/../vendor/autoload.php'; // tcpdf

use \TCPDF;

// Analyzer stub: declare TCPDF in a non-executing branch so static analyzers (Intelephense) see the symbol.
if (false) {
  /**
   * Dummy stub for static analysis only. The real class is provided by composer autoload (tecnickcom/tcpdf).
   */
  class TCPDF {
    public function __construct($orientation = 'P', $unit = 'mm', $format = 'A4', $unicode = true, $encoding = 'UTF-8', $diskcache = false) {}
    public function SetCreator($creator) {}
    public function SetAuthor($author) {}
    public function SetTitle($title) {}
    public function SetMargins($left, $top, $right = 0) {}
    public function AddPage() {}
    public function writeHTML($html, $ln = true, $fill = false, $reseth = true, $cell = false, $align = '') {}
    public function Output($name = '', $dest = 'S') { return '';} 
  }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_GET['action'] ?? '') === 'generate') {
    require_role(['admin','teacher']);
    $registration_id = intval($_POST['registration_id'] ?? 0);
    if (!$registration_id) json(['error'=>'missing'],400);

    // buscar inscrição com usuário e evento
    $stmt = $pdo->prepare("SELECT r.id, u.name as user_name, u.email, e.title as event_title, e.start_at FROM registrations r JOIN users u ON u.id=r.user_id JOIN events e ON e.id=r.event_id WHERE r.id = :rid");
      $stmt->execute([':rid' => $registration_id]);
    $row = $stmt->fetch();
    if (!$row) json(['error'=>'not_found'],404);

    // se async for requisitado, enfileirar e retornar imediatamente
    $async = (int)($_POST['async'] ?? $_GET['async'] ?? 0);
    if ($async) {
      try {
        $stmt = $pdo->prepare("INSERT INTO certificate_jobs (registration_id, status) VALUES (:rid,'pending')");
        $stmt->execute([':rid' => $registration_id]);
        json(['ok' => true, 'queued' => true, 'job_for' => $registration_id]);
      } catch (Exception $e) {
        json(['error' => 'already_queued_or_generated', 'message' => $e->getMessage()], 400);
      }
    }

    // Geração protegida por transação para evitar race conditions
    try {
      $pdo->beginTransaction();
      // lock the registration row (and certificate check) to avoid concurrent generation
      $stmt = $pdo->prepare("SELECT id FROM certificates WHERE registration_id = :rid FOR UPDATE");
      $stmt->execute([':rid'=>$registration_id]);
      if ($stmt->fetch()) {
        $pdo->rollBack();
        json(['error'=>'already_generated'],400);
      }

      $code = bin2hex(random_bytes(10));
      $certsDir = __DIR__ . '/../certs';
      if (!is_dir($certsDir)) mkdir($certsDir,0755,true);
      $filename = "cert_{$registration_id}_".time().".pdf";
      $filepath = $certsDir . '/' . $filename;
      // relative URL path (serve a download endpoint)
      $relativeUrl = '/certs/' . $filename;

      // Gerar PDF em memória e salvar (mais eficiente que escrita direta via stream)
      // Verificar se a biblioteca TCPDF está disponível (evita erro em runtime e suprime aviso do linter)
      if (!class_exists('\\TCPDF')) {
        $pdo->rollBack();
        http_response_code(500);
        json(['error' => 'tcpdf_missing', 'message' => 'Biblioteca TCPDF não encontrada. Rode `composer install` ou instale tecnickcom/tcpdf.'], 500);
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
        <p style='text-align:center'>Data do evento: ".date('d/m/Y', strtotime($row['start_at']))."</p>
        <p style='text-align:center;font-size:12px'>Código de validação: <strong>{$code}</strong></p>
      ";
      $pdf->writeHTML($html, true, false, true, false, '');
      // output to string
      $pdfData = $pdf->Output('', 'S');

      // write atomically: temp file + rename
      $tmp = $filepath . '.tmp';
      if (file_put_contents($tmp, $pdfData, LOCK_EX) === false) {
        // writing failed
        $pdo->rollBack();
        json(['error'=>'write_failed'],500);
      }
      // ensure permissions and atomic move
      rename($tmp, $filepath);
      @chmod($filepath, 0644);

      // salvar no DB (armazenar caminho relativo para servir do public)
      $stmt = $pdo->prepare("INSERT INTO certificates (registration_id, code, pdf_path) VALUES (:rid,:code,:path)");
      $stmt->execute([':rid'=>$registration_id,':code'=>$code, ':path'=>$relativeUrl]);

      $pdo->commit();
      json(['ok'=>true, 'code'=>$code, 'url'=>$relativeUrl]);
    } catch (Exception $e) {
      if ($pdo->inTransaction()) $pdo->rollBack();
      http_response_code(500);
      json(['error'=>'server_error','message'=>$e->getMessage()],500);
    }

  }

// GET validate by code
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['validate'])) {
    $code = $_GET['validate'];
    $stmt = $pdo->prepare("SELECT c.id, c.pdf_path, c.issued_at, u.name as user_name, e.title as event_title FROM certificates c JOIN registrations r ON r.id=c.registration_id JOIN users u ON u.id=r.user_id JOIN events e ON e.id=r.event_id WHERE c.code = :code");
    $stmt->execute([':code'=>$code]);
    $row = $stmt->fetch();
    if (!$row) json(['valid'=>false],404);
    json(['valid'=>true, 'certificate'=>$row]);
}
// GET download by code -> streams the PDF safely
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['download'])) {
  $code = $_GET['download'];
  $stmt = $pdo->prepare("SELECT pdf_path FROM certificates WHERE code = :code");
  $stmt->execute([':code'=>$code]);
  $row = $stmt->fetch();
  if (!$row) {
    http_response_code(404);
    echo "Not found";
    exit;
  }
  $relative = $row['pdf_path']; // e.g. /certs/filename.pdf
  $root = realpath(__DIR__ . '/..');
  $full = realpath($root . $relative);
  // ensure file is inside project and exists
  if (!$full || strpos($full, $root) !== 0 || !is_file($full)) {
    http_response_code(404);
    echo "Not found";
    exit;
  }
  header('Content-Type: application/pdf');
  header('Content-Disposition: inline; filename="certificate.pdf"');
  header('Content-Length: ' . filesize($full));
  readfile($full);
  exit;
}
