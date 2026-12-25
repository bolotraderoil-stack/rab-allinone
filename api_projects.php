<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_login_api();
$me = current_user();
$meId = (int)($me['id'] ?? 0);
$isAdmin = (($me['role'] ?? '') === 'admin');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? ($_POST['action'] ?? 'list');

try {
    $pdo = db();

    if ($method === 'GET' && $action === 'list') {
        $lStmt = $pdo->prepare("
            SELECT p.*,
              (SELECT COALESCE(SUM(pi.subtotal_estimate),0) FROM project_items pi WHERE pi.project_id = p.id) AS material_total,
              (SELECT COALESCE(SUM(pl.subtotal_estimate),0) FROM project_labor pl WHERE pl.project_id = p.id) AS labor_total,
              (SELECT COALESCE(SUM(COALESCE(pi.actual_cost,0)),0) FROM project_items pi WHERE pi.project_id = p.id) AS material_actual,
              (SELECT COALESCE(SUM(COALESCE(pl.actual_cost,0)),0) FROM project_labor pl WHERE pl.project_id = p.id) AS labor_actual,
              (SELECT COUNT(*) FROM project_items pi WHERE pi.project_id = p.id AND pi.in_shopping_list = 1) AS shop_items_total,
              (SELECT COUNT(*) FROM project_items pi WHERE pi.project_id = p.id AND pi.in_shopping_list = 1 AND pi.is_purchased = 1) AS shop_items_done
            FROM projects p
            WHERE (? = 1 OR p.user_id = ?)
            ORDER BY p.id DESC
        ");
        $lStmt->execute([$isAdmin ? 1 : 0, $meId]);
        $rows = $lStmt->fetchAll();
        json_response(['projects' => $rows]);
    }

    if ($method === 'GET' && $action === 'detail') {
        $id = (int) ($_GET['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT * FROM projects WHERE id = ? AND (? = 1 OR user_id = ?)');
        $stmt->execute([$id, $isAdmin ? 1 : 0, $meId]);
        $project = $stmt->fetch();
        if (!$project) {
            json_response(['error' => 'Proyek tidak ditemukan'], 404);
        }
        $items = $pdo->prepare('SELECT * FROM project_items WHERE project_id = ? ORDER BY section_name, id');
        $items->execute([$id]);
        $labor = $pdo->prepare('SELECT * FROM project_labor WHERE project_id = ? ORDER BY id');
        $labor->execute([$id]);
        $atts = $pdo->prepare('SELECT * FROM project_attachments WHERE project_id = ? ORDER BY id');
        $atts->execute([$id]);
        json_response([
            'project' => $project,
            'items' => $items->fetchAll(),
            'labor' => $labor->fetchAll(),
            'attachments' => $atts->fetchAll(),
        ]);
    }

    $body = json_decode(file_get_contents('php://input'), true);
    if (!is_array($body)) {
        $body = $_POST;
    }

    if ($method === 'POST' && ($body['action'] ?? $action) === 'save') {
        $title = trim($body['title'] ?? 'Proyek Tanpa Judul');
        $workType = trim($body['work_type'] ?? 'multi');
        $dimensions = trim($body['dimensions_input'] ?? '');
        $notes = trim($body['user_notes'] ?? '');
        $aiSummary = trim($body['technical_explanation'] ?? '');
        $aiWarnings = is_array($body['field_warnings'] ?? null)
            ? implode("\n", $body['field_warnings'])
            : trim((string)($body['field_warnings'] ?? ''));
        $estDays = (float) ($body['estimated_days'] ?? 0);
        $overhead = (float) ($body['overhead_percent'] ?? 0);
        $contingency = (float) ($body['contingency_percent'] ?? 0);
        $ppn = (float) ($body['ppn_percent'] ?? 0);
        $paymentTerms = trim($body['payment_terms'] ?? 'DP 30% • Progres 40% • Pelunasan 30%');
        $exclusions = is_array($body['exclusions'] ?? null) ? implode("\n", $body['exclusions']) : trim((string)($body['exclusions'] ?? ''));
        $surveyJson = is_string($body['survey_json'] ?? null) ? $body['survey_json'] : json_encode($body['survey_json'] ?? [], JSON_UNESCAPED_UNICODE);
        $primaryVol = ($body['primary_volume'] === '' || $body['primary_volume'] === null) ? null : (float) $body['primary_volume'];
        $primaryUnit = trim($body['primary_unit'] ?? "m'");
        $contractorRate = ($body['contractor_rate'] === '' || $body['contractor_rate'] === null) ? null : (float) $body['contractor_rate'];
        $laborMode = in_array($body['labor_pricing_mode'] ?? 'harian', ['harian','borongan_tenaga','borongan_plus'], true)
            ? $body['labor_pricing_mode'] : 'harian';
        $imageUrl = trim($body['image_url'] ?? '');

        $pdo->beginTransaction();
        $stmt = $pdo->prepare("
            INSERT INTO projects (user_id, title, work_type, dimensions_input, user_notes, ai_summary, ai_warnings, estimated_days, overhead_percent, contingency_percent, ppn_percent, payment_terms, exclusions, survey_json, primary_volume, primary_unit, contractor_rate, labor_pricing_mode, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft')
        ");
        $stmt->execute([$meId, $title, $workType, $dimensions, $notes, $aiSummary, $aiWarnings, $estDays, $overhead, $contingency, $ppn, $paymentTerms, $exclusions, $surveyJson, $primaryVol, $primaryUnit, $contractorRate, $laborMode]);
        $projectId = (int) $pdo->lastInsertId();

        if ($imageUrl !== '') {
            $att = $pdo->prepare('INSERT INTO project_attachments (project_id, file_path, description) VALUES (?, ?, ?)');
            $att->execute([$projectId, $imageUrl, 'Lampiran awal estimasi']);
        }

        $insItem = $pdo->prepare("
            INSERT INTO project_items
            (project_id, material_id, section_name, item_name, spec, raw_qty, usage_unit, waste_percent, conversion_factor, buy_qty, buy_unit, locked_unit_price, subtotal_estimate, ai_reason, in_shopping_list)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        foreach (($body['components'] ?? []) as $c) {
            $rawQty = (float) ($c['raw_qty'] ?? 0);
            $waste = (float) ($c['waste_percent'] ?? 5);
            $conv = (float) ($c['conversion_factor'] ?? 1);
            $buyQty = isset($c['buy_qty']) ? (float) $c['buy_qty'] : calc_buy_qty($rawQty, $waste, $conv);
            $price = (float) ($c['unit_price'] ?? 0);
            $subtotal = $buyQty * $price;
            $insItem->execute([
                $projectId,
                !empty($c['material_id']) ? (int)$c['material_id'] : null,
                trim($c['section_name'] ?? 'Umum'),
                trim($c['item_name'] ?? 'Item'),
                trim($c['spec'] ?? ''),
                $rawQty,
                trim($c['usage_unit'] ?? 'bh'),
                $waste,
                $conv > 0 ? $conv : 1,
                $buyQty,
                trim($c['buy_unit'] ?? 'bh'),
                $price,
                $subtotal,
                trim($c['ai_reason'] ?? ''),
                !empty($c['in_shopping_list']) ? 1 : 0,
            ]);
        }

        $insLabor = $pdo->prepare("
            INSERT INTO project_labor
            (project_id, labor_rate_id, role_name, pricing_type, volume, worker_count, estimated_days, daily_rate, subtotal_estimate, task_scope)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $allowedPricing = ['harian','m_lari','m2','m3','titik','ls'];
        foreach (($body['labor_plan'] ?? []) as $l) {
            $pType = in_array($l['pricing_type'] ?? 'harian', $allowedPricing, true) ? $l['pricing_type'] : 'harian';
            $vol = max(0.01, (float) ($l['volume'] ?? 1));
            $workers = max(1, (int) ($l['worker_count'] ?? 1));
            $days = max(0.1, (float) ($l['estimated_days'] ?? 1));
            $rate = (float) ($l['daily_rate'] ?? 0);
            $subtotal = ($pType === 'harian') ? ($workers * $days * $rate) : ($vol * $rate);
            $insLabor->execute([
                $projectId,
                !empty($l['labor_rate_id']) ? (int)$l['labor_rate_id'] : null,
                trim($l['role_name'] ?? 'Kenek / Pekerja'),
                $pType,
                $vol,
                $workers,
                $days,
                $rate,
                $subtotal,
                trim($l['task_scope'] ?? ''),
            ]);
        }

        $pdo->commit();
        json_response(['ok' => true, 'project_id' => $projectId]);
    }

    if ($method === 'POST' && ($body['action'] ?? $action) === 'toggle_purchased') {
        $itemId = (int) ($body['item_id'] ?? 0);
        $isPurchased = !empty($body['is_purchased']) ? 1 : 0;
        $stmt = $pdo->prepare('UPDATE project_items SET is_purchased = ? WHERE id = ?');
        $stmt->execute([$isPurchased, $itemId]);
        json_response(['ok' => true]);
    }

    if ($method === 'POST' && ($body['action'] ?? $action) === 'update_actual') {
        $type = $body['type'] ?? 'item';
        $id = (int) ($body['id'] ?? 0);
        $actualCost = ($body['actual_cost'] === '' || $body['actual_cost'] === null) ? null : (float) $body['actual_cost'];
        if ($type === 'labor') {
            $stmt = $pdo->prepare('UPDATE project_labor SET actual_cost = ? WHERE id = ?');
            $stmt->execute([$actualCost, $id]);
        } else {
            $actualQty = ($body['actual_qty'] === '' || $body['actual_qty'] === null) ? null : (float) $body['actual_qty'];
            $stmt = $pdo->prepare('UPDATE project_items SET actual_qty = ?, actual_cost = ? WHERE id = ?');
            $stmt->execute([$actualQty, $actualCost, $id]);
        }
        json_response(['ok' => true]);
    }

    if ($method === 'POST' && ($body['action'] ?? $action) === 'delete') {
        $id = (int) ($body['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM projects WHERE id = ? AND (? = 1 OR user_id = ?)');
        $stmt->execute([$id, $isAdmin ? 1 : 0, $meId]);
        json_response(['ok' => true]);
    }

    json_response(['error' => 'Aksi tidak dikenal'], 400);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    json_response(['error' => $e->getMessage()], 500);
}
