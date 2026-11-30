CREATE DATABASE IF NOT EXISTS ecobin_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ecobin_db;

CREATE TABLE IF NOT EXISTS devices (
  id INT AUTO_INCREMENT PRIMARY KEY,
  device_code VARCHAR(50) NOT NULL UNIQUE,
  device_name VARCHAR(100) NOT NULL,
  api_key VARCHAR(100) NOT NULL UNIQUE,
  last_seen DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS trash_readings (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  device_id INT NOT NULL,
  trash_level TINYINT UNSIGNED NOT NULL,
  distance DECIMAL(8,2) NOT NULL,
  status VARCHAR(30) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_device_created (device_id, created_at),
  CONSTRAINT fk_readings_device FOREIGN KEY (device_id) REFERENCES devices(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  device_id INT NOT NULL,
  message VARCHAR(255) NOT NULL,
  notification_type VARCHAR(30) NOT NULL DEFAULT 'warning',
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_notifications_read (is_read, created_at),
  CONSTRAINT fk_notifications_device FOREIGN KEY (device_id) REFERENCES devices(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS settings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  setting_name VARCHAR(100) NOT NULL UNIQUE,
  setting_value VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

INSERT INTO devices (device_code, device_name, api_key)
VALUES ('TRASH001', 'Main Smart Trash Bin', 'ecobin_esp32_7f93c1a8d4b62e5f9a31c8d7')
ON DUPLICATE KEY UPDATE device_name = VALUES(device_name);

INSERT INTO settings (setting_name, setting_value) VALUES
('full_threshold', '90'),
('warning_threshold', '75'),
('reset_threshold', '85'),
('device_timeout', '30'),
('station_name', 'ECOBIN Main Station'),
('station_address', ''),
('station_latitude', ''),
('station_longitude', ''),
('app_base_url', '')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);
