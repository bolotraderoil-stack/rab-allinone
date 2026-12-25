<?php
require_once __DIR__ . '/auth.php';
require_login_page();
$me = current_user();
$isAdmin = (($me['role'] ?? '') === 'admin');
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>RAB Teknik All-in-One — AI Estimator, Borongan &amp; Daftar Belanja</title>
  <style>
    :root {
      --bg: #f4f6f8;
      --surface: #ffffff;
      --text: #18212b;
      --muted: #5c6b7a;
      --line: #dbe2ea;
      --accent: #0f766e;
      --accent-dark: #0b5a54;
      --accent-soft: #e6f4f2;
      --warn-bg: #fff8e6;
      --warn-border: #f0c36d;
      --warn-text: #855a07;
      --ok-bg: #dcfce7;
      --ok-text: #166534;
      --danger: #b91c1c;
      --radius: 10px;
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      background: var(--bg);
      color: var(--text);
      font-size: 14px;
      line-height: 1.45;
    }
    header {
      background: #12202c;
      color: #fff;
      padding: 14px 18px;
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      position: sticky;
      top: 0;
      z-index: 20;
    }
    header h1 { margin: 0; font-size: 17px; font-weight: 700; letter-spacing: 0.2px; }
    header small { display: block; font-size: 11px; color: #9db0c2; font-weight: 400; }
    nav { display: flex; flex-wrap: wrap; gap: 6px; }
    nav button {
      background: transparent;
      color: #d6e1ec;
      border: 1px solid #304558;
      padding: 7px 12px;
      border-radius: 7px;
      cursor: pointer;
      font-size: 13px;
      font-weight: 600;
    }
    nav button.active, nav button:hover {
      background: var(--accent);
      color: #fff;
      border-color: var(--accent);
    }
    main { max-width: 1220px; margin: 18px auto 40px; padding: 0 14px; }
    .tab-panel { display: none; }
    .tab-panel.active { display: block; }
    .card {
      background: var(--surface);
      border: 1px solid var(--line);
      border-radius: var(--radius);
      padding: 16px;
      margin-bottom: 16px;
    }
    .card h2 { margin: 0 0 12px; font-size: 16px; }
    .card h3 { margin: 0 0 10px; font-size: 14px; color: var(--accent-dark); }
    .grid { display: grid; gap: 12px; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); }
    label { display: block; font-size: 12px; font-weight: 600; color: var(--muted); margin-bottom: 4px; }
    input[type="text"], input[type="number"], select, textarea {
      width: 100%;
      padding: 8px 10px;
      border: 1px solid var(--line);
      border-radius: 7px;
      font-size: 13px;
      font-family: inherit;
      background: #fff;
      color: var(--text);
    }
    textarea { min-height: 74px; resize: vertical; }
    .btn {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 9px 14px;
      border-radius: 7px;
      border: 1px solid transparent;
      cursor: pointer;
      font-weight: 600;
      font-size: 13px;
    }
    .btn-primary { background: var(--accent); color: #fff; }
    .btn-primary:hover { background: var(--accent-dark); }
    .btn-secondary { background: #eef2f6; color: var(--text); border-color: var(--line); }
    .btn-danger { background: #fee2e2; color: var(--danger); border-color: #fecaca; }
    .btn-sm { padding: 5px 9px; font-size: 12px; }
    .upload-box {
      border: 2px dashed #b9c8d8;
      border-radius: 9px;
      padding: 14px;
      text-align: center;
      background: #fafcfd;
      cursor: pointer;
    }
    .upload-box img { max-height: 180px; max-width: 100%; margin-top: 8px; border-radius: 6px; }
    .summary-strip {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
      gap: 10px;
      margin-bottom: 12px;
    }
    .kpi {
      background: var(--accent-soft);
      border: 1px solid #cce7e4;
      border-radius: 8px;
      padding: 10px 12px;
    }
    .kpi span { display: block; font-size: 11px; color: var(--muted); font-weight: 600; }
    .kpi strong { font-size: 17px; color: var(--accent-dark); }
    .compare-box {
      background: #f8fafc;
      border: 1px solid var(--line);
      border-radius: 8px;
      padding: 12px;
      margin-bottom: 12px;
    }
    .compare-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(155px, 1fr));
      gap: 10px;
      align-items: end;
    }
    .compare-result {
      margin-top: 10px;
      padding: 8px 10px;
      border-radius: 7px;
      font-size: 13px;
      background: #fff;
      border: 1px solid var(--line);
      display: flex;
      flex-wrap: wrap;
      gap: 14px;
      align-items: center;
    }
    .alert-warn {
      background: var(--warn-bg);
      border: 1px solid var(--warn-border);
      color: var(--warn-text);
      padding: 10px 12px;
      border-radius: 8px;
      margin-bottom: 12px;
      font-size: 13px;
    }
    .table-wrap { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    th, td {
      border-bottom: 1px solid var(--line);
      padding: 7px 6px;
      text-align: left;
      vertical-align: top;
    }
    th { background: #f1f5f9; font-size: 12px; color: #334155; white-space: nowrap; }
    td input[type="number"], td input[type="text"], td select { padding: 5px 6px; font-size: 12px; }
    tr.unmatched td { background: #fffdf0; }
    .badge {
      display: inline-block;
      padding: 2px 7px;
      border-radius: 99px;
      font-size: 11px;
      font-weight: 600;
    }
    .badge-ok { background: var(--ok-bg); color: var(--ok-text); }
    .badge-warn { background: #fef3c7; color: #92400e; }
    .badge-danger { background: #fee2e2; color: var(--danger); }
    .badge-info { background: #e0f2fe; color: #075985; }
    .right { text-align: right; white-space: nowrap; }
    .row-actions { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }
    .muted { color: var(--muted); font-size: 12px; }
    .hidden { display: none !important; }
    .loading { color: var(--accent-dark); font-weight: 600; margin-left: 10px; }
    @media print {
      header, .no-print { display: none !important; }
      body { background: #fff; }
      .card { border: none; padding: 0; }
    }
  </style>
  <script src="https://telegram.org/js/telegram-web-app.js"></script>
</head>
<body>

<header>
  <div>
    <h1>RAB Teknik All-in-One</h1>
    <small>Sipil • Renovasi • Bongkaran • Partisi/Plafon • WC • Pagar • Borongan &amp; m'</small>
  </div>
  <nav>
    <button class="active" data-tab="estimator">Estimator AI</button>
    <button data-tab="projects">Proyek &amp; Belanja</button>
    <button data-tab="materials">Master Harga</button>
    <button data-tab="labor">Master Upah</button>
    <button data-tab="users">Akun</button>
    <span id="headerCredits" style="background:#0f766e;color:#fff;font-size:11.5px;font-weight:700;padding:4px 9px;border-radius:99px;align-self:center;">...</span>
    <span style="color:#9db0c2;font-size:12px;align-self:center;margin:0 4px;"><?= htmlspecialchars($me["name"] ?? "User", ENT_QUOTES, "UTF-8") ?></span>
    <a href="logout.php" style="color:#fecaca;border:1px solid #7f1d1d;padding:7px 12px;border-radius:7px;text-decoration:none;font-size:13px;font-weight:600;">Keluar</a>
  </nav>
</header>

<main>
  <!-- TAB 1: ESTIMATOR AI -->
  <section id="tab-estimator" class="tab-panel active">
    <div class="card">
      <h2>1. Masukkan Gambar / Sketsa &amp; Spesifikasi</h2>
      <form id="estimateForm">
        <div class="grid">
          <div>
            <label>Upload Foto / Sketsa / Screenshot SketchUp (opsional)</label>
            <label class="upload-box" for="imageInput">
              <div id="uploadHint">Klik untuk pilih gambar (JPG / PNG / WEBP, maks 8 MB)</div>
              <img id="imagePreview" class="hidden" alt="Preview">
              <input type="file" id="imageInput" name="image" accept="image/jpeg,image/png,image/webp" class="hidden">
            </label>
            <label style="margin-top:10px;">Upload Data 3D (CSV SketchUp/3ds Max atau PDF Gambar Kerja)</label>
            <input type="file" id="cadFileInput" name="cad_file" accept=".csv,.pdf" style="padding:6px;font-size:12px;">
            <div class="muted" style="font-size:11px;margin-top:2px;">SketchUp: <em>File → Generate Report (.csv)</em> • 3ds Max: <em>export_rab_3dsmax.ms (.csv)</em></div>
          </div>
          <div>
            <label>Jenis Pekerjaan</label>
            <select name="work_type" id="workType">
              <option value="multi">Otomatis / Multi-Disiplin</option>
              <option value="fabrikasi">Fabrikasi / Meja / Rangka Besi</option>
              <option value="pagar">Pagar / Kanopi / Gerbang (Meter Lari)</option>
              <option value="partisi_plafon">Kamar Partisi &amp; Plafon</option>
              <option value="renovasi">Renovasi Bangunan / Ruangan</option>
              <option value="bongkaran">Bongkar-Bongkar &amp; Buang Puing</option>
              <option value="wc_sanitasi">Bikin / Renovasi WC &amp; Kamar Mandi</option>
              <option value="sipil_baru">Bangunan / Struktur Sipil Baru</option>
              <option value="mep_listrik">MEP / Listrik / Pipa</option>
            </select>

            <label style="margin-top:10px;">Ukuran / Dimensi Utama</label>
            <input type="text" name="dimensions" id="dimensions" placeholder="Contoh: Pagar 10 m' x 1.5 m, atau Kamar 3x4 m tinggi 3 m">
          </div>
          <div>
            <label>Material yang Diinginkan</label>
            <textarea name="materials_note" id="materialsNote" placeholder="Contoh: Hollow 4x4 galvanis + multiplek 18mm HPL, atau Partisi gypsum rangka hollow galvalum"></textarea>
            <label style="margin-top:8px;">Catatan Tambahan Lapangan</label>
            <input type="text" name="notes" id="notes" placeholder="Contoh: Ada bongkaran dinding lama, bandingkan harian vs borongan">
          </div>
        </div>
        <div id="surveyBox" style="margin-top:12px;background:#f8fafc;border:1px solid var(--line);border-radius:8px;padding:12px;">
          <div style="font-size:12px;font-weight:700;color:var(--accent-dark);margin-bottom:8px;">Pra-Input Survei Cepat (Bantu AI Hitung Volume Akurat)</div>
          <div id="surveyFields" class="grid" style="grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:8px;"></div>
          <div style="margin-top:10px;padding-top:8px;border-top:1px dashed var(--line);display:flex;flex-wrap:wrap;gap:14px;font-size:12px;align-items:center;">
            <strong style="color:#334155;">Checklist Biaya Siluman:</strong>
            <label style="display:inline-flex;align-items:center;gap:5px;margin:0;cursor:pointer;"><input type="checkbox" class="hc-chk" value="sewa_alat"> Sewa Alat (molen/perancah/bobok)</label>
            <label style="display:inline-flex;align-items:center;gap:5px;margin:0;cursor:pointer;"><input type="checkbox" class="hc-chk" value="ongkir_langsir"> Ongkir / Langsir</label>
            <label style="display:inline-flex;align-items:center;gap:5px;margin:0;cursor:pointer;"><input type="checkbox" class="hc-chk" value="proteksi_debu"> Terpal / Proteksi Debu</label>
            <label style="display:inline-flex;align-items:center;gap:5px;margin:0;cursor:pointer;"><input type="checkbox" class="hc-chk" value="buang_puing"> Buang Puing</label>
            <label style="display:inline-flex;align-items:center;gap:5px;margin:0;cursor:pointer;"><input type="checkbox" class="hc-chk" value="listrik_air"> Listrik &amp; Air Kerja</label>
            <label style="display:inline-flex;align-items:center;gap:5px;margin:0;cursor:pointer;"><input type="checkbox" class="hc-chk" value="k3_apd"> K3 / APD Dasar</label>
          </div>
          <input type="hidden" name="survey_json" id="surveyJsonInput">
        </div>
        <div style="margin-top:14px; display:flex; align-items:center; flex-wrap:wrap; gap:8px;">
          <button type="submit" class="btn btn-primary" id="btnAnalyze">Analisis dengan AI</button>
          <span id="analyzeStatus" class="loading hidden">Sedang menganalisis &amp; memecah kebutuhan...</span>
        </div>
      </form>
    </div>

    <div id="resultSection" class="hidden">
      <div id="demoBanner" class="alert-warn hidden">
        <strong>Mode Demo Aktif:</strong> <code>GEMINI_API_KEY</code> di <code>config.php</code> belum diisi, sehingga hasil di bawah adalah contoh simulasi. Isi API key Gemini Anda agar gambar dan spesifikasi benar-benar dianalisis AI.
      </div>

      <div class="card">
        <div style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:10px; align-items:center; margin-bottom:12px;">
          <div style="flex:1; min-width:240px;">
            <label>Judul Proyek</label>
            <input type="text" id="resTitle" style="font-weight:700; font-size:15px;">
          </div>
          <div style="width:130px;">
            <label>Est. Hari Kalender</label>
            <input type="number" step="0.5" min="0.5" id="resCalendarDays">
          </div>
          <div style="width:120px;">
            <label>Tak Terduga (%)</label>
            <input type="number" step="0.5" min="0" value="5" id="resContingency">
          </div>
          <div style="width:125px;">
            <label>OH &amp; Profit (%)</label>
            <input type="number" step="0.5" min="0" value="0" id="resOverhead">
          </div>
          <div style="width:95px;">
            <label>PPN (%)</label>
            <input type="number" step="0.5" min="0" value="0" id="resPpn">
          </div>
        </div>

        <div class="summary-strip">
          <div class="kpi"><span>Total Material</span><strong id="kpiMaterial">Rp 0</strong></div>
          <div class="kpi"><span>Total Upah / Borongan</span><strong id="kpiLabor">Rp 0</strong></div>
          <div class="kpi"><span>Cadangan + OH + PPN</span><strong id="kpiOverhead">Rp 0</strong></div>
          <div class="kpi"><span>Estimasi Grand Total</span><strong id="kpiGrand">Rp 0</strong></div>
        </div>

        <!-- PANEL KOMPARASI METER LARI & BORONGAN TERIMA BERES -->
        <div class="compare-box">
          <h3 style="margin-bottom:8px;">Bandingkan Harga per Meter Lari (m') / m² vs Tawaran Borongan</h3>
          <div class="compare-grid">
            <div>
              <label>Volume Acuan</label>
              <input type="number" step="0.1" min="0.01" id="cmpVolume" value="1">
            </div>
            <div>
              <label>Satuan</label>
              <select id="cmpUnit">
                <option value="m'">m' (meter lari)</option>
                <option value="m2">m² (luas)</option>
                <option value="m3">m³ (volume)</option>
                <option value="titik">titik</option>
                <option value="unit">unit</option>
                <option value="ls">ls (lump sum)</option>
              </select>
            </div>
            <div>
              <label>Skema Proyek</label>
              <select id="cmpMode">
                <option value="harian">Kerja Sendiri (Harian)</option>
                <option value="borongan_tenaga">Borongan Tenaga</option>
                <option value="borongan_plus">Borongan Plus (Terima Beres)</option>
              </select>
            </div>
            <div>
              <label>Tawaran Pemborong / Satuan (Rp)</label>
              <input type="number" step="1000" min="0" id="cmpContractorRate" placeholder="Opsional, mis. 850000">
            </div>
          </div>
          <div class="compare-result" id="cmpOutput"></div>
        </div>

        <div id="aiExplanationBox" style="background:#f8fafc; border:1px solid var(--line); border-radius:8px; padding:12px; margin-bottom:12px;">
          <strong>Penjelasan Teknis &amp; Urutan Kerja AI:</strong>
          <div id="resExplanation" style="margin-top:4px;"></div>
          <div id="resWarnings" class="muted" style="margin-top:8px;"></div>
          <div id="resQuestions" class="muted" style="margin-top:6px;"></div>
        </div>

        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px; flex-wrap:wrap; gap:8px;">
          <h3>Daftar Kebutuhan Material &amp; Consumables (Editable)</h3>
          <button type="button" class="btn btn-secondary btn-sm" onclick="addBlankItem()">+ Tambah Baris Material</button>
        </div>
        <div class="table-wrap">
          <table id="itemsTable">
            <thead>
              <tr>
                <th>Belanja</th>
                <th>Bagian</th>
                <th>Nama Material &amp; Spek</th>
                <th>Qty Bersih</th>
                <th>Satuan</th>
                <th>Waste %</th>
                <th>Konversi</th>
                <th>Qty Beli</th>
                <th>Satuan Beli</th>
                <th>Harga Satuan (Rp)</th>
                <th class="right">Subtotal</th>
                <th></th>
              </tr>
            </thead>
            <tbody id="itemsBody"></tbody>
          </table>
        </div>

        <div style="display:flex; justify-content:space-between; align-items:center; margin:16px 0 6px; flex-wrap:wrap; gap:8px;">
          <h3>Tenaga Kerja / Borongan (Bisa Campur Harian &amp; Meter Lari / m²)</h3>
          <button type="button" class="btn btn-secondary btn-sm" onclick="addBlankLabor()">+ Tambah Baris Upah / Borongan</button>
        </div>
        <div class="table-wrap">
          <table id="laborTable">
            <thead>
              <tr>
                <th>Keahlian / Paket</th>
                <th>Mode Hitung</th>
                <th>Tugas Spesifik</th>
                <th>Org / Vol</th>
                <th>Hari (Harian)</th>
                <th>Tarif Satuan (Rp)</th>
                <th class="right">Subtotal Upah</th>
                <th></th>
              </tr>
            </thead>
            <tbody id="laborBody"></tbody>
          </table>
        </div>

        <div class="grid" style="margin-top:14px;background:#f8fafc;border:1px solid var(--line);border-radius:8px;padding:12px;">
          <div>
            <label>Skema Pembayaran / Termin (tampil di PDF)</label>
            <input type="text" id="resPaymentTerms" value="DP 30% • Progres 40% • Pelunasan 30%">
          </div>
          <div>
            <label>Asumsi / Tidak Termasuk / Exclude (1 baris per poin)</label>
            <textarea id="resExclusions" style="min-height:54px;" placeholder="Tidak termasuk izin lingkungan/PBG atau pekerjaan tambah di luar gambar"></textarea>
          </div>
        </div>
        <div style="margin-top:16px; display:flex; gap:10px; flex-wrap:wrap;">
          <button type="button" class="btn btn-primary" onclick="saveProject()">Simpan ke Proyek &amp; Daftar Belanja</button>
          <button type="button" class="btn btn-secondary no-print" onclick="window.print()">Cetak Draft</button>
        </div>
      </div>
    </div>
  </section>

  <!-- TAB 2: PROYEK & DAFTAR BELANJA -->
  <section id="tab-projects" class="tab-panel">
    <div class="card">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
        <h2>Daftar Proyek Tersimpan</h2>
        <button class="btn btn-secondary btn-sm" onclick="loadProjects()">Muat Ulang</button>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Judul Proyek</th>
              <th>Jenis</th>
              <th>Volume</th>
              <th class="right">Modal / Satuan</th>
              <th class="right">Grand Total</th>
              <th>Belanja</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody id="projectsListBody"></tbody>
        </table>
      </div>
    </div>

    <div id="projectDetailCard" class="card hidden">
      <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
        <div>
          <h2 id="detailTitle" style="margin-bottom:4px;"></h2>
          <div id="detailMeta" class="muted"></div>
        </div>
        <div class="row-actions no-print">
          <a id="btnPdfRab" class="btn btn-primary btn-sm" target="_blank" href="#">PDF RAB</a><a id="btnPdfBelanja" class="btn btn-secondary btn-sm" target="_blank" href="#">PDF Belanja</a>
          <button class="btn btn-secondary btn-sm" onclick="document.getElementById('projectDetailCard').classList.add('hidden')">Tutup</button>
        </div>
      </div>

      <div id="detailSummary" style="background:#f8fafc; border:1px solid var(--line); border-radius:8px; padding:10px; margin-bottom:12px;"></div>

      <h3>Checklist Daftar Belanja &amp; Realisasi Aktual</h3>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Sudah Beli</th>
              <th>Bagian</th>
              <th>Barang &amp; Spek</th>
              <th>Qty Beli</th>
              <th class="right">Est. Harga</th>
              <th class="right">Est. Subtotal</th>
              <th>Qty Aktual</th>
              <th>Biaya Aktual (Rp)</th>
            </tr>
          </thead>
          <tbody id="detailItemsBody"></tbody>
        </table>
      </div>

      <h3 style="margin-top:16px;">Upah Tukang / Borongan &amp; Realisasi</h3>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Keahlian / Paket</th>
              <th>Mode</th>
              <th>Tugas</th>
              <th>Perhitungan</th>
              <th class="right">Est. Upah</th>
              <th>Biaya Aktual (Rp)</th>
            </tr>
          </thead>
          <tbody id="detailLaborBody"></tbody>
        </table>
      </div>
    </div>
  </section>

  <!-- TAB 3: MASTER HARGA MATERIAL -->
  <section id="tab-materials" class="tab-panel">
    <div class="card">
      <h2>Tambah / Edit Harga Material Lokal</h2>
      <form id="materialForm" class="grid">
        <input type="hidden" id="matId">
        <div><label>Nama Material</label><input type="text" id="matName" required placeholder="Besi Hollow Galvanis 4x4"></div>
        <div>
          <label>Kategori</label>
          <select id="matCat">
            <option value="sipil">Sipil</option>
            <option value="besi_plat">Besi &amp; Plat</option>
            <option value="kayu_triplek">Kayu &amp; Triplek</option>
            <option value="partisi_plafon">Partisi &amp; Plafon</option>
            <option value="sanitasi_plumbing">Sanitasi &amp; Plumbing</option>
            <option value="listrik_mep">Listrik &amp; MEP</option>
            <option value="cat_finishing">Cat &amp; Finishing</option>
            <option value="consumables">Consumables</option>
            <option value="alat_bongkar">Bongkaran &amp; Puing</option>
            <option value="lainnya">Lainnya</option>
          </select>
        </div>
        <div><label>Spek Singkat</label><input type="text" id="matSpec" placeholder="panjang 6m / 122x244cm"></div>
        <div><label>Satuan Hitung</label><input type="text" id="matUsage" value="m"></div>
        <div><label>Satuan Beli Toko</label><input type="text" id="matBuy" value="batang"></div>
        <div><label>Faktor Konversi</label><input type="number" step="0.001" id="matConv" value="6"></div>
        <div><label>Waste Default (%)</label><input type="number" step="0.5" id="matWaste" value="5"></div>
        <div><label>Harga / Satuan Beli (Rp)</label><input type="number" step="100" id="matPrice" required></div>
        <div><label>Catatan Toko / Supplier</label><input type="text" id="matSupplier" placeholder="TB Maju Jaya"></div>
        <div style="display:flex; align-items:flex-end; gap:6px;">
          <button type="submit" class="btn btn-primary">Simpan Material</button>
          <button type="button" class="btn btn-secondary" onclick="resetMatForm()">Reset</button>
        </div>
      </form>
    </div>

    <div class="card">
      <h2>Daftar Master Harga Material</h2>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Nama</th>
              <th>Kategori</th>
              <th>Spek</th>
              <th>Konversi Beli</th>
              <th>Waste</th>
              <th class="right">Harga Beli</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody id="masterMatBody"></tbody>
        </table>
      </div>
    </div>
  </section>

  <!-- TAB 4: MASTER UPAH -->
  <section id="tab-labor" class="tab-panel">
    <div class="card">
      <h2>Tambah / Edit Tarif Tukang</h2>
      <form id="laborForm" class="grid">
        <input type="hidden" id="labId">
        <div><label>Nama Keahlian / Paket</label><input type="text" id="labRole" required placeholder="Tukang Batu"></div>
        <div><label>Tarif Satuan (Rp)</label><input type="number" step="1000" id="labRate" required></div>
        <div><label>Catatan</label><input type="text" id="labNotes" placeholder="Harian / per m' / per m2"></div>
        <div style="display:flex; align-items:flex-end; gap:6px;">
          <button type="submit" class="btn btn-primary">Simpan Tarif</button>
          <button type="button" class="btn btn-secondary" onclick="resetLabForm()">Reset</button>
        </div>
      </form>
    </div>

    <div class="card">
      <h2>Daftar Tarif Tenaga Kerja</h2>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Keahlian / Paket</th>
              <th class="right">Tarif</th>
              <th>Catatan</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody id="masterLabBody"></tbody>
        </table>
      </div>
    </div>
  </section>

  <!-- TAB 5: AKUN & KELOLA USER -->
  <section id="tab-users" class="tab-panel">
    <div class="grid" style="align-items:start;">
      <div class="card">
        <h2>Profil / Kop Surat PDF Usaha</h2>
        <form id="profileForm" class="grid" style="grid-template-columns:1fr;">
          <div><label>Nama Usaha / Kontraktor (tampil di header PDF)</label><input type="text" id="profCompany" placeholder="Contoh: Bengkel Las & Konstruksi Jaya"></div>
          <div><label>No. HP / WhatsApp</label><input type="text" id="profPhone" placeholder="Contoh: 0812-xxxx-xxxx"></div>
          <div><label>Alamat Usaha</label><input type="text" id="profAddr" placeholder="Kota / Kecamatan"></div>
          <div><button type="submit" class="btn btn-primary">Simpan Kop PDF</button></div>
        </form>
      </div>

      <div class="card">
        <h2>Saldo &amp; Top Up Kredit AI (QRIS ShopeePay)</h2>
        <div class="kpi" style="margin-bottom:10px;">
          <span>Saldo Kredit AI Saat Ini</span>
          <strong id="myCreditsBig">0 Kredit</strong>
        </div>
        <form id="topupForm" class="grid" style="grid-template-columns:1fr;">
          <div>
            <label>Pilih Paket Kredit</label>
            <select id="tuPackage">
              <option value="starter">Paket Starter — 10 Kredit AI (Rp 25.000)</option>
              <option value="pro">Paket Pro — 30 Kredit AI (Rp 55.000)</option>
              <option value="bisnis">Paket Bisnis — 80 Kredit AI (Rp 120.000)</option>
            </select>
          </div>
          <div><label>Catatan / No. WA untuk konfirmasi</label><input type="text" id="tuNote" placeholder="Opsional"></div>
          <div><button type="submit" class="btn btn-primary">Buat Order Top Up QRIS</button></div>
        </form>
        <div id="qrisBox" class="hidden" style="margin-top:12px;padding:10px;border:1px solid var(--warn-border);background:var(--warn-bg);border-radius:8px;font-size:12.5px;"></div>
      </div>
    </div>

    <div class="card">
      <h2>Riwayat Order Top Up QRIS</h2>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Kode</th>
              <?php if ($isAdmin): ?><th>User</th><?php endif; ?>
              <th>Paket</th>
              <th class="right">Nominal Transfer</th>
              <th>Status</th>
              <?php if ($isAdmin): ?><th>Aksi Admin</th><?php endif; ?>
            </tr>
          </thead>
          <tbody id="ordersListBody"></tbody>
        </table>
      </div>
    </div>

    <div class="card" style="max-width:520px;">
      <h2>Ganti Password Saya</h2>
      <form id="changePassForm" class="grid" style="grid-template-columns:1fr;">
        <div><label>Password Lama</label><input type="password" id="cpOld" required autocomplete="current-password"></div>
        <div><label>Password Baru (min. 6 karakter)</label><input type="password" id="cpNew" required minlength="6" autocomplete="new-password"></div>
        <div><label>Ulangi Password Baru</label><input type="password" id="cpConfirm" required minlength="6" autocomplete="new-password"></div>
        <div><button type="submit" class="btn btn-primary">Simpan Password Baru</button></div>
      </form>
    </div>

    <?php if ($isAdmin): ?>
    <div class="card">
      <h2>Tambah Akun User Baru (Khusus Admin)</h2>
      <form id="addUserForm" class="grid">
        <div><label>Username (huruf kecil/angka)</label><input type="text" id="nuUsername" required placeholder="budi"></div>
        <div><label>Nama Lengkap</label><input type="text" id="nuName" required placeholder="Budi Santoso"></div>
        <div>
          <label>Role</label>
          <select id="nuRole">
            <option value="user">User (Estimator)</option>
            <option value="admin">Admin (Bisa kelola akun)</option>
          </select>
        </div>
        <div><label>Password Awal (min. 6 karakter)</label><input type="password" id="nuPass" required minlength="6"></div>
        <div><label>Telegram ID (opsional, untuk Mini App)</label><input type="text" id="nuTgId" placeholder="Contoh: 123456789"></div>
        <div style="display:flex;align-items:flex-end;">
          <button type="submit" class="btn btn-primary">Buat Akun</button>
        </div>
      </form>
    </div>

    <div class="card">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
        <h2>Daftar Akun Terdaftar</h2>
        <button type="button" class="btn btn-secondary btn-sm" onclick="loadUsers()">Muat Ulang</button>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Username</th>
              <th>Nama</th>
              <th>Role</th>
              <th>Telegram ID</th>
              <th>Kredit AI</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody id="usersListBody"></tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>
  </section>
</main>

<!-- Modal Custom (pengganti prompt/confirm agar jalan mulus di Telegram Mini App) -->
<div id="uiModal" class="hidden" style="position:fixed;inset:0;background:rgba(15,23,42,0.55);z-index:999;display:flex;align-items:center;justify-content:center;padding:16px;">
  <div style="background:#fff;border-radius:12px;max-width:400px;width:100%;padding:18px;box-shadow:0 20px 50px rgba(0,0,0,0.3);">
    <h3 id="uiModalTitle" style="margin:0 0 6px;font-size:16px;color:#12202c;">Konfirmasi</h3>
    <div id="uiModalDesc" class="muted" style="margin-bottom:12px;"></div>
    <input type="text" id="uiModalInput" class="hidden" style="width:100%;padding:9px 10px;border:1px solid #cbd5e1;border-radius:8px;margin-bottom:14px;font-size:14px;">
    <div style="display:flex;justify-content:flex-end;gap:8px;">
      <button type="button" class="btn btn-secondary btn-sm" id="uiModalCancel">Batal</button>
      <button type="button" class="btn btn-primary btn-sm" id="uiModalOk">Simpan</button>
    </div>
  </div>
</div>

<script>
const rp = n => 'Rp ' + Math.round(Number(n || 0)).toLocaleString('id-ID');
const esc = s => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
const pricingLabels = {
  harian: 'Harian',
  m_lari: "m' (meter lari)",
  m2: 'm²',
  m3: 'm³',
  titik: 'Titik',
  ls: 'LS (borongan)'
};

let currentDraft = {
  image_url: '',
  work_type: 'multi',
  dimensions_input: '',
  user_notes: '',
  technical_explanation: '',
  field_warnings: [],
  components: [],
  labor_plan: []
};

// Navigation Tabs
document.querySelectorAll('nav button').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('nav button').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
    btn.classList.add('active');
    const tab = btn.dataset.tab;
    document.getElementById('tab-' + tab).classList.add('active');
    if (tab === 'projects') loadProjects();
    if (tab === 'materials') loadMasterMaterials();
    if (tab === 'labor') loadMasterLabor();
    if (tab === 'users') { loadBilling(); if (typeof loadUsers === 'function') loadUsers(); }
  });
});

// Image Preview
document.getElementById('imageInput').addEventListener('change', e => {
  const file = e.target.files[0];
  const img = document.getElementById('imagePreview');
  const hint = document.getElementById('uploadHint');
  if (file) {
    img.src = URL.createObjectURL(file);
    img.classList.remove('hidden');
    hint.textContent = file.name;
  }
});

// Analyze Form Submit
document.getElementById('estimateForm').addEventListener('submit', async e => {
  e.preventDefault();
  const btn = document.getElementById('btnAnalyze');
  const status = document.getElementById('analyzeStatus');
  btn.disabled = true;
  status.classList.remove('hidden');

  try {
    collectSurveyJson();
    const fd = new FormData(e.target);
    const res = await fetch('api_analyze.php', { method: 'POST', body: fd });
    const data = await res.json();
    if (!res.ok || data.error) {
      alert(data.error || 'Terjadi kesalahan saat menganalisis.');
      return;
    }
    currentDraft = data;
    renderDraft();
    if (typeof loadBilling === 'function') loadBilling();
  } catch (err) {
    alert('Gagal terhubung ke server: ' + err.message);
  } finally {
    btn.disabled = false;
    status.classList.add('hidden');
  }
});

function renderDraft() {
  document.getElementById('resultSection').classList.remove('hidden');
  document.getElementById('demoBanner').classList.toggle('hidden', !currentDraft.demo_mode);
  document.getElementById('resTitle').value = currentDraft.project_title_suggestion || 'Proyek Baru';
  document.getElementById('resCalendarDays').value = currentDraft.total_calendar_days_estimate || 1;
  document.getElementById('cmpVolume').value = currentDraft.primary_volume_suggestion || 1;
  document.getElementById('cmpUnit').value = currentDraft.primary_unit_suggestion || "m'";
  document.getElementById('resExplanation').textContent = currentDraft.technical_explanation || '-';
  const exs = currentDraft.suggested_exclusions || [];
  if (exs.length) document.getElementById('resExclusions').value = exs.join('\n');

  const warns = currentDraft.field_warnings || [];
  document.getElementById('resWarnings').innerHTML = warns.length
    ? '<strong>Cek di Lokasi:</strong> ' + warns.map(esc).join(' • ')
    : '';
  const qs = currentDraft.missing_info_questions || [];
  document.getElementById('resQuestions').innerHTML = qs.length
    ? '<strong>Info tambahan yang bisa memperjelas:</strong> ' + qs.map(esc).join(' • ')
    : '';

  renderItemsTable();
  renderLaborTable();
  recalcTotals();
}

function calcBuyQty(raw, waste, conv) {
  const needed = Math.max(0, Number(raw || 0)) * (1 + Math.max(0, Number(waste || 0)) / 100);
  const c = Number(conv || 1) > 0 ? Number(conv) : 1;
  return Math.ceil(needed / c);
}

function renderItemsTable() {
  const tbody = document.getElementById('itemsBody');
  tbody.innerHTML = '';
  currentDraft.components.forEach((c, i) => {
    c.buy_qty = calcBuyQty(c.raw_qty, c.waste_percent, c.conversion_factor);
    c.subtotal = c.buy_qty * Number(c.unit_price || 0);
    const tr = document.createElement('tr');
    if (!c.matched && Number(c.unit_price || 0) === 0) tr.className = 'unmatched';
    tr.innerHTML = `
      <td><input type="checkbox" ${c.in_shopping_list ? 'checked' : ''} onchange="currentDraft.components[${i}].in_shopping_list = this.checked ? 1 : 0"></td>
      <td><input type="text" value="${esc(c.section_name)}" style="width:110px" onchange="currentDraft.components[${i}].section_name=this.value"></td>
      <td>
        <input type="text" value="${esc(c.item_name)}" style="width:170px; font-weight:600" onchange="currentDraft.components[${i}].item_name=this.value">
        <div class="muted">${esc(c.spec)} ${c.ai_reason ? '— ' + esc(c.ai_reason) : ''}</div>
        ${!c.matched && Number(c.unit_price||0)===0 ? '<span class="badge badge-warn">Isi harga satuan</span>' : ''}
      </td>
      <td><input type="number" step="0.1" value="${c.raw_qty}" style="width:68px" oninput="updateItem(${i},'raw_qty',this.value)"></td>
      <td><input type="text" value="${esc(c.usage_unit)}" style="width:52px" onchange="currentDraft.components[${i}].usage_unit=this.value"></td>
      <td><input type="number" step="0.5" value="${c.waste_percent}" style="width:58px" oninput="updateItem(${i},'waste_percent',this.value)"></td>
      <td><input type="number" step="0.001" value="${c.conversion_factor}" style="width:62px" oninput="updateItem(${i},'conversion_factor',this.value)"></td>
      <td><strong id="buyQty-${i}">${c.buy_qty}</strong></td>
      <td><input type="text" value="${esc(c.buy_unit)}" style="width:64px" onchange="currentDraft.components[${i}].buy_unit=this.value"></td>
      <td><input type="number" step="100" value="${c.unit_price}" style="width:95px" oninput="updateItem(${i},'unit_price',this.value)"></td>
      <td class="right"><strong id="subItem-${i}">${rp(c.subtotal)}</strong></td>
      <td><button type="button" class="btn btn-danger btn-sm" onclick="removeItem(${i})">×</button></td>
    `;
    tbody.appendChild(tr);
  });
}

function updateItem(i, field, val) {
  const c = currentDraft.components[i];
  c[field] = Number(val || 0);
  c.buy_qty = calcBuyQty(c.raw_qty, c.waste_percent, c.conversion_factor);
  c.subtotal = c.buy_qty * Number(c.unit_price || 0);
  document.getElementById('buyQty-' + i).textContent = c.buy_qty;
  document.getElementById('subItem-' + i).textContent = rp(c.subtotal);
  recalcTotals();
}

function addBlankItem() {
  currentDraft.components.push({
    material_id: null, matched: false, section_name: 'Tambahan',
    item_name: 'Material Baru', spec: '', raw_qty: 1, usage_unit: 'bh',
    waste_percent: 5, conversion_factor: 1, buy_qty: 1, buy_unit: 'bh',
    unit_price: 0, subtotal: 0, ai_reason: '', in_shopping_list: 1
  });
  renderItemsTable();
  recalcTotals();
}

function removeItem(i) {
  currentDraft.components.splice(i, 1);
  renderItemsTable();
  recalcTotals();
}

function calcLaborSubtotal(l) {
  const rate = Number(l.daily_rate || 0);
  if ((l.pricing_type || 'harian') === 'harian') {
    return Number(l.worker_count || 0) * Number(l.estimated_days || 0) * rate;
  }
  return Number(l.volume || 0) * rate;
}

function renderLaborTable() {
  const tbody = document.getElementById('laborBody');
  tbody.innerHTML = '';
  currentDraft.labor_plan.forEach((l, i) => {
    l.pricing_type = l.pricing_type || 'harian';
    l.volume = l.volume || 1;
    l.subtotal = calcLaborSubtotal(l);
    const isHarian = l.pricing_type === 'harian';
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td><input type="text" value="${esc(l.role_name)}" style="width:145px; font-weight:600" onchange="currentDraft.labor_plan[${i}].role_name=this.value"></td>
      <td>
        <select style="width:118px" onchange="changeLaborType(${i}, this.value)">
          ${Object.entries(pricingLabels).map(([k,lbl]) => `<option value="${k}" ${l.pricing_type===k?'selected':''}>${lbl}</option>`).join('')}
        </select>
      </td>
      <td><input type="text" value="${esc(l.task_scope)}" style="width:190px" onchange="currentDraft.labor_plan[${i}].task_scope=this.value"></td>
      <td>
        ${isHarian
          ? `<input type="number" min="1" step="1" value="${l.worker_count}" style="width:68px" title="Jumlah Orang" oninput="updateLabor(${i},'worker_count',this.value)">`
          : `<input type="number" min="0.1" step="0.1" value="${l.volume}" style="width:68px" title="Volume (${esc(l.pricing_type)})" oninput="updateLabor(${i},'volume',this.value)">`
        }
      </td>
      <td>
        ${isHarian
          ? `<input type="number" min="0.5" step="0.5" value="${l.estimated_days}" style="width:68px" oninput="updateLabor(${i},'estimated_days',this.value)">`
          : `<span class="muted">—</span>`
        }
      </td>
      <td><input type="number" step="1000" value="${l.daily_rate}" style="width:105px" oninput="updateLabor(${i},'daily_rate',this.value)"></td>
      <td class="right"><strong id="subLab-${i}">${rp(l.subtotal)}</strong></td>
      <td><button type="button" class="btn btn-danger btn-sm" onclick="removeLabor(${i})">×</button></td>
    `;
    tbody.appendChild(tr);
  });
}

function changeLaborType(i, newType) {
  const l = currentDraft.labor_plan[i];
  l.pricing_type = newType;
  if (newType !== 'harian' && (!l.volume || l.volume <= 1)) {
    l.volume = Number(document.getElementById('cmpVolume').value || 1);
  }
  renderLaborTable();
  recalcTotals();
}

function updateLabor(i, field, val) {
  const l = currentDraft.labor_plan[i];
  l[field] = Number(val || 0);
  l.subtotal = calcLaborSubtotal(l);
  document.getElementById('subLab-' + i).textContent = rp(l.subtotal);
  recalcTotals();
}

function addBlankLabor() {
  currentDraft.labor_plan.push({
    labor_rate_id: null, role_name: 'Borongan Tenaga', pricing_type: 'm_lari',
    volume: Number(document.getElementById('cmpVolume').value || 1),
    worker_count: 1, estimated_days: 1, daily_rate: 150000, subtotal: 0, task_scope: ''
  });
  renderLaborTable();
  recalcTotals();
}

function removeLabor(i) {
  currentDraft.labor_plan.splice(i, 1);
  renderLaborTable();
  recalcTotals();
}

['resOverhead', 'resContingency', 'resPpn', 'cmpVolume', 'cmpUnit', 'cmpMode', 'cmpContractorRate'].forEach(id => {
  document.getElementById(id).addEventListener('input', recalcTotals);
  document.getElementById(id).addEventListener('change', recalcTotals);
});

function recalcTotals() {
  const mat = currentDraft.components.reduce((s, c) => s + Number(c.subtotal || 0), 0);
  const lab = currentDraft.labor_plan.reduce((s, l) => s + Number(l.subtotal || 0), 0);
  const direct = mat + lab;
  const ctgPct = Number(document.getElementById('resContingency').value || 0);
  const ctg = direct * (ctgPct / 100);
  const ovPct = Number(document.getElementById('resOverhead').value || 0);
  const ov = (direct + ctg) * (ovPct / 100);
  const ppnPct = Number(document.getElementById('resPpn').value || 0);
  const ppn = (direct + ctg + ov) * (ppnPct / 100);
  const grand = direct + ctg + ov + ppn;

  document.getElementById('kpiMaterial').textContent = rp(mat);
  document.getElementById('kpiLabor').textContent = rp(lab);
  document.getElementById('kpiOverhead').textContent = rp(ctg + ov + ppn);
  document.getElementById('kpiGrand').textContent = rp(grand);

  const vol = Math.max(0.01, Number(document.getElementById('cmpVolume').value || 1));
  const unit = document.getElementById('cmpUnit').value || "m'";
  const cRate = Number(document.getElementById('cmpContractorRate').value || 0);
  const perUnitGrand = grand / vol;
  const perUnitMat = mat / vol;
  const perUnitLab = lab / vol;

  let html = `
    <span><strong>Modal Material/${esc(unit)}:</strong> ${rp(perUnitMat)}</span>
    <span><strong>Upah/${esc(unit)}:</strong> ${rp(perUnitLab)}</span>
    <span><strong>Total Sendiri/${esc(unit)}:</strong> <strong>${rp(perUnitGrand)}</strong></span>
  `;
  if (cRate > 0) {
    const cTotal = cRate * vol;
    const diff = cTotal - grand;
    const pct = grand > 0 ? (Math.abs(diff) / grand * 100).toFixed(1) : '0';
    if (diff > 0) {
      html += `<span class="badge badge-ok">Kerja sendiri lebih hemat ${rp(diff)} (${pct}%) dibanding tawaran ${rp(cTotal)}</span>`;
    } else if (diff < 0) {
      html += `<span class="badge badge-danger">Borongan luar lebih hemat ${rp(Math.abs(diff))} (${pct}%) — tawaran ${rp(cTotal)}</span>`;
    } else {
      html += `<span class="badge badge-info">Sama persis (${rp(cTotal)})</span>`;
    }
  }
  document.getElementById('cmpOutput').innerHTML = html;
}

async function saveProject() {
  const cRateRaw = document.getElementById('cmpContractorRate').value;
  const payload = {
    action: 'save',
    title: document.getElementById('resTitle').value || 'Proyek Baru',
    work_type: currentDraft.work_type,
    dimensions_input: currentDraft.dimensions_input,
    user_notes: currentDraft.user_notes,
    technical_explanation: currentDraft.technical_explanation,
    field_warnings: currentDraft.field_warnings,
    estimated_days: Number(document.getElementById('resCalendarDays').value || 0),
    overhead_percent: Number(document.getElementById('resOverhead').value || 0),
    contingency_percent: Number(document.getElementById('resContingency').value || 0),
    ppn_percent: Number(document.getElementById('resPpn').value || 0),
    payment_terms: document.getElementById('resPaymentTerms').value,
    exclusions: document.getElementById('resExclusions').value,
    survey_json: currentDraft.survey_json || document.getElementById('surveyJsonInput').value,
    primary_volume: Number(document.getElementById('cmpVolume').value || 1),
    primary_unit: document.getElementById('cmpUnit').value || "m'",
    labor_pricing_mode: document.getElementById('cmpMode').value || 'harian',
    contractor_rate: cRateRaw === '' ? null : Number(cRateRaw),
    image_url: currentDraft.image_url || '',
    components: currentDraft.components,
    labor_plan: currentDraft.labor_plan
  };
  const res = await fetch('api_projects.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify(payload)
  });
  const data = await res.json();
  if (!res.ok || data.error) {
    alert(data.error || 'Gagal menyimpan proyek.');
    return;
  }
  alert('Proyek berhasil disimpan ke daftar proyek & daftar belanja!');
  document.querySelector('nav button[data-tab="projects"]').click();
}

// Projects List & Detail
async function loadProjects() {
  const res = await fetch('api_projects.php?action=list');
  const data = await res.json();
  const tbody = document.getElementById('projectsListBody');
  tbody.innerHTML = '';
  (data.projects || []).forEach(p => {
    const grand = (Number(p.material_total) + Number(p.labor_total)) * (1 + Number(p.overhead_percent || 0) / 100);
    const vol = Number(p.primary_volume || 0);
    const unit = p.primary_unit || "m'";
    const perUnit = vol > 0 ? `${rp(grand / vol)}/${esc(unit)}` : '—';
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td><strong>${esc(p.title)}</strong><div class="muted">${esc(p.dimensions_input || '')}</div></td>
      <td><span class="badge badge-info">${esc(p.work_type)}</span></td>
      <td>${vol > 0 ? `${vol} ${esc(unit)}` : '—'}</td>
      <td class="right">${perUnit}</td>
      <td class="right"><strong>${rp(grand)}</strong></td>
      <td>${p.shop_items_done}/${p.shop_items_total} dibeli</td>
      <td class="row-actions">
        <button class="btn btn-primary btn-sm" onclick="openProject(${p.id})">Buka / Belanja</button>
        <a class="btn btn-secondary btn-sm" target="_blank" href="export_pdf.php?id=${p.id}&mode=rab">PDF</a>
        <button class="btn btn-danger btn-sm" onclick="deleteProject(${p.id})">Hapus</button>
      </td>
    `;
    tbody.appendChild(tr);
  });
  if (!(data.projects || []).length) {
    tbody.innerHTML = '<tr><td colspan="7" class="muted">Belum ada proyek tersimpan. Mulai dari tab Estimator AI.</td></tr>';
  }
}

async function openProject(id) {
  const res = await fetch('api_projects.php?action=detail&id=' + id);
  const data = await res.json();
  if (!res.ok || data.error) { alert(data.error); return; }
  const p = data.project;
  const matSum = data.items.reduce((s, it) => s + Number(it.subtotal_estimate || 0), 0);
  const labSum = data.labor.reduce((s, l) => s + Number(l.subtotal_estimate || 0), 0);
  const grand = (matSum + labSum) * (1 + Number(p.overhead_percent || 0) / 100);
  const vol = Number(p.primary_volume || 0);
  const unit = p.primary_unit || "m'";
  const cRate = Number(p.contractor_rate || 0);

  document.getElementById('projectDetailCard').classList.remove('hidden');
  document.getElementById('detailTitle').textContent = p.title;
  document.getElementById('btnPdfRab').href = 'export_pdf.php?id=' + p.id + '&mode=rab';
  document.getElementById('btnPdfBelanja').href = 'export_pdf.php?id=' + p.id + '&mode=belanja';
  document.getElementById('detailMeta').textContent =
    `Jenis: ${p.work_type} • Skema: ${p.labor_pricing_mode || 'harian'} • Dimensi: ${p.dimensions_input || '-'} • Durasi: ${p.estimated_days} hari`
    + (vol > 0 ? ` • Volume: ${vol} ${unit} (${rp(grand / vol)}/${unit})` : '')
    + (cRate > 0 && vol > 0 ? ` • Tawaran Pemborong: ${rp(cRate)}/${unit} (Total ${rp(cRate * vol)})` : '');
  document.getElementById('detailSummary').innerHTML = `<strong>Penjelasan AI:</strong> ${esc(p.ai_summary || '-')}` +
    (p.ai_warnings ? `<div class="muted" style="margin-top:6px;"><strong>Peringatan:</strong> ${esc(p.ai_warnings)}</div>` : '');

  const iBody = document.getElementById('detailItemsBody');
  iBody.innerHTML = '';
  data.items.forEach(it => {
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td><input type="checkbox" ${it.is_purchased == 1 ? 'checked' : ''} onchange="togglePurchased(${it.id}, this.checked)"></td>
      <td>${esc(it.section_name)}</td>
      <td><strong>${esc(it.item_name)}</strong><div class="muted">${esc(it.spec || '')}</div></td>
      <td><strong>${it.buy_qty} ${esc(it.buy_unit)}</strong></td>
      <td class="right">${rp(it.locked_unit_price)}</td>
      <td class="right">${rp(it.subtotal_estimate)}</td>
      <td><input type="number" step="0.1" value="${it.actual_qty ?? ''}" style="width:70px" onchange="saveActual('item', ${it.id}, this.value, this.closest('tr').querySelector('.act-cost').value)"></td>
      <td><input type="number" step="100" class="act-cost" value="${it.actual_cost ?? ''}" style="width:105px" onchange="saveActual('item', ${it.id}, this.closest('tr').querySelector('input[type=number]').value, this.value)"></td>
    `;
    iBody.appendChild(tr);
  });

  const lBody = document.getElementById('detailLaborBody');
  lBody.innerHTML = '';
  data.labor.forEach(l => {
    const pType = l.pricing_type || 'harian';
    const calcTxt = pType === 'harian'
      ? `${l.worker_count} org × ${l.estimated_days} hari`
      : `${l.volume} ${pricingLabels[pType] || pType}`;
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td><strong>${esc(l.role_name)}</strong></td>
      <td><span class="badge badge-info">${esc(pricingLabels[pType] || pType)}</span></td>
      <td>${esc(l.task_scope || '')}</td>
      <td>${calcTxt}</td>
      <td class="right">${rp(l.subtotal_estimate)}</td>
      <td><input type="number" step="1000" value="${l.actual_cost ?? ''}" style="width:110px" onchange="saveActual('labor', ${l.id}, null, this.value)"></td>
    `;
    lBody.appendChild(tr);
  });

  document.getElementById('projectDetailCard').scrollIntoView({ behavior: 'smooth' });
}

async function togglePurchased(itemId, checked) {
  await fetch('api_projects.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({ action: 'toggle_purchased', item_id: itemId, is_purchased: checked ? 1 : 0 })
  });
}

async function saveActual(type, id, qty, cost) {
  await fetch('api_projects.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({ action: 'update_actual', type, id, actual_qty: qty, actual_cost: cost })
  });
}

async function deleteProject(id) {
  if (!confirm('Hapus proyek ini beserta daftar belanjanya?')) return;
  await fetch('api_projects.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({ action: 'delete', id })
  });
  loadProjects();
}

// Master Materials
async function loadMasterMaterials() {
  const res = await fetch('api_master.php?type=materials');
  const data = await res.json();
  const tbody = document.getElementById('masterMatBody');
  tbody.innerHTML = '';
  (data.items || []).forEach(m => {
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td><strong>${esc(m.name)}</strong><div class="muted">${esc(m.supplier_note || '')}</div></td>
      <td><span class="badge badge-info">${esc(m.category)}</span></td>
      <td>${esc(m.spec || '')}</td>
      <td>1 ${esc(m.buy_unit)} = ${m.conversion_factor} ${esc(m.usage_unit)}</td>
      <td>${m.waste_percent}%</td>
      <td class="right"><strong>${rp(m.unit_price)}</strong></td>
      <td class="row-actions">
        <button class="btn btn-secondary btn-sm" onclick='editMat(${JSON.stringify(m).replace(/'/g,"&#39;")})'>Edit</button>
        <button class="btn btn-danger btn-sm" onclick="delMaster('materials', ${m.id})">Hapus</button>
      </td>
    `;
    tbody.appendChild(tr);
  });
}

function editMat(m) {
  document.getElementById('matId').value = m.id;
  document.getElementById('matName').value = m.name;
  document.getElementById('matCat').value = m.category;
  document.getElementById('matSpec').value = m.spec || '';
  document.getElementById('matUsage').value = m.usage_unit;
  document.getElementById('matBuy').value = m.buy_unit;
  document.getElementById('matConv').value = m.conversion_factor;
  document.getElementById('matWaste').value = m.waste_percent;
  document.getElementById('matPrice').value = m.unit_price;
  document.getElementById('matSupplier').value = m.supplier_note || '';
}
function resetMatForm() {
  document.getElementById('materialForm').reset();
  document.getElementById('matId').value = '';
}
document.getElementById('materialForm').addEventListener('submit', async e => {
  e.preventDefault();
  const payload = {
    type: 'materials',
    action: 'save',
    id: document.getElementById('matId').value || null,
    name: document.getElementById('matName').value,
    category: document.getElementById('matCat').value,
    spec: document.getElementById('matSpec').value,
    usage_unit: document.getElementById('matUsage').value,
    buy_unit: document.getElementById('matBuy').value,
    conversion_factor: document.getElementById('matConv').value,
    waste_percent: document.getElementById('matWaste').value,
    unit_price: document.getElementById('matPrice').value,
    supplier_note: document.getElementById('matSupplier').value
  };
  await fetch('api_master.php', { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify(payload) });
  resetMatForm();
  loadMasterMaterials();
});

// Master Labor
async function loadMasterLabor() {
  const res = await fetch('api_master.php?type=labor');
  const data = await res.json();
  const tbody = document.getElementById('masterLabBody');
  tbody.innerHTML = '';
  (data.items || []).forEach(l => {
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td><strong>${esc(l.role_name)}</strong></td>
      <td class="right"><strong>${rp(l.daily_rate)}</strong></td>
      <td>${esc(l.notes || '')}</td>
      <td class="row-actions">
        <button class="btn btn-secondary btn-sm" onclick='editLab(${JSON.stringify(l).replace(/'/g,"&#39;")})'>Edit</button>
        <button class="btn btn-danger btn-sm" onclick="delMaster('labor', ${l.id})">Hapus</button>
      </td>
    `;
    tbody.appendChild(tr);
  });
}
function editLab(l) {
  document.getElementById('labId').value = l.id;
  document.getElementById('labRole').value = l.role_name;
  document.getElementById('labRate').value = l.daily_rate;
  document.getElementById('labNotes').value = l.notes || '';
}
function resetLabForm() {
  document.getElementById('laborForm').reset();
  document.getElementById('labId').value = '';
}
document.getElementById('laborForm').addEventListener('submit', async e => {
  e.preventDefault();
  const payload = {
    type: 'labor',
    action: 'save',
    id: document.getElementById('labId').value || null,
    role_name: document.getElementById('labRole').value,
    daily_rate: document.getElementById('labRate').value,
    notes: document.getElementById('labNotes').value
  };
  await fetch('api_master.php', { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify(payload) });
  resetLabForm();
  loadMasterLabor();
});

