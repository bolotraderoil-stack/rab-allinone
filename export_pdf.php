<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_login_page();

$id = (int) ($_GET['id'] ?? 0);
$mode = (($_GET['mode'] ?? 'rab') === 'belanja') ? 'belanja' : 'rab';

$stmt = db()->prepare('SELECT * FROM projects WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$project = $stmt->fetch();

if (!$project) {
    http_response_code(404);
    echo 'Proyek tidak ditemukan.';
    exit;
}

$iStmt = db()->prepare('SELECT * FROM project_items WHERE project_id = ? ORDER BY section_name ASC, id ASC');
$iStmt->execute([$id]);
$items = $iStmt->fetchAll();

$lStmt = db()->prepare('SELECT * FROM project_labor WHERE project_id = ? ORDER BY id ASC');
$lStmt->execute([$id]);
$labor = $lStmt->fetchAll();

$aStmt = db()->prepare('SELECT * FROM project_attachments WHERE project_id = ? ORDER BY id ASC');
$aStmt->execute([$id]);
$attachments = $aStmt->fetchAll();

$me = current_user();
$isAdmin = (($me['role'] ?? '') === 'admin');
if (!$isAdmin && (int)($project['user_id'] ?? 0) !== (int)($me['id'] ?? 0)) {
    http_response_code(403);
    echo 'Akses ditolak: bukan proyek Anda.';
    exit;
}
$owner = ['company_name' => '', 'company_phone' => '', 'company_address' => ''];
if (!empty($project['user_id'])) {
    $owS = db()->prepare('SELECT company_name, company_phone, company_address FROM users WHERE id = ? LIMIT 1');
    $owS->execute([(int)$project['user_id']]);
    $owRow = $owS->fetch();
    if ($owRow) $owner = $owRow;
}
$brandTitle = trim((string)($owner['company_name'] ?? '')) ?: 'RAB Teknik All-in-One';
$brandSub = trim(implode(' • ', array_filter([trim((string)($owner['company_address'] ?? '')), trim((string)($owner['company_phone'] ?? ''))]))) ?: 'Sipil • Renovasi • Bongkaran • Partisi/Plafon • WC/Sanitasi • Pagar • Fabrikasi';

function rp(float $n): string {
    return 'Rp ' . number_format(round($n), 0, ',', '.');
}
function h(?string $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

$pricingLabels = [
    'harian' => 'Harian',
    'm_lari' => "m' (meter lari)",
    'm2'     => 'm²',
    'm3'     => 'm³',
    'titik'  => 'Titik',
    'ls'     => 'LS (borongan)',
];

$workLabels = [
    'fabrikasi'      => 'Fabrikasi / Rangka Besi',
    'sipil_baru'     => 'Bangunan / Sipil Baru',
    'renovasi'       => 'Renovasi Bangunan',
    'bongkaran'      => 'Bongkaran & Buang Puing',
    'partisi_plafon' => 'Partisi & Plafon',
    'wc_sanitasi'    => 'WC & Kamar Mandi',
    'pagar'          => 'Pagar / Kanopi',
    'mep_listrik'    => 'MEP / Listrik / Pipa',
    'multi'          => 'Multi-Disiplin',
];

$matTotal = 0.0;
$grouped = [];
foreach ($items as $it) {
    if ($mode === 'belanja' && empty($it['in_shopping_list'])) {
        continue;
    }
    $matTotal += (float) $it['subtotal_estimate'];
    $sec = $it['section_name'] ?: 'Umum';
    $grouped[$sec][] = $it;
}

$labTotal = 0.0;
foreach ($labor as $l) {
    $labTotal += (float) $l['subtotal_estimate'];
}

$directCost = $matTotal + $labTotal;
$ctgPct = (float) ($project['contingency_percent'] ?? 0);
$ctgAmt = $directCost * ($ctgPct / 100.0);
$ovPct = (float) ($project['overhead_percent'] ?? 0);
$ovAmt = ($directCost + $ctgAmt) * ($ovPct / 100.0);
$subBeforeTax = $directCost + $ctgAmt + $ovAmt;
$ppnPct = (float) ($project['ppn_percent'] ?? 0);
$ppnAmt = $subBeforeTax * ($ppnPct / 100.0);
$grand = $subBeforeTax + $ppnAmt;
$paymentTerms = trim((string)($project['payment_terms'] ?? 'DP 30% • Progres 40% • Pelunasan 30%'));
$exclusionsList = array_filter(array_map('trim', explode("\n", (string)($project['exclusions'] ?? ''))));

$vol = (float) ($project['primary_volume'] ?? 0);
$unit = $project['primary_unit'] ?: "m'";
$cRate = (float) ($project['contractor_rate'] ?? 0);

$docCode = ($mode === 'belanja' ? 'BLJ-' : 'RAB-') . date('Ym', strtotime($project['created_at'])) . '-' . str_pad((string)$project['id'], 4, '0', STR_PAD_LEFT);
$createdDate = date('d M Y', strtotime($project['created_at']));
$warnings = array_filter(array_map('trim', explode("\n", (string)($project['ai_warnings'] ?? ''))));
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title><?= h($docCode) ?> — <?= h($project['title']) ?></title>
  <style>
    @page { size: A4 portrait; margin: 12mm 14mm; }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, Roboto, Arial, sans-serif;
      color: #18212b;
      background: #e9eef3;
      font-size: 11.5px;
      line-height: 1.45;
    }
    .toolbar {
      position: sticky;
      top: 0;
      z-index: 20;
      background: #12202c;
      color: #fff;
      padding: 10px 18px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 8px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.2);
    }
    .toolbar .group { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
    .toolbar a, .toolbar button {
      text-decoration: none;
      border: 1px solid #3c5469;
      background: #1c3144;
      color: #e2e8f0;
      padding: 7px 13px;
      border-radius: 6px;
      font-size: 12.5px;
      font-weight: 600;
      cursor: pointer;
    }
    .toolbar .primary { background: #0f766e; border-color: #0f766e; color: #fff; }
    .toolbar .active { background: #f8fafc; color: #12202c; border-color: #f8fafc; }
    .page {
      width: 210mm;
      min-height: 297mm;
      margin: 18px auto 30px;
      background: #fff;
      padding: 16mm 16mm 18mm;
      box-shadow: 0 10px 30px rgba(18,32,44,0.12);
    }
    .doc-header {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      border-bottom: 3px solid #0f766e;
      padding-bottom: 12px;
      margin-bottom: 14px;
    }
    .brand h1 { margin: 0; font-size: 19px; color: #12202c; letter-spacing: 0.2px; }
    .brand p { margin: 3px 0 0; font-size: 10.5px; color: #5c6b7a; }
    .doc-meta { text-align: right; }
    .doc-badge {
      display: inline-block;
      background: #0f766e;
      color: #fff;
      padding: 3px 10px;
      border-radius: 4px;
      font-size: 10.5px;
      font-weight: 700;
      letter-spacing: 0.5px;
      margin-bottom: 5px;
    }
    .doc-code { font-size: 13px; font-weight: 700; color: #12202c; }
    .doc-date { font-size: 10.5px; color: #64748b; }

    .info-grid {
      display: grid;
      grid-template-columns: 1.3fr 1fr;
      gap: 12px;
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 6px;
      padding: 10px 12px;
      margin-bottom: 14px;
    }
    .info-row { display: flex; margin-bottom: 3px; font-size: 11px; }
    .info-row:last-child { margin-bottom: 0; }
    .info-row .lbl { width: 110px; color: #64748b; font-weight: 600; flex-shrink: 0; }
    .info-row .val { color: #0f172a; font-weight: 600; }

    .kpi-row {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 8px;
      margin-bottom: 14px;
    }
    .kpi {
      border: 1px solid #d5e3e1;
      background: #f2f9f8;
      border-radius: 6px;
      padding: 8px 10px;
    }
    .kpi.grand {
      background: #12202c;
      border-color: #12202c;
      color: #fff;
    }
    .kpi .k { font-size: 9.5px; text-transform: uppercase; letter-spacing: 0.4px; color: #5c6b7a; font-weight: 700; }
    .kpi.grand .k { color: #9db0c2; }
    .kpi .v { font-size: 13.5px; font-weight: 700; color: #0b5a54; margin-top: 2px; }
    .kpi.grand .v { color: #ffffff; }

    .compare-bar {
      display: flex;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 8px;
      background: #fffbeb;
      border: 1px solid #fde68a;
      border-radius: 6px;
      padding: 7px 11px;
      margin-bottom: 14px;
      font-size: 10.8px;
      color: #78350f;
    }

    h2.sec {
      font-size: 12px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      color: #0b5a54;
      border-bottom: 1px solid #cbd5e1;
      padding-bottom: 4px;
      margin: 14px 0 6px;
    }
    table { width: 100%; border-collapse: collapse; margin-bottom: 8px; font-size: 10.8px; }
    th {
      background: #1e293b;
      color: #fff;
      padding: 6px 7px;
      text-align: left;
      font-size: 10px;
      text-transform: uppercase;
      letter-spacing: 0.3px;
    }
    td { padding: 5.5px 7px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
    tr.sec-row td {
      background: #eef5f4;
      color: #0b5a54;
      font-weight: 700;
      font-size: 10.5px;
      padding: 4.5px 7px;
      border-bottom: 1px solid #cbe0dd;
    }
    tr.zebra td { background: #fafcfd; }
    tr.total-row td {
      background: #f1f5f9;
      font-weight: 700;
      border-top: 1.5px solid #94a3b8;
      border-bottom: 1.5px solid #94a3b8;
      padding: 6.5px 7px;
    }
    .r { text-align: right; white-space: nowrap; }
    .c { text-align: center; }
    .sub-spec { display: block; font-size: 9.6px; color: #64748b; }
    .chk-box {
      display: inline-block;
      width: 12px;
      height: 12px;
      border: 1.4px solid #334155;
      border-radius: 2px;
      vertical-align: middle;
    }
    .chk-box.done { background: #0f766e; border-color: #0f766e; color: #fff; font-size: 9px; line-height: 10px; text-align: center; }

    .notes-box {
      border: 1px solid #cbd5e1;
      border-left: 4px solid #0f766e;
      background: #f8fafc;
      border-radius: 4px;
      padding: 9px 12px;
      margin-top: 12px;
      font-size: 10.6px;
    }
    .notes-box strong { color: #12202c; }
    .notes-box ul { margin: 4px 0 0 16px; padding: 0; }
    .att-img { max-height: 180px; max-width: 100%; border: 1px solid #e2e8f0; border-radius: 4px; margin-top: 8px; }

    .signatures {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 20px;
      margin-top: 26px;
      text-align: center;
      font-size: 10.8px;
      page-break-inside: avoid;
    }
    .sig-line { height: 52px; border-bottom: 1px solid #64748b; margin: 0 12px 5px; }
    .footer-note {
      margin-top: 18px;
      padding-top: 6px;
      border-top: 1px solid #e2e8f0;
      font-size: 9.2px;
      color: #64748b;
      display: flex;
      justify-content: space-between;
    }

    @media print {
      body { background: #fff; }
      .toolbar { display: none !important; }
      .page { margin: 0; padding: 0; width: 100%; min-height: auto; box-shadow: none; }
      .kpi.grand, th, tr.sec-row td, .doc-badge {
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
      }
    }
  </style>
</head>
<body>

<div class="toolbar">
  <div class="group">
    <a href="index.php">← Kembali</a>
    <a href="export_pdf.php?id=<?= $id ?>&mode=rab" class="<?= $mode === 'rab' ? 'active' : '' ?>">Dokumen RAB Lengkap</a>
    <a href="export_pdf.php?id=<?= $id ?>&mode=belanja" class="<?= $mode === 'belanja' ? 'active' : '' ?>">Daftar Belanja Toko</a>
  </div>
  <div class="group">
    <button type="button" class="primary" onclick="window.print()">Cetak / Simpan PDF (A4)</button>
  </div>
</div>

<div class="page">
  <div class="doc-header">
    <div class="brand">
      <h1><?= h($brandTitle) ?></h1>
      <p><?= h($brandSub) ?></p>
    </div>
    <div class="doc-meta">
      <div class="doc-badge"><?= $mode === 'belanja' ? 'DAFTAR BELANJA TOKO' : 'RENCANA ANGGARAN BIAYA' ?></div>
      <div class="doc-code"><?= h($docCode) ?></div>
      <div class="doc-date">Tanggal: <?= h($createdDate) ?></div>
    </div>
  </div>

  <div class="info-grid">
    <div>
      <div class="info-row"><span class="lbl">Nama Proyek</span><span class="val"><?= h($project['title']) ?></span></div>
      <div class="info-row"><span class="lbl">Jenis Pekerjaan</span><span class="val"><?= h($workLabels[$project['work_type']] ?? $project['work_type']) ?></span></div>
      <div class="info-row"><span class="lbl">Dimensi / Spek</span><span class="val"><?= h($project['dimensions_input'] ?: '-') ?></span></div>
    </div>
    <div>
      <div class="info-row"><span class="lbl">Skema Proyek</span><span class="val"><?= h(strtoupper(str_replace('_', ' ', $project['labor_pricing_mode'] ?: 'harian'))) ?></span></div>
      <div class="info-row"><span class="lbl">Est. Durasi</span><span class="val"><?= h($project['estimated_days']) ?> hari kalender</span></div>
      <div class="info-row"><span class="lbl">Volume Acuan</span><span class="val"><?= $vol > 0 ? h($vol . ' ' . $unit) : '-' ?></span></div>
    </div>
  </div>

  <?php if ($mode === 'rab'): ?>
    <div class="kpi-row">
      <div class="kpi"><div class="k">Total Material</div><div class="v"><?= rp($matTotal) ?></div></div>
      <div class="kpi"><div class="k">Upah / Borongan</div><div class="v"><?= rp($labTotal) ?></div></div>
      <div class="kpi"><div class="k">Tak Terduga / OH (<?= h($ctgPct + $ovPct) ?>%)</div><div class="v"><?= rp($ctgAmt + $ovAmt) ?></div></div>
      <div class="kpi grand"><div class="k">Grand Total<?= $ppnPct > 0 ? ' (incl. PPN ' . h($ppnPct) . '%)' : '' ?></div><div class="v"><?= rp($grand) ?></div></div>
    </div>

    <?php if ($vol > 0): ?>
      <div class="compare-bar">
        <span><strong>Modal Material / <?= h($unit) ?>:</strong> <?= rp($matTotal / $vol) ?></span>
        <span><strong>Upah / <?= h($unit) ?>:</strong> <?= rp($labTotal / $vol) ?></span>
        <span><strong>Total Sendiri / <?= h($unit) ?>:</strong> <?= rp($grand / $vol) ?></span>
        <?php if ($cRate > 0): ?>
          <span><strong>Tawaran Pemborong / <?= h($unit) ?>:</strong> <?= rp($cRate) ?> (Total <?= rp($cRate * $vol) ?>)</span>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>

  <h2 class="sec"><?= $mode === 'belanja' ? 'Checklist Barang & Material Belanja' : 'A. Rincian Kebutuhan Material & Consumables' ?></h2>
  <table>
    <thead>
      <tr>
        <?php if ($mode === 'belanja'): ?>
          <th class="c" style="width:36px;">Cek</th>
          <th class="c" style="width:28px;">No</th>
          <th>Nama Barang &amp; Spesifikasi</th>
          <th class="c" style="width:95px;">Qty Beli</th>
          <th class="r" style="width:105px;">Est. Harga</th>
          <th class="r" style="width:110px;">Est. Subtotal</th>
        <?php else: ?>
          <th class="c" style="width:28px;">No</th>
          <th>Uraian Material &amp; Spesifikasi</th>
          <th class="c" style="width:76px;">Qty Bersih</th>
          <th class="c" style="width:48px;">Waste</th>
          <th class="c" style="width:82px;">Qty Beli</th>
          <th class="r" style="width:98px;">Harga Satuan</th>
          <th class="r" style="width:108px;">Subtotal</th>
        <?php endif; ?>
      </tr>
    </thead>
    <tbody>
      <?php $no = 1; foreach ($grouped as $secName => $rows): ?>
        <tr class="sec-row"><td colspan="<?= $mode === 'belanja' ? 6 : 7 ?>"><?= h($secName) ?></td></tr>
        <?php foreach ($rows as $idx => $it): ?>
          <tr class="<?= $idx % 2 === 1 ? 'zebra' : '' ?>">
            <?php if ($mode === 'belanja'): ?>
              <td class="c"><span class="chk-box <?= $it['is_purchased'] ? 'done' : '' ?>"><?= $it['is_purchased'] ? '✓' : '' ?></span></td>
              <td class="c"><?= $no++ ?></td>
              <td>
                <strong><?= h($it['item_name']) ?></strong>
                <?php if ($it['spec']): ?><span class="sub-spec"><?= h($it['spec']) ?></span><?php endif; ?>
              </td>
              <td class="c"><strong><?= h($it['buy_qty'] + 0) ?> <?= h($it['buy_unit']) ?></strong></td>
              <td class="r"><?= rp((float)$it['locked_unit_price']) ?></td>
              <td class="r"><?= rp((float)$it['subtotal_estimate']) ?></td>
            <?php else: ?>
              <td class="c"><?= $no++ ?></td>
              <td>
                <strong><?= h($it['item_name']) ?></strong>
                <?php if ($it['spec']): ?><span class="sub-spec"><?= h($it['spec']) ?></span><?php endif; ?>
              </td>
              <td class="c"><?= h($it['raw_qty'] + 0) ?> <?= h($it['usage_unit']) ?></td>
              <td class="c"><?= h($it['waste_percent'] + 0) ?>%</td>
              <td class="c"><strong><?= h($it['buy_qty'] + 0) ?> <?= h($it['buy_unit']) ?></strong></td>
              <td class="r"><?= rp((float)$it['locked_unit_price']) ?></td>
              <td class="r"><?= rp((float)$it['subtotal_estimate']) ?></td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      <?php endforeach; ?>
      <tr class="total-row">
        <td colspan="<?= $mode === 'belanja' ? 5 : 6 ?>" class="r">Total Estimasi Material</td>
        <td class="r"><?= rp($matTotal) ?></td>
      </tr>
    </tbody>
  </table>

  <?php if ($mode === 'rab'): ?>
    <h2 class="sec">B. Rincian Tenaga Kerja / Borongan</h2>
    <table>
      <thead>
        <tr>
          <th class="c" style="width:28px;">No</th>
          <th>Keahlian / Paket Pekerjaan</th>
          <th class="c" style="width:95px;">Mode</th>
          <th>Lingkup Tugas</th>
          <th class="c" style="width:95px;">Volume / Hari</th>
          <th class="r" style="width:98px;">Tarif Satuan</th>
          <th class="r" style="width:108px;">Subtotal</th>
        </tr>
      </thead>
      <tbody>
        <?php $ln = 1; foreach ($labor as $idx => $l):
          $pType = $l['pricing_type'] ?: 'harian';
          $calcText = $pType === 'harian'
              ? (($l['worker_count'] + 0) . ' org × ' . ($l['estimated_days'] + 0) . ' hr')
              : (($l['volume'] + 0) . ' ' . ($pricingLabels[$pType] ?? $pType));
        ?>
          <tr class="<?= $idx % 2 === 1 ? 'zebra' : '' ?>">
            <td class="c"><?= $ln++ ?></td>
            <td><strong><?= h($l['role_name']) ?></strong></td>
            <td class="c"><?= h($pricingLabels[$pType] ?? $pType) ?></td>
            <td><?= h($l['task_scope'] ?: '-') ?></td>
            <td class="c"><?= h($calcText) ?></td>
            <td class="r"><?= rp((float)$l['daily_rate']) ?></td>
            <td class="r"><?= rp((float)$l['subtotal_estimate']) ?></td>
          </tr>
        <?php endforeach; ?>
        <tr class="total-row">
          <td colspan="6" class="r">Total Estimasi Upah / Borongan</td>
          <td class="r"><?= rp($labTotal) ?></td>
        </tr>
      </tbody>
    </table>

    <?php if (!empty($project['ai_summary']) || !empty($warnings)): ?>
      <div class="notes-box">
        <?php if (!empty($project['ai_summary'])): ?>
          <div><strong>Penjelasan Teknis &amp; Urutan Kerja:</strong><br><?= nl2br(h($project['ai_summary'])) ?></div>
        <?php endif; ?>
        <?php if (!empty($warnings)): ?>
          <div style="margin-top:6px;"><strong>Catatan &amp; Peringatan Lapangan:</strong></div>
          <ul>
            <?php foreach ($warnings as $w): ?><li><?= h($w) ?></li><?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <?php if (!empty($attachments)): ?>
      <div style="margin-top:10px;">
        <div style="font-size:10px;color:#64748b;font-weight:700;text-transform:uppercase;">Lampiran Gambar / Sketsa Referensi</div>
        <?php foreach ($attachments as $att): ?>
          <img class="att-img" src="<?= h($att['file_path']) ?>" alt="Lampiran">
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="notes-box" style="margin-top:10px;border-left-color:#12202c;">
      <div><strong>Skema Pembayaran / Termin:</strong> <?= h($paymentTerms) ?></div>
      <?php if (!empty($exclusionsList)): ?>
        <div style="margin-top:5px;"><strong>Asumsi &amp; Tidak Termasuk (Exclude):</strong></div>
        <ul><?php foreach ($exclusionsList as $ex): ?><li><?= h($ex) ?></li><?php endforeach; ?></ul>
      <?php endif; ?>
      <div style="margin-top:5px;color:#475569;font-size:9.8px;">
        Biaya Langsung: <?= rp($directCost) ?> • Cadangan Tak Terduga (<?= h($ctgPct) ?>%): <?= rp($ctgAmt) ?> • Overhead &amp; Profit (<?= h($ovPct) ?>%): <?= rp($ovAmt) ?><?= $ppnPct > 0 ? ' • PPN (' . h($ppnPct) . '%): ' . rp($ppnAmt) : '' ?>
      </div>
    </div>

    <div class="signatures">
      <div>
        <div>Dibuat Oleh,</div>
        <div class="sig-line"></div>
        <div><strong><?= h($me['name'] ?? 'Estimator') ?></strong></div>
      </div>
      <div>
        <div>Diperiksa Oleh,</div>
        <div class="sig-line"></div>
        <div>Koordinator / Pengawas</div>
      </div>
      <div>
        <div>Disetujui Oleh,</div>
        <div class="sig-line"></div>
        <div>Manajemen / Klien</div>
      </div>
    </div>
  <?php endif; ?>

  <div class="footer-note">
    <span>Dokumen dibuat dari RAB Teknik All-in-One • Harga estimasi dapat berubah mengikuti survei toko lokal</span>
    <span>Dicetak oleh <?= h($me['name'] ?? 'User') ?> • <?= date('d/m/Y H:i') ?></span>
  </div>
</div>

</body>
</html>
