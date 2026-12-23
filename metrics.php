<?php
require_once __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');

$token = $_GET['token'] ?? '';
if (!hash_equals($METRICS_TOKEN, $token)) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$dbBytes    = getDbSizeBytes($pdo);
$filesBytes = getFolderSizeBytes(__DIR__ . '/uploads');
$totalBytes = $dbBytes + $filesBytes;
$productCnt = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();

echo json_encode([
    'tenant_name'      => $TENANT_NAME,
    'app_version'      => $APP_VERSION,
    'schema_version'   => getSchemaVersion($pdo),
    'db_name'          => $DB_NAME,
    'db_size_mb'       => round($dbBytes / 1048576, 4),
    'files_size_mb'    => round($filesBytes / 1048576, 4),
    'total_used_mb'    => round($totalBytes / 1048576, 4),
    'storage_limit_mb' => $STORAGE_LIMIT_MB,
    'product_count'    => $productCnt,
    'has_barcode'      => hasColumn($pdo, 'products', 'barcode'),
    'checked_at'       => date('Y-m-d H:i:s'),
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);