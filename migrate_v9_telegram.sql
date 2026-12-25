-- MySQL 8 compatible migration (v9): tambah kolom telegram_id pada tabel users
-- Jalankan SEKALI di VPS (tanpa menghapus data yang sudah ada)
USE rab_allinone;

ALTER TABLE users
  ADD COLUMN telegram_id BIGINT DEFAULT NULL UNIQUE;
