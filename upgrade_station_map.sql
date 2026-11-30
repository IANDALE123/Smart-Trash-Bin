USE ecobin_db;

-- Safe upgrade: adds station/map/QR settings without deleting existing readings.
INSERT INTO settings (setting_name, setting_value) VALUES
('station_name', 'ECOBIN Main Station'),
('station_address', ''),
('station_latitude', ''),
('station_longitude', ''),
('app_base_url', '')
ON DUPLICATE KEY UPDATE setting_value = setting_value;