async function delMaster(type, id) {
  if (!confirm('Hapus data master ini?')) return;
  await fetch('api_master.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({ type, action: 'delete', id })
  });
  if (type === 'labor') loadMasterLabor(); else loadMasterMaterials();
}

// === AKUN & KELOLA USER ===
const cpForm = document.getElementById('changePassForm');
if (window.Telegram && window.Telegram.WebApp && window.Telegram.WebApp.initData) { window.Telegram.WebApp.ready(); window.Telegram.WebApp.expand(); }
if (cpForm) {
  cpForm.addEventListener('submit', async e => {
    e.preventDefault();
    const old_password = document.getElementById('cpOld').value;
    const new_password = document.getElementById('cpNew').value;
    const confirmPass = document.getElementById('cpConfirm').value;
    if (new_password !== confirmPass) {
      alert('Konfirmasi password baru tidak sama.');
      return;
    }
    try {
      const res = await fetch('api_users.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ action: 'change_own_password', old_password, new_password })
      });
      const data = await res.json();
      if (!res.ok || data.error) { alert(data.error || 'Gagal mengganti password.'); return; }
      alert(data.message || 'Password berhasil diperbarui.');
      cpForm.reset();
    } catch (err) {
      alert('Gagal terhubung ke server: ' + err.message);
    }
  });
}

