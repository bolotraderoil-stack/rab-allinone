<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_login_api();

$me = current_user();
$isAdmin = (($me['role'] ?? '') === 'admin');
$meId = (int) ($me['id'] ?? 0);
if (!$isAdmin) {
    $cStmt = db()->prepare('SELECT ai_credits FROM users WHERE id = ? LIMIT 1');
    $cStmt->execute([$meId]);
    $curCred = (int) $cStmt->fetchColumn();
    if ($curCred <= 0) {
        json_response(['error' => 'Kredit AI kamu habis (0). Silakan buka tab Akun → Top Up Kredit via QRIS untuk melanjutkan.'], 402);
    }
}
require_once __DIR__ . '/prompt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Method not allowed'], 405);
}

$workType = trim($_POST['work_type'] ?? 'multi');
$dimensions = trim($_POST['dimensions'] ?? '');
$materialsNote = trim($_POST['materials_note'] ?? '');
$userNotes = trim($_POST['notes'] ?? '');
$surveyRaw = trim($_POST['survey_json'] ?? '');
$surveyData = $surveyRaw !== '' ? (json_decode($surveyRaw, true) ?: []) : [];

if ($dimensions === '' && $materialsNote === '' && $userNotes === '' && empty($_FILES['image']['name']) && empty($_FILES['cad_file']['name'])) {
    json_response(['error' => 'Minimal isi deskripsi/dimensi atau unggah gambar terlebih dahulu.'], 400);
}

// 1. Proses upload gambar (opsional)
$imageUrl = null;
$imageMime = null;
$imageBase64 = null;

if (!empty($_FILES['image']['tmp_name']) && is_uploaded_file($_FILES['image']['tmp_name'])) {
    $file = $_FILES['image'];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        json_response(['error' => 'Gagal mengunggah gambar. Kode error: ' . $file['error']], 400);
    }
    if ($file['size'] > 8 * 1024 * 1024) {
        json_response(['error' => 'Ukuran gambar maksimal 8 MB.'], 400);
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $detectedMime = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($allowed[$detectedMime])) {
        json_response(['error' => 'Format gambar harus JPG, PNG, atau WEBP.'], 400);
    }
    $filename = 'est_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$detectedMime];
    $dest = UPLOAD_DIR . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        json_response(['error' => 'Tidak bisa menyimpan file gambar di server.'], 500);
    }
    $imageUrl = UPLOAD_URL . '/' . $filename;
    $imageMime = $detectedMime;
    $imageBase64 = base64_encode(file_get_contents($dest));
}


