<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Localhost vs Live Hosting (InfinityFree) Auto-Switch
$isLocal = in_array($_SERVER['HTTP_HOST'] ?? 'localhost', ['localhost', '127.0.0.1', 'localhost:8000', '127.0.0.1:8000']) || php_sapi_name() === 'cli';

if ($isLocal) {
    $db_host = '127.0.0.1';
    $db_name = 'digital_vault';
    $db_user = 'vault_user';
    $db_pass = 'Vault@2026';
} else {
    // Live hosting credentials (baad mein deploy karte waqt update karein)
    $db_host = 'sqlXXX.infinityfree.com';
    $db_name = 'if0_XXXXXXX_vault';
    $db_user = 'if0_XXXXXXX';
    $db_pass = 'YOUR_LIVE_PASSWORD';
}

try {
    $pdo = new PDO(
        "mysql:host={$db_host};dbname={$db_name};charset=utf8mb4",
        $db_user,
        $db_pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    die("Database Connection Error: " . htmlspecialchars($e->getMessage()));
}

function getSiteTitle(PDO $pdo): string {
    try {
        $stmt = $pdo->query("SELECT site_title FROM admins LIMIT 1");
        $row = $stmt->fetch();
        return $row['site_title'] ?? 'RS Digital Vault';
    } catch (Exception $e) {
        return 'RS Digital Vault';
    }
}

function isAdminLoggedIn(): bool {
    return isset($_SESSION['vault_admin_id']) && !empty($_SESSION['vault_admin_id']);
}

function requireAdmin(): void {
    if (!isAdminLoggedIn()) {
        header("Location: login.php");
        exit;
    }
}
?>