const IS_ADMIN = <?= $isAdmin ? 'true' : 'false' ?>;
const CURRENT_USER_ID = <?= (int)($me['id'] ?? 0) ?>;

async function loadUsers() {
  if (!IS_ADMIN) return;
  const tbody = document.getElementById('usersListBody');
  if (!tbody) return;
  try {
    const res = await fetch('api_users.php?action=list&_=' + Date.now(), { cache: 'no-store' });
    const data = await res.json();
    if (!res.ok || data.error) {
      tbody.innerHTML = `<tr><td colspan="5">${esc(data.error || 'Gagal memuat daftar user')}</td></tr>`;
      return;
    }
    tbody.innerHTML = '';
    (data.users || []).forEach(u => {
      const isSelf = Number(u.id) === CURRENT_USER_ID;
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td><strong>${esc(u.username)}</strong>${isSelf ? ' <span class="badge badge-info">Anda</span>' : ''}</td>
        <td>${esc(u.name)}</td>
        <td><span class="badge ${u.role === 'admin' ? 'badge-ok' : 'badge-info'}">${esc(u.role)}</span></td>
        <td>${u.telegram_id ? '<code>' + esc(u.telegram_id) + '</code>' : '<span class="muted">-</span>'}</td>
        <td><strong>${u.ai_credits ?? 0}</strong></td>
        <td>${Number(u.is_active) === 1 ? '<span class="badge badge-ok">Aktif</span>' : '<span class="badge badge-danger">Nonaktif</span>'}</td>
        <td class="row-actions">
          <button type="button" class="btn btn-secondary btn-sm" onclick="adjustCredits(${u.id}, '${esc(u.username)}')">+Kredit</button>
          <button type="button" class="btn btn-secondary btn-sm" onclick="setUserTgId(${u.id}, '${esc(u.username)}', '${esc(u.telegram_id || '')}')">Set TG ID</button>
          <button type="button" class="btn btn-secondary btn-sm" onclick="resetUserPass(${u.id}, '${esc(u.username)}')">Reset Password</button>
          ${!isSelf ? `<button type="button" class="btn btn-secondary btn-sm" onclick="toggleUserActive(${u.id}, ${Number(u.is_active) === 1 ? 0 : 1})">${Number(u.is_active) === 1 ? 'Nonaktifkan' : 'Aktifkan'}</button>` : ''}
          ${!isSelf ? `<button type="button" class="btn btn-danger btn-sm" onclick="deleteUser(${u.id}, '${esc(u.username)}')">Hapus</button>` : ''}
        </td>
      `;
      tbody.appendChild(tr);
    });
  } catch (err) {
    tbody.innerHTML = `<tr><td colspan="5">Error jaringan: ${esc(err.message)}</td></tr>`;
  }
}

const addUserForm = document.getElementById('addUserForm');
if (addUserForm) {
  addUserForm.addEventListener('submit', async e => {
    e.preventDefault();
    const payload = {
      action: 'create',
      username: document.getElementById('nuUsername').value.trim().toLowerCase(),
      name: document.getElementById('nuName').value.trim(),
      role: document.getElementById('nuRole').value,
      password: document.getElementById('nuPass').value,
      telegram_id: document.getElementById('nuTgId') ? document.getElementById('nuTgId').value.trim() : ''
    };
    try {
      const res = await fetch('api_users.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(payload)
      });
      const data = await res.json();
      if (!res.ok || data.error) { alert(data.error || 'Gagal membuat akun.'); return; }
      alert('Akun baru berhasil disimpan ke database!');
      addUserForm.reset();
      await loadUsers();
    } catch (err) {
      alert('Gagal terhubung ke server: ' + err.message);
    }
  });
}

async function resetUserPass(id, username) {
  const new_password = prompt(`Masukkan password baru untuk "${username}" (min. 6 karakter):`);
  if (!new_password) return;
  const res = await fetch('api_users.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({ action: 'reset_password', id, new_password })
  });
  const data = await res.json();
  if (!res.ok || data.error) { alert(data.error || 'Gagal reset password.'); return; }
  alert(`Password untuk "${username}" berhasil direset.`);
}

async function toggleUserActive(id, is_active) {
  const res = await fetch('api_users.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({ action: 'toggle_active', id, is_active })
  });
  const data = await res.json();
  if (!res.ok || data.error) { alert(data.error || 'Gagal mengubah status.'); return; }
  loadUsers();
}

async function deleteUser(id, username) {
  if (!confirm(`Hapus akun "${username}"?`)) return;
  const res = await fetch('api_users.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({ action: 'delete', id })
  });
  const data = await res.json();
  if (!res.ok || data.error) { alert(data.error || 'Gagal menghapus akun.'); return; }
  loadUsers();
}


// === PRA-INPUT SURVEI DINAMIS ===
const SURVEY_TEMPLATES = {
  partisi_plafon: [
    ['panjang_m', 'Panjang (m)', 'number'], ['lebar_m', 'Lebar (m)', 'number'], ['tinggi_m', 'Tinggi (m)', 'number'],
    ['jml_pintu', 'Jml Pintu', 'number'], ['jml_jendela', 'Jml Jendela', 'number'],
    ['sisi', 'Sisi (1 sisi / 2 sisi)', 'text'], ['ada_plafon', 'Ada Plafon? (ya/tidak)', 'text']
  ],
  sipil_baru: [
    ['panjang_m', 'Panjang (m)', 'number'], ['lebar_m', 'Lebar (m)', 'number'], ['tinggi_m', 'Tinggi (m)', 'number'],
    ['jml_pintu', 'Jml Pintu', 'number'], ['jml_jendela', 'Jml Jendela', 'number'], ['lantai', 'Jml Lantai', 'number']
  ],
  wc_sanitasi: [
    ['panjang_m', 'Panjang WC (m)', 'number'], ['lebar_m', 'Lebar WC (m)', 'number'], ['tinggi_m', 'Tinggi Ruang (m)', 'number'],
    ['tinggi_keramik_m', 'Tinggi Keramik Dinding (m)', 'number'], ['kloset', 'Kloset (jongkok/duduk)', 'text'],
    ['waterproofing', 'Waterproofing? (ya/tidak)', 'text']
  ],
  pagar: [
    ['panjang_m_lari', "Panjang (m')", 'number'], ['tinggi_m', 'Tinggi Pagar (m)', 'number'],
    ['model_pagar', 'Model (tetap/dorong/lipat)', 'text'], ['finishing_cat', 'Cat (kuas/spray)', 'text']
  ],
  fabrikasi: [
    ['panjang_cm', 'Panjang (cm)', 'number'], ['lebar_cm', 'Lebar (cm)', 'number'], ['tinggi_cm', 'Tinggi (cm)', 'number'],
    ['beban_kg', 'Est. Beban (kg)', 'number'], ['lokasi', 'Indoor / Outdoor', 'text']
  ],
  bongkaran: [
    ['luas_bongkar_m2', 'Area Bongkar (m²)', 'number'], ['jenis_material', 'Material (bata/beton/plafon)', 'text'],
    ['akses_buang_puing', 'Akses Puing (dekat/jauh/lt atas)', 'text']
  ],
  renovasi: [
    ['panjang_m', 'Panjang (m)', 'number'], ['lebar_m', 'Lebar (m)', 'number'], ['tinggi_m', 'Tinggi (m)', 'number'],
    ['ada_bongkaran', 'Ada Bongkaran? (ya/tidak)', 'text'], ['akses_lokasi', 'Akses (mudah/gang sempit/lt atas)', 'text']
  ],
  mep_listrik: [
    ['jml_titik_lampu', 'Titik Lampu', 'number'], ['jml_stop_kontak', 'Stop Kontak', 'number'],
    ['panjang_kabel_m', 'Est. Jalur Kabel (m)', 'number']
  ],
  multi: [
    ['panjang_m', 'Panjang (m)', 'number'], ['lebar_m', 'Lebar (m)', 'number'], ['tinggi_m', 'Tinggi (m)', 'number'],
    ['jml_pintu_jendela', 'Jml Bukaan Pintu/Jendela', 'number'], ['akses_lokasi', 'Akses Kerja', 'text']
  ]
};

function renderSurveyFields() {
  const wt = document.getElementById('workType').value;
  const wrap = document.getElementById('surveyFields');
  const fields = SURVEY_TEMPLATES[wt] || SURVEY_TEMPLATES.multi;
  wrap.innerHTML = fields.map(([key, label, type]) =>
    `<div><label>${esc(label)}</label><input type="${type}" step="0.1" class="sv-inp" data-key="${esc(key)}" placeholder="-"></div>`
  ).join('');
}
document.getElementById('workType').addEventListener('change', renderSurveyFields);
renderSurveyFields();

function collectSurveyJson() {
  const obj = {};
  document.querySelectorAll('.sv-inp').forEach(el => {
    const v = el.value.trim();
    if (v !== '') obj[el.dataset.key] = v;
  });
  document.querySelectorAll('.hc-chk:checked').forEach(el => {
    obj[el.value] = true;
  });
  document.getElementById('surveyJsonInput').value = JSON.stringify(obj);
}


async function setUserTgId(id, username, current) {
  const val = prompt(`Masukkan Telegram ID numerik untuk "${username}" (kosongkan untuk lepas):`, current);
  if (val === null) return;
  const res = await fetch('api_users.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({ action: 'set_telegram_id', id, telegram_id: val.trim() })
  });
  const data = await res.json();
  if (!res.ok || data.error) { alert(data.error || 'Gagal menyimpan Telegram ID.'); return; }
  loadUsers();
}


// === SAAS BILLING, KREDIT & QRIS TOP UP ===
async function loadBilling() {
  try {
    const res = await fetch('api_billing.php?action=me&_=' + Date.now(), { cache: 'no-store' });
    const data = await res.json();
    if (!res.ok || !data.user) return;
    const u = data.user;
    const credTxt = (u.role === 'admin') ? '∞ Admin' : (u.ai_credits + ' Kredit');
    const hdr = document.getElementById('headerCredits');
    if (hdr) hdr.textContent = credTxt;
    const big = document.getElementById('myCreditsBig');
    if (big) big.textContent = credTxt;
    if (document.getElementById('profCompany')) document.getElementById('profCompany').value = u.company_name || '';
    if (document.getElementById('profPhone')) document.getElementById('profPhone').value = u.company_phone || '';
    if (document.getElementById('profAddr')) document.getElementById('profAddr').value = u.company_address || '';

    const ob = document.getElementById('ordersListBody');
    if (ob) {
      ob.innerHTML = '';
      (data.orders || []).forEach(o => {
        const badgeCls = o.status === 'paid' ? 'badge-ok' : (o.status === 'rejected' ? 'badge-danger' : 'badge-warn');
        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td><code>${esc(o.order_code)}</code></td>
          ${IS_ADMIN ? `<td>${esc(o.username || '')}</td>` : ''}
          <td>${esc(o.package_name)}</td>
          <td class="right"><strong>${rp(o.total_amount)}</strong></td>
          <td><span class="badge ${badgeCls}">${esc(o.status)}</span></td>
          ${IS_ADMIN ? `<td class="row-actions">${o.status === 'pending'
            ? `<button type="button" class="btn btn-primary btn-sm" onclick="approveTopup(${o.id})">Approve</button>
               <button type="button" class="btn btn-danger btn-sm" onclick="rejectTopup(${o.id})">Tolak</button>`
            : '<span class="muted">Selesai</span>'}</td>` : ''}
        `;
        ob.appendChild(tr);
      });
      if (!(data.orders || []).length) {
        ob.innerHTML = `<tr><td colspan="${IS_ADMIN ? 6 : 4}" class="muted">Belum ada order top up.</td></tr>`;
      }
    }
    window._qrisUrl = data.qris_url || '';
  } catch (e) {}
}

