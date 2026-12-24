-- Jalankan file ini SEKALI pada database rab_allinone yang sudah ada
-- (aman: tidak menghapus data proyek atau master harga yang sudah tersimpan)
USE rab_allinone;

ALTER TABLE projects
  ADD COLUMN IF NOT EXISTS primary_volume DECIMAL(12,2) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS primary_unit VARCHAR(20) DEFAULT 'm''',
  ADD COLUMN IF NOT EXISTS contractor_rate DECIMAL(14,2) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS labor_pricing_mode ENUM('harian','borongan_tenaga','borongan_plus') DEFAULT 'harian';

ALTER TABLE project_labor
  ADD COLUMN IF NOT EXISTS pricing_type ENUM('harian','m_lari','m2','m3','titik','ls') DEFAULT 'harian',
  ADD COLUMN IF NOT EXISTS volume DECIMAL(12,2) DEFAULT 1.00;
