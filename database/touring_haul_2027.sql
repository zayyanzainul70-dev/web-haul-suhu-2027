-- ==========================================================
-- TOURING HAUL SUNANUL HUDA 2027
-- Database tahap 1 | MySQL 8.0+
-- ==========================================================

CREATE DATABASE IF NOT EXISTS touring_haul_2027
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE touring_haul_2027;

-- Akun admin/panitia. Password disimpan sebagai hash dari PHP.
CREATE TABLE users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('super_admin','admin_registrasi','petugas_checkin','koordinator') NOT NULL DEFAULT 'admin_registrasi',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Rombongan/komunitas/daerah peserta.
CREATE TABLE groups (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  group_name VARCHAR(150) NOT NULL,
  origin_area VARCHAR(150) NULL,
  coordinator_name VARCHAR(120) NULL,
  coordinator_phone VARCHAR(25) NULL,
  whatsapp_invite_url VARCHAR(500) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Satu baris untuk satu orang peserta.
CREATE TABLE participants (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  group_id BIGINT UNSIGNED NULL,
  full_name VARCHAR(150) NOT NULL,
  phone VARCHAR(25) NOT NULL,
  email VARCHAR(190) NULL,
  address TEXT NULL,
  origin_area VARCHAR(150) NULL,
  emergency_contact_name VARCHAR(120) NULL,
  emergency_contact_phone VARCHAR(25) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_participants_group FOREIGN KEY (group_id) REFERENCES groups(id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  INDEX idx_participants_name (full_name),
  INDEX idx_participants_phone (phone)
) ENGINE=InnoDB;

-- Pendaftaran. Satu peserta hanya boleh memiliki satu registrasi aktif/utama.
CREATE TABLE registrations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  participant_id BIGINT UNSIGNED NOT NULL,
  registration_code VARCHAR(30) NOT NULL UNIQUE,
  status ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  registered_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  verified_by BIGINT UNSIGNED NULL,
  verified_at DATETIME NULL,
  admin_note TEXT NULL,
  CONSTRAINT uq_registration_participant UNIQUE (participant_id),
  CONSTRAINT fk_registrations_participant FOREIGN KEY (participant_id) REFERENCES participants(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_registrations_verifier FOREIGN KEY (verified_by) REFERENCES users(id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  INDEX idx_registrations_status (status)
) ENGINE=InnoDB;

-- Kendaraan terkait registrasi; dapat lebih dari satu jika kebijakan panitia mengizinkan.
CREATE TABLE vehicles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  registration_id BIGINT UNSIGNED NOT NULL,
  vehicle_type VARCHAR(60) NOT NULL DEFAULT 'Sepeda motor',
  brand_model VARCHAR(100) NULL,
  plate_number VARCHAR(20) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_vehicles_registration FOREIGN KEY (registration_id) REFERENCES registrations(id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  INDEX idx_vehicles_plate (plate_number)
) ENGINE=InnoDB;

-- Token QR acak, bukan data pribadi peserta.
CREATE TABLE qr_tickets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  registration_id BIGINT UNSIGNED NOT NULL UNIQUE,
  token_hash CHAR(64) NOT NULL UNIQUE,
  status ENUM('active','used','revoked') NOT NULL DEFAULT 'active',
  issued_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_qr_registration FOREIGN KEY (registration_id) REFERENCES registrations(id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- Riwayat check-in. UNIQUE qr_ticket_id mencegah check-in utama ganda.
CREATE TABLE check_ins (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  qr_ticket_id BIGINT UNSIGNED NOT NULL UNIQUE,
  checked_by BIGINT UNSIGNED NULL,
  checkpoint VARCHAR(120) NOT NULL DEFAULT 'Pintu masuk',
  checked_in_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_checkins_ticket FOREIGN KEY (qr_ticket_id) REFERENCES qr_tickets(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_checkins_user FOREIGN KEY (checked_by) REFERENCES users(id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  INDEX idx_checkins_time (checked_in_at)
) ENGINE=InnoDB;

CREATE TABLE schedules (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  description TEXT NULL,
  start_time DATETIME NOT NULL,
  end_time DATETIME NULL,
  location VARCHAR(180) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_published TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_schedules_time (start_time, sort_order)
) ENGINE=InnoDB;

CREATE TABLE route_points (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  point_name VARCHAR(160) NOT NULL,
  description TEXT NULL,
  latitude DECIMAL(10,7) NULL,
  longitude DECIMAL(10,7) NULL,
  sequence_number INT NOT NULL,
  maps_url VARCHAR(500) NULL,
  is_published TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_route_sequence (sequence_number)
) ENGINE=InnoDB;

CREATE TABLE activity_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NULL,
  action VARCHAR(100) NOT NULL,
  description TEXT NULL,
  ip_address VARCHAR(45) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_logs_user FOREIGN KEY (user_id) REFERENCES users(id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  INDEX idx_logs_created (created_at)
) ENGINE=InnoDB;

-- Data awal jadwal/rute sengaja belum diisi karena menunggu keputusan panitia.
-- Jangan masukkan data peserta asli sebelum akses hosting dan keamanan siap.
