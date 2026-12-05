<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https')
        || (strpos((string)($_SERVER['HTTP_CF_VISITOR'] ?? ''), '"scheme":"https"') !== false);
    session_set_cookie_params([
        'httponly' => true,
        'secure' => $secure,
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

$configPath = dirname(__DIR__) . '/config.php';
if (!is_file($configPath)) {
    http_response_code(503);
    exit('Website setup is incomplete. Please add the database configuration file.');
}
$config = require $configPath;

function db(): PDO {
    static $pdo = null;
    global $config;
    if ($pdo instanceof PDO) return $pdo;
    $dsn = 'mysql:host=' . $config['db_host'] . ';dbname=' . $config['db_name'] . ';charset=utf8mb4';
    $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}

function h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_check(): void {
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
        http_response_code(419);
        exit('Session expired. Please go back and try again.');
    }
}

function is_developer_account(): bool {
    // Show developer-only controls only in a clean Developer session.
    return !empty($_SESSION['developer_id'])
        && empty($_SESSION['admin_id'])
        && empty($_SESSION['vendor_admin_id'])
        && empty($_SESSION['team_id']);
}

function is_operations_account(): bool {
    // Site Operations is reserved for Admin and Vendor/Admin accounts, not Developers or team roles.
    return ( !empty($_SESSION['admin_id']) || !empty($_SESSION['vendor_admin_id']) )
        && empty($_SESSION['developer_id'])
        && empty($_SESSION['team_id']);
}

function operations_required(): void {
    if (!is_operations_account()) {
        http_response_code(403);
        exit('You do not have permission to access Site Operations.');
    }
}

function admin_required(): void {
    // Developers have the same website-management permissions as administrators.
    if (empty($_SESSION['admin_id']) && empty($_SESSION['vendor_admin_id']) && empty($_SESSION['developer_id'])) {
        header('Location: login.php');
        exit;
    }
}

function team_required(?string $role = null): void {
    $allowed = ['site_supervisor', 'engineer', 'labour'];
    $current = (string)($_SESSION['team_role'] ?? '');
    if (empty($_SESSION['team_id']) || !in_array($current, $allowed, true) || ($role !== null && $current !== $role)) {
        header('Location: ../admin/login.php');
        exit;
    }
}

function team_dashboard_path(string $role): string {
    $paths = [
        'site_supervisor' => 'site-supervisor.php',
        'engineer' => 'engineer.php',
        'labour' => 'labour.php',
    ];
    return $paths[$role] ?? 'login.php';
}

function developer_required(): void {
    if (empty($_SESSION['developer_id'])) { header('Location: login.php'); exit; }
}
