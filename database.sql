-- TapHadir - skema database (MySQL / MariaDB, Laragon)
-- Cara pakai: jalankan `php setup.php` (membuat database, tabel, dan data contoh),
-- atau impor file ini lewat HeidiSQL / phpMyAdmin.

CREATE DATABASE IF NOT EXISTS taphadir CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE taphadir;

CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(120) NOT NULL,
  email         VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('admin','wali','kiosk') NOT NULL DEFAULT 'wali',
  active        TINYINT(1) NOT NULL DEFAULT 1,
  created_at    DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS classes (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name      VARCHAR(60) NOT NULL UNIQUE,
  semester  VARCHAR(40) NOT NULL DEFAULT '',
  wali_id   INT UNSIGNED NULL,
  CONSTRAINT fk_class_wali FOREIGN KEY (wali_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS students (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nim       VARCHAR(30) NOT NULL UNIQUE,
  name      VARCHAR(120) NOT NULL,
  email     VARCHAR(150) NOT NULL DEFAULT '',
  class_id  INT UNSIGNED NOT NULL,
  active    TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT fk_student_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE RESTRICT,
  INDEX idx_student_class (class_id)
) ENGINE=InnoDB;

-- UID disimpan huruf besar tanpa pemisah. UID adalah pengenal, bukan rahasia.
CREATE TABLE IF NOT EXISTS cards (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  uid           VARCHAR(40) NOT NULL UNIQUE,
  student_id    INT UNSIGNED NOT NULL,
  active        TINYINT(1) NOT NULL DEFAULT 1,
  registered_at DATETIME NOT NULL,
  CONSTRAINT fk_card_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  INDEX idx_card_student (student_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS class_sessions (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  class_id    INT UNSIGNED NOT NULL,
  course      VARCHAR(120) NOT NULL,
  meeting_no  INT UNSIGNED NOT NULL,
  session_date DATE NOT NULL,
  start_time  TIME NOT NULL,
  end_time    TIME NOT NULL,
  status      ENUM('draft','active','closed') NOT NULL DEFAULT 'draft',
  created_by  INT UNSIGNED NULL,
  CONSTRAINT fk_sess_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
  INDEX idx_sess_date (session_date),
  INDEX idx_sess_class_course (class_id, course)
) ENGINE=InnoDB;

-- Satu mahasiswa hanya boleh tercatat sekali per sesi (UNIQUE) -> tidak ada presensi ganda.
CREATE TABLE IF NOT EXISTS attendances (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  session_id  INT UNSIGNED NOT NULL,
  student_id  INT UNSIGNED NOT NULL,
  card_id     INT UNSIGNED NULL,
  status      ENUM('hadir','izin','sakit','alpa') NOT NULL DEFAULT 'hadir',
  source      ENUM('rfid','manual') NOT NULL DEFAULT 'rfid',
  tapped_at   DATETIME NOT NULL,
  note        VARCHAR(255) NOT NULL DEFAULT '',
  UNIQUE KEY uq_att (session_id, student_id),
  CONSTRAINT fk_att_session FOREIGN KEY (session_id) REFERENCES class_sessions(id) ON DELETE CASCADE,
  CONSTRAINT fk_att_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Audit log setiap tap (termasuk yang ditolak) untuk evaluasi keamanan.
CREATE TABLE IF NOT EXISTS tap_log (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  uid         VARCHAR(40) NOT NULL,
  session_id  INT UNSIGNED NULL,
  student_id  INT UNSIGNED NULL,
  result      VARCHAR(20) NOT NULL,
  ip          VARCHAR(45) NOT NULL DEFAULT '',
  created_at  DATETIME NOT NULL,
  INDEX idx_log_time (created_at)
) ENGINE=InnoDB;