// 1b. Proses upload data 3D opsional: .csv (SketchUp/3ds Max) atau .pdf (Gambar Kerja)
$cadCsvText = '';
$cadPdfBase64 = null;
$cadFileName = '';
if (!empty($_FILES['cad_file']['tmp_name']) && is_uploaded_file($_FILES['cad_file']['tmp_name'])) {
    $cf = $_FILES['cad_file'];
    if ($cf['error'] !== UPLOAD_ERR_OK) {
        json_response(['error' => 'Gagal mengunggah file 3D/CAD. Kode error: ' . $cf['error']], 400);
    }
    if ($cf['size'] > 10 * 1024 * 1024) {
        json_response(['error' => 'Ukuran file CSV/PDF maksimal 10 MB.'], 400);
    }
    $ext = strtolower(pathinfo($cf['name'], PATHINFO_EXTENSION));
    $cadFileName = basename($cf['name']);
    if (in_array($ext, ['csv', 'txt'], true)) {
        $rawLines = file($cf['tmp_name'], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        $cleanLines = array_slice($rawLines, 0, 250);
        $cadCsvText = implode("\n", $cleanLines);
    } elseif ($ext === 'pdf') {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $pdfMime = $finfo->file($cf['tmp_name']);
        if ($pdfMime !== 'application/pdf') {
            json_response(['error' => 'File PDF tidak valid.'], 400);
        }
        $cadPdfBase64 = base64_encode(file_get_contents($cf['tmp_name']));
    } else {
        json_response(['error' => 'Format file 3D/CAD yang didukung: .csv (SketchUp/3ds Max) atau .pdf (Gambar Kerja).'], 400);
    }
}

// 2. Ambil referensi master material & upah dari MySQL
try {
    $materials = db()->query('SELECT * FROM materials ORDER BY name ASC')->fetchAll();
    $laborRates = db()->query('SELECT * FROM labor_rates ORDER BY role_name ASC')->fetchAll();
} catch (Throwable $e) {
    json_response(['error' => 'Koneksi database gagal: ' . $e->getMessage() . '. Pastikan schema.sql sudah di-import.'], 500);
}

$materialNames = array_map(fn($m) => $m['name'], $materials);
$laborRoles = array_map(fn($r) => $r['role_name'], $laborRates);
$pastProjects = [];
try {
    $pastProjects = db()->query("SELECT title, work_type, dimensions_input, primary_volume, primary_unit, estimated_days FROM projects ORDER BY id DESC LIMIT 10")->fetchAll();
} catch (Throwable $ignore) {}
$systemPrompt = build_estimator_system_prompt($materialNames, $laborRoles, $pastProjects);

$surveyLines = [];
foreach ($surveyData as $sk => $sv) {
    if ($sv === '' || $sv === null || $sv === false || $sv === '0') continue;
    $surveyLines[] = "- {$sk}: " . (is_bool($sv) ? 'YA' : (string)$sv);
}
$surveyText = empty($surveyLines) ? '(belum diisi rinci)' : implode("\n", $surveyLines);

$userPrompt = "Jenis pekerjaan pilihan user: {$workType}\n"
    . "Dimensi / ringkasan ukuran: " . ($dimensions ?: '(tidak disebut, gunakan data survei/gambar)') . "\n"
    . "=== DATA SURVEI / PRA-INPUT MANUAL & CHECKLIST BIAYA SILUMAN ===\n{$surveyText}\n"
    . ($cadCsvText !== '' ? "=== DATA KOMPONEN 3D (SKETCHUP / 3DS MAX CSV: {$cadFileName}) ===\n{$cadCsvText}\nGunakan dimensi & jumlah komponen CSV di atas sebagai angka eksak!\n" : '')
    . ($cadPdfBase64 !== null ? "=== LAMPIRAN GAMBAR KERJA PDF: {$cadFileName} ===\nBaca semua angka dimensi & notasi dari PDF yang dilampirkan!\n" : '')
    . "Material yang diminta: " . ($materialsNote ?: '(tentukan yang umum & ekonomis di Indonesia)') . "\n"
    . "Catatan tambahan: " . ($userNotes ?: '-') . "\n"
    . "Buatkan rincian RAB material, persiapan/alat (sesuai checklist), consumables, komposisi tukang berbasis produktivitas, volume acuan (m'/m2/ls), durasi kalender, penjelasan teknis, dan suggested_exclusions dalam JSON.";

$isDemoMode = false;
$aiData = null;

// 3. Panggil Gemini Vision API jika API key terisi, atau mode demo jika belum diisi
if (GEMINI_API_KEY !== '') {
    $parts = [['text' => $userPrompt]];
    if ($imageBase64 !== null) {
        $parts[] = [
            'inline_data' => [
                'mime_type' => $imageMime,
                'data' => $imageBase64,
            ]
        ];
    }
    if ($cadPdfBase64 !== null) {
        $parts[] = [
            'inline_data' => [
                'mime_type' => 'application/pdf',
                'data' => $cadPdfBase64,
            ]
        ];
    }

    $payload = [
        'system_instruction' => [
            'parts' => [['text' => $systemPrompt]]
        ],
        'contents' => [
            ['role' => 'user', 'parts' => $parts]
        ],
        'generationConfig' => [
            'temperature' => 0.25,
            'responseMimeType' => 'application/json',
        ]
    ];

    // Rantai auto-fallback model saat HTTP 503 (high demand) atau 429 (RPM/limit)
    $modelChain = array_values(array_unique([
        GEMINI_MODEL,
        'gemini-3.5-flash-lite',
        'gemini-3.1-flash-lite',
        'gemini-3.6-flash',
        'gemini-3.8-flash',
    ]));
    $rawResp = false;
    $httpCode = 0;
    $curlErr = '';
    $usedModel = GEMINI_MODEL;

    foreach ($modelChain as $idx => $tryModel) {
        $usedModel = $tryModel;
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($tryModel) . ':generateContent?key=' . rawurlencode(GEMINI_API_KEY);
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_TIMEOUT => 90,
        ]);
        $rawResp = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($rawResp !== false && $httpCode >= 200 && $httpCode < 300) {
            break; // Berhasil!
        }
        // Jika bukan error sementara (503/429/500/404 model), langsung berhenti
        if (!in_array($httpCode, [404, 429, 500, 503], true)) {
            break;
        }
        if ($idx < count($modelChain) - 1) {
            usleep(600000); // jeda 0.6 detik sebelum coba model berikutnya
        }
    }

    if ($rawResp === false || $httpCode >= 400) {
        json_response([
            'error' => 'Gagal memanggil API Gemini di semua model cadangan (terakhir: ' . $usedModel . ', HTTP ' . $httpCode . '): ' . ($curlErr ?: substr((string)$rawResp, 0, 300))
        ], 502);
    }

    $decoded = json_decode($rawResp, true);
    $textOut = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? '';
    $textOut = trim($textOut);
    $textOut = preg_replace('/^```json\s*|\s*```$/i', '', $textOut);
    $aiData = json_decode($textOut, true);

    if (!is_array($aiData) || !isset($aiData['components'])) {
        json_response([
            'error' => 'Output AI tidak berupa JSON valid.',
            'raw' => substr($textOut, 0, 500)
        ], 502);
    }
} else {
    $isDemoMode = true;
    $aiData = build_demo_estimation($workType, $dimensions, $materialsNote, $userNotes);
}

