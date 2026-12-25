-- MySQL 8 compatible migration (v7): Pra-Input Survei, Contingency, PPN, Termin & Asumsi
-- Jalankan SEKALI di VPS (tanpa menghapus data yang sudah ada)
USE rab_allinone;

ALTER TABLE projects
  ADD COLUMN survey_json TEXT DEFAULT NULL,
  ADD COLUMN contingency_percent DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  ADD COLUMN ppn_percent DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  ADD COLUMN payment_terms VARCHAR(255) DEFAULT 'DP 30% • Progres 40% • Pelunasan 30%',
  ADD COLUMN exclusions TEXT DEFAULT NULL;
