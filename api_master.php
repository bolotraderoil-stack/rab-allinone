<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_login_api();

$method = $_SERVER['REQUEST_METHOD'];
$type = $_GET['type'] ?? 'materials';

try {
    $pdo = db();

    if ($method === 'GET') {
        if ($type === 'labor') {
            $rows = $pdo->query('SELECT * FROM labor_rates ORDER BY role_name ASC')->fetchAll();
            json_response(['items' => $rows]);
        }
        $rows = $pdo->query('SELECT * FROM materials ORDER BY category ASC, name ASC')->fetchAll();
        json_response(['items' => $rows]);
    }

    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    $action = $body['action'] ?? 'save';
    $type = $body['type'] ?? $type;

    if ($type === 'labor') {
        if ($action === 'delete') {
            $stmt = $pdo->prepare('DELETE FROM labor_rates WHERE id = ?');
            $stmt->execute([(int)$body['id']]);
            json_response(['ok' => true]);
        }
        $id = !empty($body['id']) ? (int)$body['id'] : null;
        $role = trim($body['role_name'] ?? '');
        $rate = (float) ($body['daily_rate'] ?? 0);
        $unit = trim($body['unit_type'] ?? 'harian');
        $notes = trim($body['notes'] ?? '');
        if ($role === '') {
            json_response(['error' => 'Nama keahlian wajib diisi.'], 400);
        }
        if ($id) {
            $stmt = $pdo->prepare('UPDATE labor_rates SET role_name=?, daily_rate=?, unit_type=?, notes=? WHERE id=?');
            $stmt->execute([$role, $rate, $unit, $notes, $id]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO labor_rates (role_name, daily_rate, unit_type, notes) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE daily_rate=VALUES(daily_rate), notes=VALUES(notes)');
            $stmt->execute([$role, $rate, $unit, $notes]);
        }
        json_response(['ok' => true]);
    }

    // materials
    if ($action === 'delete') {
        $stmt = $pdo->prepare('DELETE FROM materials WHERE id = ?');
        $stmt->execute([(int)$body['id']]);
        json_response(['ok' => true]);
    }

    $id = !empty($body['id']) ? (int)$body['id'] : null;
    $name = trim($body['name'] ?? '');
    if ($name === '') {
        json_response(['error' => 'Nama material wajib diisi.'], 400);
    }
    $category = trim($body['category'] ?? 'lainnya');
    $spec = trim($body['spec'] ?? '');
    $usageUnit = trim($body['usage_unit'] ?? 'bh');
    $buyUnit = trim($body['buy_unit'] ?? 'bh');
    $conv = max(0.001, (float) ($body['conversion_factor'] ?? 1));
    $waste = max(0.0, (float) ($body['waste_percent'] ?? 5));
    $price = max(0.0, (float) ($body['unit_price'] ?? 0));
    $supplier = trim($body['supplier_note'] ?? '');

    if ($id) {
        $stmt = $pdo->prepare('UPDATE materials SET name=?, category=?, spec=?, usage_unit=?, buy_unit=?, conversion_factor=?, waste_percent=?, unit_price=?, supplier_note=? WHERE id=?');
        $stmt->execute([$name, $category, $spec, $usageUnit, $buyUnit, $conv, $waste, $price, $supplier, $id]);
    } else {
        $code = 'MAT-' . strtoupper(substr(md5($name . microtime()), 0, 6));
        $stmt = $pdo->prepare('INSERT INTO materials (code, name, category, spec, usage_unit, buy_unit, conversion_factor, waste_percent, unit_price, supplier_note) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$code, $name, $category, $spec, $usageUnit, $buyUnit, $conv, $waste, $price, $supplier]);
    }
    json_response(['ok' => true]);
} catch (Throwable $e) {
    json_response(['error' => $e->getMessage()], 500);
}
