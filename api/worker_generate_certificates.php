<?php
// CLI worker to process pending certificate generation jobs.
// Usage: php worker_generate_certificates.php [--limit=N]

chdir(__DIR__);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/cert_utils.php';

$limit = 5;
foreach ($argv as $arg) {
    if (strpos($arg, '--limit=') === 0) {
        $limit = (int) substr($arg, 8);
    }
}

echo "Worker started, processing up to $limit jobs\n";

for ($i = 0; $i < $limit; $i++) {
    try {
        // pick one pending job and mark processing atomically
        $pdo->beginTransaction();
        $stmt = $pdo->query("SELECT id, registration_id FROM certificate_jobs WHERE status = 'pending' ORDER BY created_at ASC LIMIT 1 FOR UPDATE");
        $job = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$job) {
            $pdo->commit();
            echo "No pending jobs\n";
            break;
        }
        $jobId = (int)$job['id'];
        $registrationId = (int)$job['registration_id'];
        $upd = $pdo->prepare("UPDATE certificate_jobs SET status='processing', attempts = attempts + 1 WHERE id = :id AND status = 'pending'");
        $upd->execute([':id' => $jobId]);
        $pdo->commit();

        echo "Processing job #$jobId (registration $registrationId)\n";

        try {
            $res = generate_certificate_for_registration($pdo, $registrationId);
            $pdo->prepare("UPDATE certificate_jobs SET status='done', updated_at = CURRENT_TIMESTAMP WHERE id = :id")->execute([':id' => $jobId]);
            echo "Job #$jobId done (code={$res['code']})\n";
        } catch (Exception $e) {
            $err = $e->getMessage();
            $pdo->prepare("UPDATE certificate_jobs SET status='failed', last_error = :err, updated_at = CURRENT_TIMESTAMP WHERE id = :id")->execute([':err' => $err, ':id' => $jobId]);
            echo "Job #$jobId failed: $err\n";
        }

    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo "Worker exception: " . $e->getMessage() . "\n";
        sleep(1);
    }
}

echo "Worker finished\n";