const pf = document.getElementById('profileForm');
if (pf) {
  pf.addEventListener('submit', async e => {
    e.preventDefault();
    const res = await fetch('api_billing.php', {
      method: 'POST', headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({
        action: 'save_profile',
        company_name: document.getElementById('profCompany').value.trim(),
        company_phone: document.getElementById('profPhone').value.trim(),
        company_address: document.getElementById('profAddr').value.trim()
      })
    });
    const data = await res.json();
    alert(data.message || data.error || 'Selesai');
  });
}

const tf = document.getElementById('topupForm');
if (tf) {
  tf.addEventListener('submit', async e => {
    e.preventDefault();
    const res = await fetch('api_billing.php', {
      method: 'POST', headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({
        action: 'create_topup',
        package: document.getElementById('tuPackage').value,
        note: document.getElementById('tuNote').value.trim()
      })
    });
    const data = await res.json();
    if (!res.ok || data.error) { alert(data.error || 'Gagal membuat order.'); return; }
    const o = data.order;
    const box = document.getElementById('qrisBox');
    box.classList.remove('hidden');
    box.innerHTML = `
      <div><strong>Order ${esc(o.order_code)} dibuat!</strong></div>
      <div>Transfer tepat sebesar <strong style="font-size:15px;">${rp(o.total_amount)}</strong> (termasuk kode unik ${o.unique_code}) ke QRIS ShopeePay di bawah:</div>
      ${window._qrisUrl
        ? `<div style="margin:8px 0;text-align:center;"><img src="${esc(window._qrisUrl)}" style="max-width:220px;border-radius:8px;border:1px solid #cbd5e1;" alt="QRIS"></div>`
        : `<div class="muted" style="margin:6px 0;"><em>Admin belum mengunggah gambar <code>uploads/qris.png</code>.</em></div>`}
      <div>Setelah bayar, hubungi admin dengan menyebutkan kode <strong>${esc(o.order_code)}</strong> agar kredit <strong>+${o.credits}</strong> langsung diaktifkan.</div>
    `;
    loadBilling();
  });
}

