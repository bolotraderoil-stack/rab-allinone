CREATE DATABASE IF NOT EXISTS rab_allinone
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE rab_allinone;

CREATE TABLE IF NOT EXISTS materials (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) UNIQUE,
  name VARCHAR(150) NOT NULL,
  category ENUM('sipil','besi_plat','kayu_triplek','partisi_plafon','sanitasi_plumbing','listrik_mep','cat_finishing','consumables','alat_bongkar','lainnya') NOT NULL DEFAULT 'lainnya',
  spec VARCHAR(120) DEFAULT NULL,
  usage_unit VARCHAR(30) NOT NULL DEFAULT 'bh',
  buy_unit VARCHAR(30) NOT NULL DEFAULT 'bh',
  conversion_factor DECIMAL(10,3) NOT NULL DEFAULT 1.000,
  waste_percent DECIMAL(5,2) NOT NULL DEFAULT 5.00,
  unit_price DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  supplier_note VARCHAR(150) DEFAULT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS labor_rates (
  id INT AUTO_INCREMENT PRIMARY KEY,
  role_name VARCHAR(80) NOT NULL UNIQUE,
  daily_rate DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  unit_type ENUM('harian','m2','m3','titik','ls') NOT NULL DEFAULT 'harian',
  notes VARCHAR(150) DEFAULT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS projects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(180) NOT NULL,
  work_type ENUM('fabrikasi','sipil_baru','renovasi','bongkaran','partisi_plafon','wc_sanitasi','pagar','mep_listrik','multi') NOT NULL DEFAULT 'multi',
  dimensions_input VARCHAR(255) DEFAULT NULL,
  user_notes TEXT,
  ai_summary TEXT,
  ai_warnings TEXT,
  estimated_days DECIMAL(5,1) DEFAULT 0.0,
  overhead_percent DECIMAL(5,2) DEFAULT 0.00,
  primary_volume DECIMAL(12,2) DEFAULT NULL,
  primary_unit VARCHAR(20) DEFAULT 'm''',
  contractor_rate DECIMAL(14,2) DEFAULT NULL,
  labor_pricing_mode ENUM('harian','borongan_tenaga','borongan_plus') DEFAULT 'harian',
  survey_json TEXT DEFAULT NULL,
  contingency_percent DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  ppn_percent DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  payment_terms VARCHAR(255) DEFAULT 'DP 30% • Progres 40% • Pelunasan 30%',
  exclusions TEXT DEFAULT NULL,
  status ENUM('draft','disetujui','berjalan','selesai') DEFAULT 'draft',
  locked_at DATETIME DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS project_attachments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  description VARCHAR(150) DEFAULT NULL,
  FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS project_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  material_id INT DEFAULT NULL,
  section_name VARCHAR(100) NOT NULL DEFAULT 'Umum',
  item_name VARCHAR(150) NOT NULL,
  spec VARCHAR(120) DEFAULT NULL,
  raw_qty DECIMAL(12,3) NOT NULL DEFAULT 1.000,
  usage_unit VARCHAR(30) NOT NULL DEFAULT 'bh',
  waste_percent DECIMAL(5,2) NOT NULL DEFAULT 5.00,
  conversion_factor DECIMAL(10,3) NOT NULL DEFAULT 1.000,
  buy_qty DECIMAL(12,2) NOT NULL DEFAULT 1.00,
  buy_unit VARCHAR(30) NOT NULL DEFAULT 'bh',
  locked_unit_price DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  subtotal_estimate DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  actual_qty DECIMAL(12,2) DEFAULT NULL,
  actual_cost DECIMAL(14,2) DEFAULT NULL,
  ai_reason VARCHAR(255) DEFAULT NULL,
  in_shopping_list TINYINT(1) DEFAULT 1,
  is_purchased TINYINT(1) DEFAULT 0,
  FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
  FOREIGN KEY (material_id) REFERENCES materials(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS project_labor (
  id INT AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  labor_rate_id INT DEFAULT NULL,
  role_name VARCHAR(80) NOT NULL,
  pricing_type ENUM('harian','m_lari','m2','m3','titik','ls') DEFAULT 'harian',
  volume DECIMAL(12,2) DEFAULT 1.00,
  worker_count INT NOT NULL DEFAULT 1,
  estimated_days DECIMAL(5,1) NOT NULL DEFAULT 1.0,
  daily_rate DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  subtotal_estimate DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  actual_cost DECIMAL(14,2) DEFAULT NULL,
  task_scope VARCHAR(255) DEFAULT NULL,
  FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
  FOREIGN KEY (labor_rate_id) REFERENCES labor_rates(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO labor_rates (role_name, daily_rate, unit_type, notes) VALUES
('Tukang Batu', 150000, 'harian', 'Pasangan, plester, aci, keramik'),
('Kenek / Pekerja', 110000, 'harian', 'Bantu aduk, angkut material, bongkaran'),
('Tukang Las / Besi', 165000, 'harian', 'Rangka hollow, pagar, fabrikasi'),
('Tukang Gypsum / Plafon', 160000, 'harian', 'Partisi drywall, plafon hollow/PVC'),
('Tukang Kayu / Finishing', 160000, 'harian', 'Multiplek, HPL, kusen, meja'),
('Tukang Plumbing / WC', 160000, 'harian', 'Pipa air bersih/kotor, sanitasi'),
('Tukang Listrik', 170000, 'harian', 'Instalasi kabel, stop kontak, lampu'),
('Tukang Cat', 145000, 'harian', 'Cat tembok, cat besi, dempul'),
('Tenaga Bongkaran', 125000, 'harian', 'Bongkar dinding/plafon & karung puing');

INSERT IGNORE INTO materials (code, name, category, spec, usage_unit, buy_unit, conversion_factor, waste_percent, unit_price, supplier_note) VALUES
('BSI-H4040', 'Besi Hollow Galvanis 4x4', 'besi_plat', '40x40x1.2mm panjang 6m', 'm', 'batang', 6.000, 8.00, 145000, 'Toko besi lokal'),
('BSI-H2040', 'Besi Hollow Galvanis 2x4', 'besi_plat', '20x40x1.2mm panjang 6m', 'm', 'batang', 6.000, 8.00, 95000, 'Toko besi lokal'),
('BSI-PL12', 'Plat Besi / Galvanis 1.2mm', 'besi_plat', '122x244cm tebal 1.2mm', 'm2', 'lembar', 2.976, 10.00, 385000, 'Supplier plat'),
('KYU-MLP18', 'Multiplek / Plywood 18mm', 'kayu_triplek', '122x244cm tebal 18mm', 'm2', 'lembar', 2.976, 10.00, 245000, 'Toko kayu'),
('KYU-HPL', 'Pelapis HPL', 'cat_finishing', '122x244cm standar', 'm2', 'lembar', 2.976, 10.00, 155000, 'Toko interior'),
('SIP-SMN40', 'Semen Portland 40kg', 'sipil', '40kg/sak', 'sak', 'sak', 1.000, 5.00, 56000, 'TB lokal'),
('SIP-PSR', 'Pasir Pasang / Cor', 'sipil', 'm3', 'm3', 'm3', 1.000, 10.00, 280000, 'TB lokal'),
('SIP-HEB10', 'Bata Ringan / Hebel 10cm', 'sipil', '60x20x10cm', 'm3', 'm3', 1.000, 5.00, 650000, 'TB lokal'),
('PLF-GYP9', 'Papan Gypsum 9mm', 'partisi_plafon', '120x240cm', 'm2', 'lembar', 2.880, 8.00, 62000, 'Toko plafon'),
('PLF-HLW4', 'Hollow Plafon Galvalum 4x4', 'partisi_plafon', 'panjang 4m', 'm', 'batang', 4.000, 8.00, 24000, 'Toko plafon'),
('PLF-HLW2', 'Hollow Plafon Galvalum 2x4', 'partisi_plafon', 'panjang 4m', 'm', 'batang', 4.000, 8.00, 18000, 'Toko plafon'),
('PLF-GRC6', 'Papan GRC / Kalsiboard 6mm', 'partisi_plafon', '122x244cm', 'm2', 'lembar', 2.976, 8.00, 92000, 'TB lokal'),
('SAN-KLS', 'Kloset Jongkok / Duduk Standar', 'sanitasi_plumbing', 'Set standar', 'set', 'set', 1.000, 0.00, 450000, 'TB lokal'),
('SAN-FD', 'Floor Drain Stainless', 'sanitasi_plumbing', '4 inch', 'bh', 'bh', 1.000, 0.00, 45000, 'TB lokal'),
('SAN-PVC3', 'Pipa PVC 3 inch AW', 'sanitasi_plumbing', 'panjang 4m', 'm', 'batang', 4.000, 5.00, 115000, 'TB lokal'),
('SAN-PVC05', 'Pipa PVC 1/2 inch AW', 'sanitasi_plumbing', 'panjang 4m', 'm', 'batang', 4.000, 5.00, 28000, 'TB lokal'),
('SAN-WP', 'Cat Waterproofing', 'cat_finishing', 'kemasan 4kg', 'kg', 'galon', 4.000, 5.00, 195000, 'TB lokal'),
('CAT-TM5', 'Cat Tembok Interior 5kg', 'cat_finishing', 'pail/galon 5kg', 'kg', 'galon', 5.000, 5.00, 155000, 'Toko cat'),
('CAT-BS1', 'Cat Besi / Anti Karat 1L', 'cat_finishing', 'kaleng 1 liter', 'liter', 'kaleng', 1.000, 5.00, 72000, 'Toko cat'),
('CNS-KWL', 'Kawat Las 2.6mm', 'consumables', 'pack 2kg', 'kg', 'pack', 2.000, 5.00, 75000, 'Toko teknik'),
('CNS-MGR', 'Mata Gerinda Potong 4 inch', 'consumables', 'pcs', 'bh', 'bh', 1.000, 5.00, 8000, 'Toko teknik'),
('CNS-SKR', 'Sekrup Gypsum / Roofing', 'consumables', 'dus isi ~500 pcs', 'dus', 'dus', 1.000, 5.00, 45000, 'Toko plafon'),
('BNG-KRG', 'Karung Puing', 'alat_bongkar', 'karung ukuran 50kg', 'bh', 'bh', 1.000, 10.00, 3500, 'TB lokal'),
('BNG-ANG', 'Jasa Buang Puing', 'alat_bongkar', '1 rit / pick up', 'rit', 'rit', 1.000, 0.00, 250000, 'Lokal');

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(60) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL,
  role ENUM('admin','user') NOT NULL DEFAULT 'admin',
  password_hash VARCHAR(255) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  telegram_id BIGINT DEFAULT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
