<?php
// scan_status.php - Polled by the computer page while waiting for the phone scan.
session_start();
require_once 'configdb.php';
header('Content-Type: application/json');

if (!isset($_SESSION['scan_pending'])) {
    echo json_encode(['approved' => false, 'expired' => true]);
    exit();
}
$scanId = $_SESSION['scan_pending']['scan_id'];
$t = trim($_GET['t'] ?? '');
if ($t !== $scanId) {
    echo json_encode(['approved' => false, 'expired' => false]);
    exit();
}

$stmt = $conn->prepare("SELECT user_id, approved, expires FROM scan_sessions WHERE scan_id = ?");
$stmt->bind_param("s", $scanId);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if (!$row) {
    unset($_SESSION['scan_pending']);
    echo json_encode(['approved' => false, 'expired' => true]);
    exit();
}

if ((int)$row['expires'] < time()) {
    $conn->query("DELETE FROM scan_sessions WHERE scan_id = '" . $conn->real_escape_string($scanId) . "'");
    unset($_SESSION['scan_pending']);
    echo json_encode(['approved' => false, 'expired' => true]);
    exit();
}

if ((int)$row['approved'] === 1) {
    $u = $conn->query("SELECT user_id, username, role FROM users WHERE user_id = '" . $conn->real_escape_string($row['user_id']) . "'")->fetch_assoc();
    if ($u) {
        $_SESSION['user'] = ['id' => $u['user_id'], 'name' => $u['username'], 'role' => $u['role']];
    }
    unset($_SESSION['scan_pending']);
    $conn->query("DELETE FROM scan_sessions WHERE scan_id = '" . $conn->real_escape_string($scanId) . "'");
    echo json_encode(['approved' => true]);
    exit();
}

echo json_encode(['approved' => false, 'expired' => false]);