async function approveTopup(order_id) {
  if (!confirm('Setujui order ini dan tambahkan kredit ke user?')) return;
  const res = await fetch('api_billing.php', {
    method: 'POST', headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({ action: 'approve_topup', order_id })
  });
  const data = await res.json();
  if (!res.ok || data.error) { alert(data.error || 'Gagal approve.'); return; }
  loadBilling();
  if (typeof loadUsers === 'function') loadUsers();
}

async function rejectTopup(order_id) {
  if (!confirm('Tolak order ini?')) return;
  await fetch('api_billing.php', {
    method: 'POST', headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({ action: 'reject_topup', order_id })
  });
  loadBilling();
}

async function adjustCredits(user_id, username) {
  const val = prompt(`Tambah/kurang kredit untuk "${username}" (contoh: 10 atau -2):`, '10');
  if (val === null || val.trim() === '') return;
  const delta = parseInt(val, 10);
  if (isNaN(delta) || delta === 0) return;
  const res = await fetch('api_billing.php', {
    method: 'POST', headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({ action: 'adjust_credits', user_id, delta, reason: 'Manual admin' })
  });
  const data = await res.json();
  if (!res.ok || data.error) { alert(data.error || 'Gagal update kredit.'); return; }
  loadUsers();
  loadBilling();
}

