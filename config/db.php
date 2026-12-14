<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$hostName = $_SERVER['HTTP_HOST'] ?? 'localhost';
$isLocal = in_array($hostName, ['localhost', '127.0.0.1', 'localhost:8000', '127.0.0.1:8000'], true) || PHP_SAPI === 'cli';

if ($isLocal) {
    // Local Zorin OS MySQL Configuration
    $db_host = '127.0.0.1';
    $db_name = 'digital_vault';
    $db_user = 'root';
    $db_pass = '';
} else {
    // InfinityFree Live Hosting Configuration (Apna DB Name aur vPanel Password yahan bharein)
    $db_host = 'sql106.infinityfree.com';
    $db_name = 'if0_43681371_vault';
    $db_user = 'if0_43681371';
    $db_pass = 'YOUR_INFINITYFREE_VPANEL_PASSWORD';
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
    die("Database connection failed. Please check config/db.php credentials.");
}

function getSiteTitle(PDO $pdo): string {
    try {
        $stmt = $pdo->query("SELECT site_title FROM admins LIMIT 1");
        $row = $stmt->fetch();
        return $row && !empty($row['site_title']) ? $row['site_title'] : 'RS Digital Vault';
    } catch (Exception $e) {
        return 'RS Digital Vault';
    }
}

function isAdminLoggedIn(): bool {
    return !empty($_SESSION['vault_admin_id']);
}

function requireAdmin(): void {
    if (!isAdminLoggedIn()) {
        header("Location: login.php");
        exit;
    }
}
