<?php
require_once __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');

$token = $_GET['token'] ?? '';
if (!hash_equals($METRICS_TOKEN, $token)) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$actions = [];

$pdo->exec("
    CREATE TABLE IF NOT EXISTS schema_meta (
        id INT PRIMARY KEY,
        version INT NOT NULL DEFAULT 1,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )
");
$pdo->exec("INSERT IGNORE INTO schema_meta (id, version) VALUES (1, 1)");
$currentVersion = getSchemaVersion($pdo);

/* === KHI NÂNG CẤP LÊN V2.0, BỎ COMMENT KHỐI BÊN DƯỚI ===
if (!hasColumn($pdo, 'products', 'barcode')) {
    $pdo->exec("ALTER TABLE products ADD COLUMN barcode VARCHAR(50) NULL AFTER name");
    $actions[] = 'Đã thêm cột barcode vào bảng products';
}
if ($currentVersion < 2) {
    $pdo->exec("UPDATE schema_meta SET version = 2 WHERE id = 1");
    $currentVersion = 2;
    $actions[] = 'Cập nhật schema_version lên 2';
}
*/

echo json_encode([
    'status'         => 'ok',
    'db_name'        => $DB_NAME,
    'schema_version' => $currentVersion,
    'actions'        => $actions ?: ['DB đã ở phiên bản mới nhất'],
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);