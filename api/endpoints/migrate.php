<?php
require_once __DIR__ . '/../config/database.php';

/**
 * Simple migration runner
 * - GET /api/migrate?token=XYZ => list applied & pending
 * - POST /api/migrate?token=XYZ => apply pending in filename order
 *
 * Security: Supply MIGRATION_TOKEN in .env and pass via ?token=...
 */
function handleMigrate() {
    $method = $_SERVER['REQUEST_METHOD'];
    $token = $_GET['token'] ?? '';
    $envToken = $_ENV['MIGRATION_TOKEN'] ?? '';

    if (!$envToken || !hash_equals($envToken, $token)) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized: invalid or missing token']);
        return;
    }

    $db = Database::getInstance();

    // Ensure migrations table exists
    $db->execute("CREATE TABLE IF NOT EXISTS migrations (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        filename VARCHAR(255) NOT NULL,
        checksum VARCHAR(64) NOT NULL,
        applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_file (filename, checksum)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $migDir = realpath(__DIR__ . '/../../database/migrations');
    if (!$migDir || !is_dir($migDir)) {
        echo json_encode(['applied' => [], 'pending' => [], 'message' => 'No migrations directory found']);
        return;
    }

    // Load applied
    $appliedRows = $db->query("SELECT filename, checksum, applied_at FROM migrations ORDER BY applied_at ASC")->fetchAll();
    $appliedMap = [];
    foreach ($appliedRows as $r) {
        $appliedMap[$r['filename'] . '|' . $r['checksum']] = $r;
    }

    // Scan files
    $files = array_values(array_filter(scandir($migDir), function($f) use ($migDir) {
        return is_file($migDir . DIRECTORY_SEPARATOR . $f) && preg_match('/\.sql$/i', $f);
    }));
    sort($files, SORT_NATURAL | SORT_FLAG_CASE);

    $pending = [];
    foreach ($files as $f) {
        $path = $migDir . DIRECTORY_SEPARATOR . $f;
        $sql = file_get_contents($path);
        $checksum = hash('sha256', $sql);
        $key = $f . '|' . $checksum;
        if (!isset($appliedMap[$key])) {
            $pending[] = ['filename' => $f, 'checksum' => $checksum];
        }
    }

    if ($method === 'GET') {
        echo json_encode(['applied' => $appliedRows, 'pending' => $pending]);
        return;
    }

    if ($method === 'POST') {
        $executed = [];
        foreach ($pending as $p) {
            $file = $p['filename'];
            $path = $migDir . DIRECTORY_SEPARATOR . $file;
            $sql = file_get_contents($path);
            // Naive split by semicolon; works for simple statements
            $statements = array_filter(array_map('trim', preg_split('/;\s*[\r\n]+/', $sql)));
            if (empty($statements)) {
                $statements = [trim($sql)];
            }

            try {
                foreach ($statements as $stmt) {
                    if ($stmt === '') continue;
                    $db->execute($stmt);
                }
                $db->execute("INSERT INTO migrations (filename, checksum) VALUES (?, ?)", [$file, $p['checksum']]);
                $executed[] = $file;
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode([
                    'error' => 'Migration failed',
                    'file' => $file,
                    'message' => $e->getMessage(),
                    'executed_before_failure' => $executed
                ]);
                return;
            }
        }
        echo json_encode(['message' => 'Migrations applied', 'executed' => $executed]);
        return;
    }

    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
}