// 4. Pencocokan ke Master Harga Lokal + Perhitungan Eksak di PHP
$indexedMaterials = [];
foreach ($materials as $m) {
    $indexedMaterials[mb_strtolower(trim($m['name']))] = $m;
}

$indexedLabor = [];
foreach ($laborRates as $r) {
    $indexedLabor[mb_strtolower(trim($r['role_name']))] = $r;
}

function find_best_material(string $itemName, array $materials, array $indexed): ?array {
    $key = mb_strtolower(trim($itemName));
    if (isset($indexed[$key])) {
        return $indexed[$key];
    }
    foreach ($materials as $m) {
        $mk = mb_strtolower(trim($m['name']));
        if (str_contains($key, $mk) || str_contains($mk, $key)) {
            return $m;
        }
    }
    return null;
}

function find_best_labor(string $roleName, array $rates, array $indexed): ?array {
    $key = mb_strtolower(trim($roleName));
    if (isset($indexed[$key])) {
        return $indexed[$key];
    }
    foreach ($rates as $r) {
        $rk = mb_strtolower(trim($r['role_name']));
        if (str_contains($key, $rk) || str_contains($rk, $key)) {
            return $r;
        }
    }
    return null;
}

$components = [];
$totalMaterial = 0.0;

foreach (($aiData['components'] ?? []) as $c) {
    $itemName = trim($c['item_name'] ?? 'Item');
    $matched = find_best_material($itemName, $materials, $indexedMaterials);

    $rawQty = (float) ($c['raw_qty'] ?? 1);
    $usageUnit = $matched['usage_unit'] ?? ($c['usage_unit'] ?? 'bh');
    $buyUnit = $matched['buy_unit'] ?? ($c['suggested_buy_unit'] ?? $usageUnit);
    $conv = $matched ? (float) $matched['conversion_factor'] : (float) ($c['suggested_conversion_factor'] ?? 1);
    $waste = $matched ? (float) $matched['waste_percent'] : (float) ($c['suggested_waste_percent'] ?? 5);
    $unitPrice = $matched ? (float) $matched['unit_price'] : 0.0;

    $buyQty = calc_buy_qty($rawQty, $waste, $conv);
    $subtotal = $buyQty * $unitPrice;
    $totalMaterial += $subtotal;

    $components[] = [
        'material_id' => $matched['id'] ?? null,
        'matched' => $matched !== null,
        'section_name' => trim($c['section_name'] ?? 'Umum'),
        'item_name' => $itemName,
        'spec' => trim($c['spec'] ?? ($matched['spec'] ?? '')),
        'category' => trim($c['category'] ?? ($matched['category'] ?? 'lainnya')),
        'raw_qty' => $rawQty,
        'usage_unit' => $usageUnit,
        'waste_percent' => $waste,
        'conversion_factor' => $conv > 0 ? $conv : 1,
        'buy_qty' => $buyQty,
        'buy_unit' => $buyUnit,
        'unit_price' => $unitPrice,
        'subtotal' => $subtotal,
        'ai_reason' => trim($c['ai_reason'] ?? ''),
        'in_shopping_list' => 1,
    ];
}

