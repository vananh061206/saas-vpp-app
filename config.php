<?php
$DB_HOST          = getenv('DB_HOST') ?: '127.0.0.1';
$DB_PORT          = getenv('DB_PORT') ?: '3306';
$DB_NAME          = getenv('DB_NAME') ?: 'vpp_khach1';
$DB_USER          = getenv('DB_USER') ?: 'root';
$DB_PASS          = getenv('DB_PASS') ?: '';
$DB_SSL_CA        = getenv('DB_SSL_CA') ?: '';

$TENANT_NAME      = getenv('TENANT_NAME') ?: 'Công ty Văn phòng phẩm Demo';
$APP_VERSION      = getenv('APP_VERSION') ?: 'v1.0';
$STORAGE_LIMIT_MB = (float)(getenv('STORAGE_LIMIT_MB') ?: 50);
$METRICS_TOKEN    = getenv('METRICS_TOKEN') ?: 'bi-mat-saas-2026';

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];
if ($DB_SSL_CA !== '' && file_exists($DB_SSL_CA)) {
    $options[PDO::MYSQL_ATTR_SSL_CA] = $DB_SSL_CA;
    $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
}

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};port={$DB_PORT};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        $options
    );
} catch (PDOException $e) {
    die('Lỗi kết nối CSDL: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}

function getFolderSizeBytes(string $dir): int {
    if (!is_dir($dir)) return 0;
    $total = 0;
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)) as $file) {
        if ($file->isFile()) $total += $file->getSize();
    }
    return $total;
}

function getDbSizeBytes(PDO $pdo): int {
    $stmt = $pdo->query("
        SELECT COALESCE(SUM(data_length + index_length), 0)
        FROM information_schema.tables
        WHERE table_schema = DATABASE()
    ");
    return (int)$stmt->fetchColumn();
}

function getSchemaVersion(PDO $pdo): int {
    try {
        return (int)$pdo->query("SELECT version FROM schema_meta WHERE id = 1")->fetchColumn();
    } catch (Throwable $e) {
        return 1;
    }
}

function hasColumn(PDO $pdo, string $table, string $column): bool {
    $stmt = $pdo->prepare("SHOW COLUMNS FROM `{$table}` LIKE ?");
    $stmt->execute([$column]);
    return (bool)$stmt->fetch();
}