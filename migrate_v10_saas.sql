-- MySQL 8 compatible migration (v10): Fondasi SaaS (isolasi user_id, kredit AI, kop PDF, QRIS Top Up)
-- Jalankan SEKALI di VPS (tanpa menghapus data yang sudah ada)
USE rab_allinone;

ALTER TABLE users
  ADD COLUMN ai_credits INT NOT NULL DEFAULT 3,
  ADD COLUMN company_name VARCHAR(150) DEFAULT NULL,
  ADD COLUMN company_phone VARCHAR(50) DEFAULT NULL,
  ADD COLUMN company_address VARCHAR(255) DEFAULT NULL;

ALTER TABLE projects
  ADD COLUMN user_id INT DEFAULT NULL;

-- Assign proyek lama ke user admin pertama agar tidak hilang
UPDATE projects SET user_id = (SELECT id FROM users ORDER BY id ASC LIMIT 1) WHERE user_id IS NULL;
UPDATE users SET ai_credits = 100 WHERE role = 'admin';

CREATE TABLE IF NOT EXISTS topup_orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_code VARCHAR(40) NOT NULL UNIQUE,
  user_id INT NOT NULL,
  package_name VARCHAR(80) NOT NULL,
  credits INT NOT NULL,
  base_amount DECIMAL(12,2) NOT NULL,
  unique_code INT NOT NULL,
  total_amount DECIMAL(12,2) NOT NULL,
  status ENUM('pending','paid','rejected') NOT NULL DEFAULT 'pending',
  note VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  approved_at DATETIME DEFAULT NULL,
  approved_by INT DEFAULT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS credit_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  delta INT NOT NULL,
  balance_after INT NOT NULL,
  reason VARCHAR(150) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