$laborPlan = [];
$totalLabor = 0.0;
$maxDays = 0.0;
$allowedPricing = ['harian', 'm_lari', 'm2', 'm3', 'titik', 'ls'];

foreach (($aiData['labor_plan'] ?? []) as $l) {
    $roleName = trim($l['role_name'] ?? 'Kenek / Pekerja');
    $matched = find_best_labor($roleName, $laborRates, $indexedLabor);

    $pricingType = in_array($l['pricing_type'] ?? 'harian', $allowedPricing, true) ? $l['pricing_type'] : 'harian';
    // Default ke harian supaya otomatis cocok dengan master tarif harian yang tersimpan
    if ($matched && $matched['unit_type'] === 'harian') {
        $pricingType = 'harian';
    }
    $volume = max(0.01, (float) ($l['volume'] ?? 1));
    $workerCount = max(1, (int) ($l['worker_count'] ?? 1));
    $days = max(0.5, (float) ($l['estimated_days'] ?? 1));
    $dailyRate = $matched ? (float) $matched['daily_rate'] : 0.0;
    $subtotal = ($pricingType === 'harian') ? ($workerCount * $days * $dailyRate) : ($volume * $dailyRate);
    $totalLabor += $subtotal;
    if ($days > $maxDays) {
        $maxDays = $days;
    }

    $laborPlan[] = [
        'labor_rate_id' => $matched['id'] ?? null,
        'matched' => $matched !== null,
        'role_name' => $matched['role_name'] ?? $roleName,
        'pricing_type' => $pricingType,
        'volume' => $volume,
        'worker_count' => $workerCount,
        'estimated_days' => $days,
        'daily_rate' => $dailyRate,
        'subtotal' => $subtotal,
        'task_scope' => trim($l['task_scope'] ?? ''),
    ];
}

$calendarDays = (float) ($aiData['total_calendar_days_estimate'] ?? $maxDays);
$primaryVol = max(0.01, (float) ($aiData['primary_volume_suggestion'] ?? 1));
$primaryUnit = trim($aiData['primary_unit_suggestion'] ?? "m'");


// Potong 1 kredit AI untuk akun non-admin setelah analisis berhasil
$remainingCredits = null;
if (!$isAdmin) {
    try {
        db()->prepare('UPDATE users SET ai_credits = GREATEST(0, ai_credits - 1) WHERE id = ?')->execute([$meId]);
        $cStmt2 = db()->prepare('SELECT ai_credits FROM users WHERE id = ? LIMIT 1');
        $cStmt2->execute([$meId]);
        $remainingCredits = (int) $cStmt2->fetchColumn();
        db()->prepare('INSERT INTO credit_logs (user_id, delta, balance_after, reason) VALUES (?, -1, ?, ?)')->execute([$meId, $remainingCredits, 'Analisis AI: ' . ($aiData['project_title_suggestion'] ?? 'Proyek')]);
    } catch (Throwable $ignore) {}
}

