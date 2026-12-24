<?php
require_once 'auth.php';
requireLogin();
require_once 'db.php'; // <-- match your PDO connection file

header('Content-Type: application/json');

date_default_timezone_set('Asia/Colombo');
$pdo->exec("SET time_zone = '+05:30'");

$userId = (int)($_SESSION['user_id'] ?? 0);
if ($userId <= 0) {
    echo json_encode(['ok' => false]);
    exit;
}

$today = date('Y-m-d');
$now   = date('Y-m-d H:i:s');
$dev   = getClientDeviceInfo();

// Check existing row for today
$stmt = $pdo->prepare("SELECT id, last_ping_at FROM user_daily_activity WHERE user_id = ? AND work_date = ?");
$stmt->execute([$userId, $today]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    $ins = $pdo->prepare("
        INSERT INTO user_daily_activity (user_id, work_date, active_seconds, last_ping_at, device_type, os, browser)
        VALUES (?, ?, 60, ?, ?, ?, ?)
    ");
    $ins->execute([$userId, $today, $now, $dev['device_type'], $dev['os'], $dev['browser']]);
} else {
    $elapsed = strtotime($now) - strtotime($row['last_ping_at']);
    // Only add time if at least 45s passed since last ping (prevents multi-tab inflation)
    // Cap each ping at 60s so closing a laptop for 4 hours adds 0 idle time
    if ($elapsed >= 45) {
        $upd = $pdo->prepare("
            UPDATE user_daily_activity
            SET active_seconds = active_seconds + 60,
                last_ping_at   = ?,
                device_type    = ?,
                os             = ?,
                browser        = ?
            WHERE id = ?
        ");
        $upd->execute([$now, $dev['device_type'], $dev['os'], $dev['browser'], $row['id']]);
    }
}

echo json_encode(['ok' => true]);