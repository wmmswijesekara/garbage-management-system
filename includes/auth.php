<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn(): bool {
    return isset($_SESSION['resident_id']);
}

function isAdmin(): bool {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . base_url('login.php'));
        exit;
    }
}

function requireAdmin(): void {
    if (!isLoggedIn() || !isAdmin()) {
        header('Location: ' . base_url('login.php'));
        exit;
    }
}

function currentUser(): array {
    return [
        'id'       => $_SESSION['resident_id'] ?? null,
        'name'     => $_SESSION['resident_name'] ?? '',
        'email'    => $_SESSION['resident_email'] ?? '',
        'is_admin' => $_SESSION['is_admin'] ?? false,
    ];
}

function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function getBaseUrl(): string {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $dir = dirname($scriptName);
    if ($dir === '/' || $dir === '.' || $dir === '\\') {
        return '/';
    }
    return rtrim($dir, '/') . '/';
}

function base_url(string $path = ''): string {
    $path = ltrim($path, '/');
    return getBaseUrl() . $path;
}
