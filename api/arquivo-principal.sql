CREATE DATABASE unincor CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE unincor;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(200) NOT NULL,
  email VARCHAR(200) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','teacher','student') NOT NULL DEFAULT 'student',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Agora sim, adicionar a coluna token
ALTER TABLE users ADD token VARCHAR(128) NULL;

CREATE TABLE events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  description TEXT,
  location VARCHAR(255),
  start_at DATETIME NOT NULL,
  end_at DATETIME,
  capacity INT DEFAULT 0,
  image_path VARCHAR(255),
  created_by INT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE registrations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  event_id INT NOT NULL,
  status ENUM('confirmed','canceled','waitlist') DEFAULT 'confirmed',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY user_event (user_id,event_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
);

CREATE TABLE certificates (
  id INT AUTO_INCREMENT PRIMARY KEY,
  registration_id INT NOT NULL,
  code VARCHAR(64) NOT NULL UNIQUE,
  pdf_path VARCHAR(255),
  issued_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (registration_id) REFERENCES registrations(id) ON DELETE CASCADE
);
USE unincor;

-- Tabela para visitantes e dados completos dos participantes
CREATE TABLE IF NOT EXISTS participants (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  name VARCHAR(200) NOT NULL,
  cpf VARCHAR(14),
  birth_date DATE,
  email VARCHAR(200),
  phone VARCHAR(40),
  course VARCHAR(200),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Categorias / Área do conhecimento
ALTER TABLE events ADD COLUMN category VARCHAR(120) NULL;
ALTER TABLE events ADD COLUMN duration_hours INT NULL;

-- Tabela de palestrantes
CREATE TABLE IF NOT EXISTS speakers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(200) NOT NULL,
  bio TEXT,
  contact VARCHAR(200),
  photo_path VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Eventos ↔ Palestrantes (N:N)
CREATE TABLE IF NOT EXISTS event_speakers (
  event_id INT NOT NULL,
  speaker_id INT NOT NULL,
  PRIMARY KEY (event_id, speaker_id),
  FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
  FOREIGN KEY (speaker_id) REFERENCES speakers(id) ON DELETE CASCADE
);

-- Presença
CREATE TABLE IF NOT EXISTS attendance (
  id INT AUTO_INCREMENT PRIMARY KEY,
  registration_id INT NOT NULL,
  present TINYINT(1) NOT NULL DEFAULT 0,
  marked_by INT NULL,
  marked_at TIMESTAMP NULL,
  method ENUM('manual','qr','system') DEFAULT 'manual',
  FOREIGN KEY (registration_id) REFERENCES registrations(id) ON DELETE CASCADE,
  FOREIGN KEY (marked_by) REFERENCES users(id) ON DELETE SET NULL
);
-- migrations.sql (cole e rode)
ALTER TABLE events
  ADD COLUMN category VARCHAR(100) NULL,
  ADD COLUMN duration_hours INT DEFAULT 0,
  ADD COLUMN location_id INT NULL,
  ADD COLUMN created_by INT NULL;

CREATE TABLE speakers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(200) NOT NULL,
  bio TEXT,
  photo_path VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE locations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(200) NOT NULL,
  capacity INT DEFAULT 0,
  description TEXT
);

CREATE TABLE event_speakers (
  event_id INT NOT NULL,
  speaker_id INT NOT NULL,
  PRIMARY KEY (event_id, speaker_id),
  FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
  FOREIGN KEY (speaker_id) REFERENCES speakers(id) ON DELETE CASCADE
);

-- garantir referência
ALTER TABLE events
  ADD CONSTRAINT fk_events_location FOREIGN KEY (location_id) REFERENCES locations(id) ON DELETE SET NULL,
  ADD CONSTRAINT fk_events_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL;

-- adicionar código de validação na inscrição (para QR / certificado)
ALTER TABLE registrations
  ADD COLUMN validation_code VARCHAR(64) NULL,
  ADD COLUMN checked_in_at DATETIME NULL;


-- Ajuste opcional na tabela de certificados
ALTER TABLE certificates ADD COLUMN issued_by INT NULL;
ALTER TABLE certificates ADD CONSTRAINT fk_cert_user FOREIGN KEY (issued_by) REFERENCES users(id) ON DELETE SET NULL;

INSERT INTO users (name, email, password_hash, role)
VALUES ('unincor', 'admin@unincor.com', '$2y$10$YNgcNVOmNQvIjH3golDpIeWEuqlJgWoanQFz2CpLxKTwOcWxl17rW', 'admin');
