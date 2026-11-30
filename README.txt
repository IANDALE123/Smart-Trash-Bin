ECOBIN - SMART WASTE MONITORING
================================

PROJECT FOLDER
Copy the complete "ecobin" folder to:
C:\xampp\htdocs\ecobin

REQUIREMENTS
- XAMPP with Apache and MySQL
- ESP32 DevKit
- HC-SR04 ultrasonic sensor
- 1k ohm resistor and 2k ohm resistor for ECHO voltage divider
- Laptop and ESP32 connected to the same Wi-Fi network

INSTALLATION
1. Start Apache and MySQL in XAMPP.
2. Open http://localhost/phpmyadmin
3. Import database.sql.
4. Open http://localhost/ecobin/
5. The dashboard initially says WAITING FOR DATA until the ESP32 sends its first reading.

ESP32 SETUP
1. Open esp32/ecobin_esp32.ino in Arduino IDE.
2. Install/select ESP32 board support in Arduino IDE.
3. Edit YOUR_WIFI_NAME and YOUR_WIFI_PASSWORD.
4. Find your laptop IPv4 address using Windows Command Prompt: ipconfig
5. Change API_URL to:
   http://YOUR_LAPTOP_IPV4/ecobin/api/receive_data.php
   Example: http://192.168.1.10/ecobin/api/receive_data.php
   Do not use localhost in the ESP32 sketch.
6. Upload the sketch to ESP32.
7. Open Serial Monitor at 115200 baud.

HC-SR04 WIRING
- VCC  -> ESP32 VIN/5V
- GND  -> ESP32 GND
- TRIG -> ESP32 GPIO 5
- ECHO -> ESP32 GPIO 18 THROUGH VOLTAGE DIVIDER ONLY

Voltage divider:
HC-SR04 ECHO ---- 1k ohm ---- GPIO18
                              |
                            2k ohm
                              |
                             GND

Never connect the HC-SR04 5V ECHO pin directly to an ESP32 GPIO.

CALIBRATION
Open Settings in the dashboard.
- Empty bin distance: measure sensor-to-bottom distance with the bin empty.
- Full bin distance: measure sensor-to-waste distance at the desired full line.
Example defaults (40 cm and 5 cm) are only sample values. Set your actual measurements.

LOCAL PHONE MONITORING
- Connect cellphone, laptop and ESP32 to the same Wi-Fi network.
- On laptop, open http://localhost/ecobin/
- On phone, open http://YOUR_LAPTOP_IPV4/ecobin/
- If phone cannot connect, allow Apache through Windows Defender Firewall on Private networks.
- Some phone hotspots isolate connected devices; use a normal Wi-Fi router if necessary.

NOTIFICATIONS
This version saves alerts in the local dashboard's Notifications page.
It does not send push notifications when the browser is closed. Telegram or another notification service can be added separately, but usually requires internet.

TROUBLESHOOTING
- Database connection failed: verify MySQL is running and database credentials in config/database.php.
- ESP32 cannot reach API: use laptop LAN IPv4 address, not localhost; ensure Apache is running and firewall allows it.
- Invalid device credentials: do not change DEVICE_CODE/API_KEY unless you also update the devices table.
- No readings: open Serial Monitor; check Wi-Fi, API URL, sensor wiring and voltage divider.
- Device offline: ESP32 must send a reading within the configured timeout.

STATION MAP AND QR CODE (NEW)
1. Open Settings from the sidebar.
2. Enter the station/bin name and address.
3. Click the map at the exact trash-bin location. The latitude and longitude fields will fill automatically. You can drag the pin to adjust it.
4. Enter the phone-accessible dashboard URL. Example: http://192.168.1.10/ecobin/
   Find the laptop IPv4 address using ipconfig. Do not enter localhost.
5. Save Station & System Settings.
6. Open Station Map to view the bin marker.
7. Open QR Code Access to display and print the QR code.

IMPORTANT NOTES
- Station coordinates are manually selected on the map; no GPS module is required.
- The map uses OpenStreetMap map tiles and therefore needs internet access to display the background map.
- The QR code generator is loaded from a CDN and needs internet when opening the QR Code page. After the QR is displayed, scanning it uses your local Wi-Fi dashboard URL.
- The phone, laptop and ESP32 must be on the same Wi-Fi network. Keep Apache and MySQL running.
- If using a different Wi-Fi network or the laptop IP changes, update the Dashboard URL in Settings and print the QR code again.

UPGRADING AN EXISTING INSTALLATION
If you already imported the original database and have sensor readings, DO NOT import database.sql again and do not drop the database.
Instead, open phpMyAdmin, select the ecobin_db database, open the Import tab, and import upgrade_station_map.sql. This adds only the new station settings and preserves your existing readings.
