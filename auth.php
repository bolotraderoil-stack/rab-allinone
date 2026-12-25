<?php
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') == '443');

    // Telegram Web (web.telegram.org) membuka Mini App di dalam cross-site iframe.
    // Chrome/Edge menolak cookie SameSite=Lax di dalam iframe, sehingga wajib SameSite=None + Secure saat HTTPS.
    $cookieOpts = [
        'lifetime' => 86400 * 7,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => $isHttps ? 'None' : 'Lax',
    ];
    if ($isHttps && PHP_VERSION_ID >= 70300) {
        session_set_cookie_params($cookieOpts);
    } else {
        session_set_cookie_params($cookieOpts);
    }
    session_start();
}

function is_logged_in(): bool {
    return !empty($_SESSION['rab_user_id']);
}

function current_user(): ?array {
    if (!is_logged_in()) {
        return null;
    }
    return [
        'id'       => $_SESSION['rab_user_id'],
        'username' => $_SESSION['rab_username'] ?? 'user',
        'name'     => $_SESSION['rab_name'] ?? 'Admin',
        'role'     => $_SESSION['rab_role'] ?? 'admin',
    ];
}

function require_login_page(): void {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function require_login_api(): void {
    if (!is_logged_in()) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Sesi habis atau belum login. Silakan login kembali.']);
        exit;
    }
}
