
<?php

header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';

try {

    $data = json_decode(file_get_contents("php://input"), true);

    if (!is_array($data)) {
        throw new Exception("Invalid JSON data.");
    }

    $deviceCode = $data['device_code'] ?? '';
    $apiKey = $data['api_key'] ?? '';

    $level = filter_var(
        $data['trash_level'] ?? null,
        FILTER_VALIDATE_INT
    );

    $distance = filter_var(
        $data['distance'] ?? null,
        FILTER_VALIDATE_FLOAT
    );

    if (!$deviceCode || !$apiKey ||
        $level === false || $distance === false ||
        $level < 0 || $level > 100 ||
        $distance < 0 || $distance > 1000) {

        throw new Exception("Invalid sensor values.");
    }

    // Verify ESP32 device
    $stmt = $pdo->prepare("
        SELECT * FROM devices
        WHERE device_code = ?
        AND api_key = ?
        LIMIT 1
    ");

    $stmt->execute([$deviceCode, $apiKey]);
    $device = $stmt->fetch();

    if (!$device) {
        http_response_code(401);
        throw new Exception("Unauthorized device.");
    }

    $deviceId = $device['id'];

    // Read settings
    $stmt = $pdo->query("
        SELECT setting_name, setting_value
        FROM settings
    ");

    $settings = [];

    foreach ($stmt->fetchAll() as $row) {
        $settings[$row['setting_name']] =
            $row['setting_value'];
    }

    $threshold = (int)($settings['full_threshold'] ?? 90);
    $reset = (int)($settings['reset_threshold'] ?? 85);

    $status = $level >= $threshold ? 'FULL' :
              ($level >= 75 ? 'ALMOST FULL' :
              ($level >= 40 ? 'HALF FULL' : 'NORMAL'));

    $pdo->beginTransaction();

    // Get previous reading
    $stmt = $pdo->prepare("
        SELECT trash_level
        FROM trash_readings
        WHERE device_id = ?
        ORDER BY id DESC
        LIMIT 1
    ");

    $stmt->execute([$deviceId]);
    $previous = $stmt->fetch();

    // Save sensor reading
    $stmt = $pdo->prepare("
        INSERT INTO trash_readings
        (device_id, trash_level, distance, status)
        VALUES (?, ?, ?, ?)
    ");

    $stmt->execute([
        $deviceId,
        $level,
        $distance,
        $status
    ]);

    // Update device connection time
    $stmt = $pdo->prepare("
        UPDATE devices
        SET last_seen = NOW()
        WHERE id = ?
    ");

    $stmt->execute([$deviceId]);

    // Create alert only when crossing full threshold
    $wasBelowFull = !$previous ||
                    $previous['trash_level'] < $threshold;

    if ($level >= $threshold && $wasBelowFull) {

        $stmt = $pdo->prepare("
            INSERT INTO notifications
            (device_id, message, notification_type)
            VALUES (?, ?, 'warning')
        ");

        $stmt->execute([
            $deviceId,
            "Trash bin is full! Current level: {$level}%"
        ]);
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'device' => $deviceCode,
        'trash_level' => $level,
        'distance' => $distance,
        'status' => $status
    ]);

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if (http_response_code() < 400) {
        http_response_code(400);
    }

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