json_response([
    'demo_mode' => $isDemoMode,
    'remaining_credits' => $remainingCredits,
    'image_url' => $imageUrl,
    'work_type' => $aiData['work_type'] ?? $workType,
    'project_title_suggestion' => $aiData['project_title_suggestion'] ?? 'Estimasi Proyek Baru',
    'primary_volume_suggestion' => $primaryVol,
    'primary_unit_suggestion' => $primaryUnit,
    'dimensions_input' => $dimensions,
    'user_notes' => $userNotes,
    'components' => $components,
    'labor_plan' => $laborPlan,
    'total_calendar_days_estimate' => $calendarDays,
    'technical_explanation' => $aiData['technical_explanation'] ?? '',
    'survey_json' => $surveyRaw,
    'field_warnings' => $aiData['field_warnings'] ?? [],
    'suggested_exclusions' => $aiData['suggested_exclusions'] ?? [],
    'missing_info_questions' => $aiData['missing_info_questions'] ?? [],
    'totals' => [
        'material' => $totalMaterial,
        'labor' => $totalLabor,
        'grand_total' => $totalMaterial + $totalLabor,
    ],
]);

function build_demo_estimation(string $workType, string $dimensions, string $materialsNote, string $userNotes): array {
    if ($workType === 'pagar') {
        return [
            'work_type' => 'pagar',
            'project_title_suggestion' => 'Demo: Pagar Besi Hollow (' . ($dimensions ?: '10 m\' x 1.5 m') . ')',
            'primary_volume_suggestion' => 10,
            'primary_unit_suggestion' => "m'",
            'components' => [
                ['section_name' => 'Fabrikasi & Rangka', 'item_name' => 'Besi Hollow Galvanis 4x4', 'spec' => '40x40x1.2mm panjang 6m', 'category' => 'besi_plat', 'raw_qty' => 30, 'usage_unit' => 'm', 'suggested_buy_unit' => 'batang', 'suggested_conversion_factor' => 6, 'suggested_waste_percent' => 8, 'ai_reason' => 'Frame keliling dan tiang pagar'],
                ['section_name' => 'Fabrikasi & Rangka', 'item_name' => 'Besi Hollow Galvanis 2x4', 'spec' => '20x40x1.2mm panjang 6m', 'category' => 'besi_plat', 'raw_qty' => 48, 'usage_unit' => 'm', 'suggested_buy_unit' => 'batang', 'suggested_conversion_factor' => 6, 'suggested_waste_percent' => 8, 'ai_reason' => 'Kisi-kisi vertikal/horizontal pagar'],
                ['section_name' => 'Finishing & Cat', 'item_name' => 'Cat Besi / Anti Karat 1L', 'spec' => '1 liter', 'category' => 'cat_finishing', 'raw_qty' => 4, 'usage_unit' => 'liter', 'suggested_buy_unit' => 'kaleng', 'suggested_conversion_factor' => 1, 'suggested_waste_percent' => 5, 'ai_reason' => 'Primer + top coat tahan cuaca'],
                ['section_name' => 'Consumables & Bantu', 'item_name' => 'Kawat Las 2.6mm', 'spec' => 'pack 2kg', 'category' => 'consumables', 'raw_qty' => 2.5, 'usage_unit' => 'kg', 'suggested_buy_unit' => 'pack', 'suggested_conversion_factor' => 2, 'suggested_waste_percent' => 5, 'ai_reason' => 'Pengelasan rangka dan kisi'],
                ['section_name' => 'Consumables & Bantu', 'item_name' => 'Mata Gerinda Potong 4 inch', 'spec' => 'pcs', 'category' => 'consumables', 'raw_qty' => 10, 'usage_unit' => 'bh', 'suggested_buy_unit' => 'bh', 'suggested_conversion_factor' => 1, 'suggested_waste_percent' => 5, 'ai_reason' => 'Pemotongan hollow'],
            ],
            'labor_plan' => [
                ['role_name' => 'Tukang Las / Besi', 'pricing_type' => 'harian', 'volume' => 10, 'worker_count' => 1, 'estimated_days' => 4, 'task_scope' => 'Potong, las, dan pasang pagar 10 meter lari'],
                ['role_name' => 'Tukang Cat', 'pricing_type' => 'harian', 'volume' => 10, 'worker_count' => 1, 'estimated_days' => 1.5, 'task_scope' => 'Dempul, epoxy, dan finishing cat besi'],
            ],
            'total_calendar_days_estimate' => 5,
            'technical_explanation' => '[MODE DEMO - Isi GEMINI_API_KEY di config.php untuk analisis gambar sungguhan] Untuk pagar, patokan paling umum adalah harga per meter lari (m\'). Masukkan harga tawaran bengkel las luar di panel komparasi untuk membandingkan langsung dengan modal material + upah harian sendiri.',
            'field_warnings' => ['Cek apakah perlu dynabolt/angkur ke tembok eksisting atau cor tiang baru.', 'Tentukan jarak antar kisi pagar agar tidak kurang hollow 2x4.'],
            'missing_info_questions' => ['Apakah pagar model dorong (termasuk rel & roda) atau pagar tetap?'],
        ];
    }

    if (in_array($workType, ['partisi_plafon', 'renovasi', 'bongkaran'], true)) {
        return [
            'work_type' => $workType,
            'project_title_suggestion' => 'Demo: Sekat Partisi & Plafon (' . ($dimensions ?: '3x4 m') . ')',
            'primary_volume_suggestion' => 24,
            'primary_unit_suggestion' => 'm2',
            'components' => [
                ['section_name' => 'Bongkaran & Buang Puing', 'item_name' => 'Karung Puing', 'spec' => '50kg', 'category' => 'alat_bongkar', 'raw_qty' => 25, 'usage_unit' => 'bh', 'suggested_buy_unit' => 'bh', 'suggested_conversion_factor' => 1, 'suggested_waste_percent' => 10, 'ai_reason' => 'Wadah sisa bongkaran dan potongan papan'],
                ['section_name' => 'Bongkaran & Buang Puing', 'item_name' => 'Jasa Buang Puing', 'spec' => '1 rit pick up', 'category' => 'alat_bongkar', 'raw_qty' => 1, 'usage_unit' => 'rit', 'suggested_buy_unit' => 'rit', 'suggested_conversion_factor' => 1, 'suggested_waste_percent' => 0, 'ai_reason' => 'Angkut puing keluar lokasi'],
                ['section_name' => 'Dinding & Partisi', 'item_name' => 'Papan Gypsum 9mm', 'spec' => '120x240cm', 'category' => 'partisi_plafon', 'raw_qty' => 24, 'usage_unit' => 'm2', 'suggested_buy_unit' => 'lembar', 'suggested_conversion_factor' => 2.88, 'suggested_waste_percent' => 8, 'ai_reason' => 'Tutup partisi 2 sisi dan plafon'],
                ['section_name' => 'Dinding & Partisi', 'item_name' => 'Hollow Plafon Galvalum 4x4', 'spec' => 'panjang 4m', 'category' => 'partisi_plafon', 'raw_qty' => 36, 'usage_unit' => 'm', 'suggested_buy_unit' => 'batang', 'suggested_conversion_factor' => 4, 'suggested_waste_percent' => 8, 'ai_reason' => 'Rangka utama vertikal & keliling'],
                ['section_name' => 'Plafon', 'item_name' => 'Hollow Plafon Galvalum 2x4', 'spec' => 'panjang 4m', 'category' => 'partisi_plafon', 'raw_qty' => 28, 'usage_unit' => 'm', 'suggested_buy_unit' => 'batang', 'suggested_conversion_factor' => 4, 'suggested_waste_percent' => 8, 'ai_reason' => 'Rangka pembagi plafon'],
                ['section_name' => 'Consumables & Bantu', 'item_name' => 'Sekrup Gypsum / Roofing', 'spec' => 'dus 500 pcs', 'category' => 'consumables', 'raw_qty' => 2, 'usage_unit' => 'dus', 'suggested_buy_unit' => 'dus', 'suggested_conversion_factor' => 1, 'suggested_waste_percent' => 5, 'ai_reason' => 'Pengikat papan gypsum ke rangka hollow'],
                ['section_name' => 'Finishing & Cat', 'item_name' => 'Cat Tembok Interior 5kg', 'spec' => 'galon 5kg', 'category' => 'cat_finishing', 'raw_qty' => 10, 'usage_unit' => 'kg', 'suggested_buy_unit' => 'galon', 'suggested_conversion_factor' => 5, 'suggested_waste_percent' => 5, 'ai_reason' => 'Pengecatan 2 lapis partisi dan plafon'],
            ],
            'labor_plan' => [
                ['role_name' => 'Tenaga Bongkaran', 'pricing_type' => 'harian', 'volume' => 1, 'worker_count' => 2, 'estimated_days' => 1, 'task_scope' => 'Bongkar area lama, rapikan puing ke karung'],
                ['role_name' => 'Tukang Gypsum / Plafon', 'pricing_type' => 'harian', 'volume' => 24, 'worker_count' => 1, 'estimated_days' => 3, 'task_scope' => 'Pasang rangka hollow, papan gypsum, compound sambungan'],
                ['role_name' => 'Tukang Cat', 'pricing_type' => 'harian', 'volume' => 24, 'worker_count' => 1, 'estimated_days' => 1.5, 'task_scope' => 'Amplas sambungan, cat dasar, dan cat akhir'],
            ],
            'total_calendar_days_estimate' => 5,
            'technical_explanation' => '[MODE DEMO - Isi GEMINI_API_KEY di config.php untuk analisis gambar sungguhan] Pekerjaan dimulai dengan bongkaran 1 hari agar area bersih. Setelah itu rangka hollow dipasang lalu ditutup gypsum dan di-compound sebelum pengecatan.',
            'field_warnings' => ['Pastikan titik kabel listrik lama sudah dimatikan sebelum pembongkaran.', 'Cek kerataan lantai dan dinding eksisting untuk penyesuaian rangka.'],
            'missing_info_questions' => ['Apakah partisi memerlukan peredam suara (rockwool) di dalamnya?'],
        ];
    }

    return [
        'work_type' => $workType ?: 'fabrikasi',
        'project_title_suggestion' => 'Demo: Fabrikasi Meja Kerja (' . ($dimensions ?: '160x70x75 cm') . ')',
        'primary_volume_suggestion' => 1.6,
        'primary_unit_suggestion' => "m'",
        'components' => [
            ['section_name' => 'Fabrikasi & Rangka', 'item_name' => 'Besi Hollow Galvanis 4x4', 'spec' => '40x40x1.2mm panjang 6m', 'category' => 'besi_plat', 'raw_qty' => 11.2, 'usage_unit' => 'm', 'suggested_buy_unit' => 'batang', 'suggested_conversion_factor' => 6, 'suggested_waste_percent' => 8, 'ai_reason' => 'Kaki utama (4×0.75m) dan rangka atas keliling + palang tengah'],
            ['section_name' => 'Fabrikasi & Rangka', 'item_name' => 'Besi Hollow Galvanis 2x4', 'spec' => '20x40x1.2mm panjang 6m', 'category' => 'besi_plat', 'raw_qty' => 4.2, 'usage_unit' => 'm', 'suggested_buy_unit' => 'batang', 'suggested_conversion_factor' => 6, 'suggested_waste_percent' => 8, 'ai_reason' => 'Palang penahan bawah dan pengaku agar tidak goyang'],
            ['section_name' => 'Top Table', 'item_name' => 'Multiplek / Plywood 18mm', 'spec' => '122x244cm', 'category' => 'kayu_triplek', 'raw_qty' => 1.12, 'usage_unit' => 'm2', 'suggested_buy_unit' => 'lembar', 'suggested_conversion_factor' => 2.976, 'suggested_waste_percent' => 10, 'ai_reason' => 'Permukaan meja ukuran 160x70 cm'],
            ['section_name' => 'Finishing & Cat', 'item_name' => 'Pelapis HPL', 'spec' => '122x244cm', 'category' => 'cat_finishing', 'raw_qty' => 1.3, 'usage_unit' => 'm2', 'suggested_buy_unit' => 'lembar', 'suggested_conversion_factor' => 2.976, 'suggested_waste_percent' => 10, 'ai_reason' => 'Lapisan permukaan & edging samping top meja'],
            ['section_name' => 'Finishing & Cat', 'item_name' => 'Cat Besi / Anti Karat 1L', 'spec' => '1 liter', 'category' => 'cat_finishing', 'raw_qty' => 1, 'usage_unit' => 'liter', 'suggested_buy_unit' => 'kaleng', 'suggested_conversion_factor' => 1, 'suggested_waste_percent' => 5, 'ai_reason' => 'Pelapis rangka hollow agar tahan karat'],
            ['section_name' => 'Consumables & Bantu', 'item_name' => 'Kawat Las 2.6mm', 'spec' => 'pack 2kg', 'category' => 'consumables', 'raw_qty' => 0.8, 'usage_unit' => 'kg', 'suggested_buy_unit' => 'pack', 'suggested_conversion_factor' => 2, 'suggested_waste_percent' => 5, 'ai_reason' => 'Pengelasan sambungan rangka meja'],
            ['section_name' => 'Consumables & Bantu', 'item_name' => 'Mata Gerinda Potong 4 inch', 'spec' => 'pcs', 'category' => 'consumables', 'raw_qty' => 4, 'usage_unit' => 'bh', 'suggested_buy_unit' => 'bh', 'suggested_conversion_factor' => 1, 'suggested_waste_percent' => 5, 'ai_reason' => 'Potong hollow sesuai ukuran'],
        ],
        'labor_plan' => [
            ['role_name' => 'Tukang Las / Besi', 'pricing_type' => 'harian', 'volume' => 1.6, 'worker_count' => 1, 'estimated_days' => 1.5, 'task_scope' => 'Potong, las rangka hollow, gerinda rapi'],
            ['role_name' => 'Tukang Kayu / Finishing', 'pricing_type' => 'harian', 'volume' => 1.6, 'worker_count' => 1, 'estimated_days' => 1, 'task_scope' => 'Potong multiplek, tempel HPL, pasang top ke rangka'],
            ['role_name' => 'Tukang Cat', 'pricing_type' => 'harian', 'volume' => 1.6, 'worker_count' => 1, 'estimated_days' => 0.5, 'task_scope' => 'Epoxy/cat rangka besi dan finishing'],
        ],
        'total_calendar_days_estimate' => 2.5,
        'technical_explanation' => '[MODE DEMO - Isi GEMINI_API_KEY di config.php untuk analisis gambar sungguhan] Rangka hollow 4x4 dipakai untuk menahan beban utama meja, dengan palang tengah agar multiplek 18 mm tidak melendut pada bentang 160 cm. Pengerjaan kayu bisa paralel saat rangka sedang di-cat.',
        'field_warnings' => ['Tambahkan sepatu karet/adjuster kaki jika lantai tidak rata.', 'Pastikan tepi plat/hollow di-debur agar aman tersentuh.'],
        'missing_info_questions' => ['Apakah meja ini untuk indoor kering atau area lembap/outdoor?', 'Berapa estimasi beban maksimal di atas meja?'],
    ];
}