loadBilling();


// === CUSTOM MODAL (kompatibel Telegram Mini App WebView) ===
function openInputModal(title, desc, defaultVal, okText, isPassword) {
  return new Promise(resolve => {
    const m = document.getElementById('uiModal');
    const inp = document.getElementById('uiModalInput');
    document.getElementById('uiModalTitle').textContent = title;
    document.getElementById('uiModalDesc').textContent = desc || '';
    document.getElementById('uiModalOk').textContent = okText || 'Simpan';
    inp.classList.remove('hidden');
    inp.type = isPassword ? 'password' : 'text';
    inp.value = defaultVal ?? '';
    m.classList.remove('hidden');
    setTimeout(() => inp.focus(), 50);

    const done = val => {
      m.classList.add('hidden');
      okBtn.onclick = null; cancelBtn.onclick = null; inp.onkeydown = null;
      resolve(val);
    };
    const okBtn = document.getElementById('uiModalOk');
    const cancelBtn = document.getElementById('uiModalCancel');
    okBtn.onclick = () => done(inp.value);
    cancelBtn.onclick = () => done(null);
    inp.onkeydown = e => { if (e.key === 'Enter') done(inp.value); if (e.key === 'Escape') done(null); };
  });
}

function openConfirmModal(title, desc, okText) {
  return new Promise(resolve => {
    const m = document.getElementById('uiModal');
    const inp = document.getElementById('uiModalInput');
    document.getElementById('uiModalTitle').textContent = title;
    document.getElementById('uiModalDesc').textContent = desc || '';
    document.getElementById('uiModalOk').textContent = okText || 'Ya, Lanjut';
    inp.classList.add('hidden');
    m.classList.remove('hidden');

    const done = val => {
      m.classList.add('hidden');
      okBtn.onclick = null; cancelBtn.onclick = null;
      resolve(val);
    };
    const okBtn = document.getElementById('uiModalOk');
    const cancelBtn = document.getElementById('uiModalCancel');
    okBtn.onclick = () => done(true);
    cancelBtn.onclick = () => done(false);
  });
}

