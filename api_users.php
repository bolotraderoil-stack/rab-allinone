<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_login_api();

$me = current_user();
$isAdmin = (($me['role'] ?? '') === 'admin');
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    $pdo = db();

    if ($method === 'GET' && $action === 'list') {
        if (!$isAdmin) {
            json_response(['error' => 'Hanya admin yang bisa melihat daftar user.'], 403);
        }
        $rows = $pdo->query('SELECT id, username, name, role, is_active, telegram_id, ai_credits, created_at FROM users ORDER BY id ASC')->fetchAll();
        json_response(['users' => $rows]);
    }

    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    $action = $body['action'] ?? $action;

    // 1. Semua user login boleh ganti password sendiri
    if ($method === 'POST' && $action === 'change_own_password') {
        $oldPass = (string) ($body['old_password'] ?? '');
        $newPass = (string) ($body['new_password'] ?? '');
        if ($oldPass === '' || strlen($newPass) < 6) {
            json_response(['error' => 'Password baru minimal 6 karakter dan password lama wajib diisi.'], 400);
        }
        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([(int)$me['id']]);
        $row = $stmt->fetch();
        if (!$row || !password_verify($oldPass, $row['password_hash'])) {
            json_response(['error' => 'Password lama tidak cocok.'], 400);
        }
        $hash = password_hash($newPass, PASSWORD_DEFAULT);
        $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $upd->execute([$hash, (int)$me['id']]);
        json_response(['ok' => true, 'message' => 'Password berhasil diperbarui.']);
    }

    // Semua aksi di bawah khusus Admin
    if (!$isAdmin) {
        json_response(['error' => 'Akses ditolak: khusus admin.'], 403);
    }

    if ($method === 'POST' && $action === 'create') {
        $username = strtolower(trim($body['username'] ?? ''));
        $name = trim($body['name'] ?? '');
        $role = (($body['role'] ?? 'user') === 'admin') ? 'admin' : 'user';
        $password = (string) ($body['password'] ?? '');

        if (!preg_match('/^[a-z0-9_.\-]{3,40}$/', $username)) {
            json_response(['error' => 'Username harus 3–40 karakter (huruf kecil, angka, titik, strip, underscore).'], 400);
        }
        if ($name === '' || strlen($password) < 6) {
            json_response(['error' => 'Nama wajib diisi dan password minimal 6 karakter.'], 400);
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $tgId = !empty($body['telegram_id']) ? (int)$body['telegram_id'] : null;
        $stmt = $pdo->prepare('INSERT INTO users (username, name, role, password_hash, is_active, telegram_id) VALUES (?, ?, ?, ?, 1, ?)');
        $stmt->execute([$username, $name, $role, $hash, $tgId]);
        json_response(['ok' => true]);
    }

    if ($method === 'POST' && $action === 'toggle_active') {
        $id = (int) ($body['id'] ?? 0);
        $active = !empty($body['is_active']) ? 1 : 0;
        if ($id === (int)$me['id'] && $active === 0) {
            json_response(['error' => 'Tidak bisa menonaktifkan akun sendiri.'], 400);
        }
        $stmt = $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?');
        $stmt->execute([$active, $id]);
        json_response(['ok' => true]);
    }

    if ($method === 'POST' && $action === 'reset_password') {
        $id = (int) ($body['id'] ?? 0);
        $newPass = (string) ($body['new_password'] ?? '');
        if ($id <= 0 || strlen($newPass) < 6) {
            json_response(['error' => 'Password baru minimal 6 karakter.'], 400);
        }
        $hash = password_hash($newPass, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $stmt->execute([$hash, $id]);
        json_response(['ok' => true]);
    }

    if ($method === 'POST' && $action === 'delete') {
        $id = (int) ($body['id'] ?? 0);
        if ($id === (int)$me['id']) {
            json_response(['error' => 'Tidak bisa menghapus akun sendiri yang sedang login.'], 400);
        }
        $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
        $stmt->execute([$id]);
        json_response(['ok' => true]);
    }


    if ($method === 'POST' && $action === 'set_telegram_id') {
        $id = (int) ($body['id'] ?? 0);
        $rawTg = trim((string)($body['telegram_id'] ?? ''));
        $tgId = $rawTg === '' ? null : (int)$rawTg;
        $stmt = $pdo->prepare('UPDATE users SET telegram_id = ? WHERE id = ?');
        $stmt->execute([$tgId, $id]);
        json_response(['ok' => true]);
    }

    json_response(['error' => 'Aksi tidak dikenal.'], 400);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        json_response(['error' => 'Username sudah dipakai user lain.'], 409);
    }
    json_response(['error' => $e->getMessage()], 500);
} catch (Throwable $e) {
    json_response(['error' => $e->getMessage()], 500);
}
