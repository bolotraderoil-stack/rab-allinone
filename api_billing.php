<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_login_api();

$me = current_user();
$userId = (int) $me['id'];
$isAdmin = (($me['role'] ?? '') === 'admin');
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

$PACKAGES = [
    'starter' => ['name' => 'Paket Starter (10 Kredit AI)', 'credits' => 10, 'price' => 25000],
    'pro'     => ['name' => 'Paket Pro (30 Kredit AI)',     'credits' => 30, 'price' => 55000],
    'bisnis'  => ['name' => 'Paket Bisnis (80 Kredit AI)',  'credits' => 80, 'price' => 120000],
];

try {
    $pdo = db();

    if ($method === 'GET' && $action === 'me') {
        $stmt = $pdo->prepare('SELECT id, username, name, role, ai_credits, company_name, company_phone, company_address FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if ($isAdmin) {
            $orders = $pdo->query("
                SELECT o.*, u.username, u.name AS user_name
                FROM topup_orders o
                JOIN users u ON u.id = o.user_id
                ORDER BY o.id DESC LIMIT 50
            ")->fetchAll();
        } else {
            $os = $pdo->prepare('SELECT * FROM topup_orders WHERE user_id = ? ORDER BY id DESC LIMIT 20');
            $os->execute([$userId]);
            $orders = $os->fetchAll();
        }

        $ls = $pdo->prepare('SELECT delta, balance_after, reason, created_at FROM credit_logs WHERE user_id = ? ORDER BY id DESC LIMIT 15');
        $ls->execute([$userId]);
        $logs = $ls->fetchAll();

        $qrisExists = file_exists(__DIR__ . '/uploads/qris.png') || file_exists(__DIR__ . '/uploads/qris.jpg');
        $qrisUrl = file_exists(__DIR__ . '/uploads/qris.png') ? 'uploads/qris.png' : (file_exists(__DIR__ . '/uploads/qris.jpg') ? 'uploads/qris.jpg' : '');

        json_response([
            'user' => $user,
            'packages' => $PACKAGES,
            'orders' => $orders,
            'logs' => $logs,
            'qris_url' => $qrisUrl,
            'qris_ready' => $qrisExists,
        ]);
    }

    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    $action = $body['action'] ?? $action;

    if ($method === 'POST' && $action === 'save_profile') {
        $companyName = trim($body['company_name'] ?? '');
        $companyPhone = trim($body['company_phone'] ?? '');
        $companyAddr = trim($body['company_address'] ?? '');
        $stmt = $pdo->prepare('UPDATE users SET company_name = ?, company_phone = ?, company_address = ? WHERE id = ?');
        $stmt->execute([$companyName, $companyPhone, $companyAddr, $userId]);
        json_response(['ok' => true, 'message' => 'Profil kop PDF berhasil disimpan.']);
    }

    if ($method === 'POST' && $action === 'create_topup') {
        $pkgKey = trim($body['package'] ?? 'starter');
        if (!isset($PACKAGES[$pkgKey])) {
            json_response(['error' => 'Paket tidak valid.'], 400);
        }
        $pkg = $PACKAGES[$pkgKey];
        $uniqueCode = random_int(101, 499);
        $totalAmount = $pkg['price'] + $uniqueCode;
        $orderCode = 'TOP-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $note = trim($body['note'] ?? '');

        $stmt = $pdo->prepare('INSERT INTO topup_orders (order_code, user_id, package_name, credits, base_amount, unique_code, total_amount, status, note) VALUES (?, ?, ?, ?, ?, ?, ?, "pending", ?)');
        $stmt->execute([$orderCode, $userId, $pkg['name'], $pkg['credits'], $pkg['price'], $uniqueCode, $totalAmount, $note]);

        json_response([
            'ok' => true,
            'order' => [
                'order_code' => $orderCode,
                'package_name' => $pkg['name'],
                'credits' => $pkg['credits'],
                'total_amount' => $totalAmount,
                'unique_code' => $uniqueCode,
            ],
        ]);
    }

    // Admin only actions
    if (!$isAdmin) {
        json_response(['error' => 'Akses ditolak: khusus admin.'], 403);
    }

    if ($method === 'POST' && $action === 'approve_topup') {
        $orderId = (int) ($body['order_id'] ?? 0);
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT * FROM topup_orders WHERE id = ? FOR UPDATE');
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();
        if (!$order || $order['status'] !== 'pending') {
            $pdo->rollBack();
            json_response(['error' => 'Order tidak ditemukan atau sudah diproses.'], 400);
        }

        $pdo->prepare('UPDATE topup_orders SET status = "paid", approved_at = NOW(), approved_by = ? WHERE id = ?')
            ->execute([$userId, $orderId]);
        $pdo->prepare('UPDATE users SET ai_credits = ai_credits + ? WHERE id = ?')
            ->execute([(int)$order['credits'], (int)$order['user_id']]);
        $bal = (int) $pdo->query('SELECT ai_credits FROM users WHERE id = ' . (int)$order['user_id'])->fetchColumn();
        $pdo->prepare('INSERT INTO credit_logs (user_id, delta, balance_after, reason) VALUES (?, ?, ?, ?)')
            ->execute([(int)$order['user_id'], (int)$order['credits'], $bal, 'Top Up ' . $order['order_code']]);
        $pdo->commit();
        json_response(['ok' => true]);
    }

    if ($method === 'POST' && $action === 'reject_topup') {
        $orderId = (int) ($body['order_id'] ?? 0);
        $pdo->prepare('UPDATE topup_orders SET status = "rejected" WHERE id = ? AND status = "pending"')
            ->execute([$orderId]);
        json_response(['ok' => true]);
    }

    if ($method === 'POST' && $action === 'adjust_credits') {
        $targetId = (int) ($body['user_id'] ?? 0);
        $delta = (int) ($body['delta'] ?? 0);
        $reason = trim($body['reason'] ?? 'Penyesuaian admin');
        if ($targetId <= 0 || $delta === 0) {
            json_response(['error' => 'User dan jumlah kredit tidak valid.'], 400);
        }
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE users SET ai_credits = GREATEST(0, ai_credits + ?) WHERE id = ?')
            ->execute([$delta, $targetId]);
        $bal = (int) $pdo->query('SELECT ai_credits FROM users WHERE id = ' . $targetId)->fetchColumn();
        $pdo->prepare('INSERT INTO credit_logs (user_id, delta, balance_after, reason) VALUES (?, ?, ?, ?)')
            ->execute([$targetId, $delta, $bal, $reason]);
        $pdo->commit();
        json_response(['ok' => true, 'balance_after' => $bal]);
    }

    json_response(['error' => 'Aksi tidak dikenal.'], 400);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    json_response(['error' => $e->getMessage()], 500);
}