// Override user action handlers with modal (no native prompt/confirm)
window.adjustCredits = async function(user_id, username) {
  const val = await openInputModal('Tambah / Kurang Kredit', `User: ${username} (contoh: 10 atau -2)`, '10', 'Simpan', false);
  if (val === null || val.trim() === '') return;
  const delta = parseInt(val, 10);
  if (isNaN(delta) || delta === 0) return;
  const res = await fetch('api_billing.php', {
    method: 'POST', headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({ action: 'adjust_credits', user_id, delta, reason: 'Manual admin' })
  });
  const data = await res.json();
  if (!res.ok || data.error) { openConfirmModal('Gagal', data.error || 'Gagal update kredit.', 'Tutup'); return; }
  loadUsers(); loadBilling();
};

window.setUserTgId = async function(id, username, current) {
  const val = await openInputModal('Set Telegram ID', `Masukkan Telegram ID numerik untuk "${username}" (kosongkan untuk lepas):`, current || '', 'Simpan', false);
  if (val === null) return;
  const res = await fetch('api_users.php', {
    method: 'POST', headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({ action: 'set_telegram_id', id, telegram_id: val.trim() })
  });
  const data = await res.json();
  if (!res.ok || data.error) { openConfirmModal('Gagal', data.error || 'Gagal menyimpan Telegram ID.', 'Tutup'); return; }
  loadUsers();
};

window.resetUserPass = async function(id, username) {
  const new_password = await openInputModal('Reset Password', `Password baru untuk "${username}" (min. 6 karakter):`, '', 'Simpan', true);
  if (!new_password) return;
  const res = await fetch('api_users.php', {
    method: 'POST', headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({ action: 'reset_password', id, new_password })
  });
  const data = await res.json();
  if (!res.ok || data.error) { openConfirmModal('Gagal', data.error || 'Gagal reset password.', 'Tutup'); return; }
  openConfirmModal('Berhasil', `Password untuk "${username}" berhasil direset.`, 'OK');
};

window.deleteUser = async function(id, username) {
  const ok = await openConfirmModal('Hapus Akun', `Yakin ingin menghapus akun "${username}"?`, 'Hapus');
  if (!ok) return;
  const res = await fetch('api_users.php', {
    method: 'POST', headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({ action: 'delete', id })
  });
  const data = await res.json();
  if (!res.ok || data.error) { openConfirmModal('Gagal', data.error || 'Gagal menghapus akun.', 'Tutup'); return; }
  loadUsers();
};
</script>


</body>
</html>
