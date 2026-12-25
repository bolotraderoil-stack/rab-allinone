<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Method not allowed'], 405);
}

$botToken = defined('TELEGRAM_BOT_TOKEN') ? TELEGRAM_BOT_TOKEN : (getenv('TELEGRAM_BOT_TOKEN') ?: '');
if ($botToken === '') {
    json_response(['error' => 'TELEGRAM_BOT_TOKEN belum diisi di config.php.'], 500);
}

$body = json_decode(file_get_contents('php://input'), true) ?? [];
$initData = trim((string) ($body['initData'] ?? ''));

if ($initData === '') {
    json_response(['error' => 'Data initData Telegram kosong.'], 400);
}

parse_str($initData, $params);
$receivedHash = $params['hash'] ?? '';
if ($receivedHash === '') {
    json_response(['error' => 'Hash initData tidak ditemukan.'], 400);
}
unset($params['hash']);

// Susun data_check_string sesuai spesifikasi resmi Telegram WebApp
ksort($params);
$pairs = [];
foreach ($params as $k => $v) {
    $pairs[] = $k . '=' . $v;
}
$dataCheckString = implode("\n", $pairs);

$secretKey = hash_hmac('sha256', $botToken, 'WebAppData', true);
$calculatedHash = hash_hmac('sha256', $dataCheckString, $secretKey);

if (!hash_equals($calculatedHash, $receivedHash)) {
    json_response(['error' => 'Validasi signature Telegram gagal.'], 403);
}

// Cek umur auth_date (maks 24 jam)
$authDate = (int) ($params['auth_date'] ?? 0);
if ($authDate <= 0 || (time() - $authDate) > 86400) {
    json_response(['error' => 'Sesi Telegram kedaluwarsa. Tutup lalu buka ulang Mini App.'], 401);
}

$tgUser = json_decode($params['user'] ?? '', true);
$tgId = isset($tgUser['id']) ? (int) $tgUser['id'] : 0;
if ($tgId <= 0) {
    json_response(['error' => 'ID pengguna Telegram tidak terbaca.'], 400);
}

try {
    $stmt = db()->prepare('SELECT id, username, name, role FROM users WHERE telegram_id = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$tgId]);
    $user = $stmt->fetch();

    if (!$user) {
        json_response([
            'ok' => false,
            'telegram_id' => $tgId,
            'error' => "Telegram ID {$tgId} belum terdaftar / belum diizinkan. Minta admin menambahkan ID ini di tab Akun, atau login manual dengan username & password."
        ], 403);
    }

    session_regenerate_id(true);
    $_SESSION['rab_user_id']  = (int) $user['id'];
    $_SESSION['rab_username'] = $user['username'];
    $_SESSION['rab_name']     = $user['name'];
    $_SESSION['rab_role']     = $user['role'];

    json_response(['ok' => true, 'user' => $user]);
} catch (Throwable $e) {
    json_response(['error' => 'Error database: ' . $e->getMessage()], 500);
}
