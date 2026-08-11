<?php
// scan_auth.php - Phone-side endpoint opened by scanning the QR code.
// Marks the pending login as approved, then shows a confirmation page.
require_once 'configdb.php';

$t = trim($_GET['t'] ?? '');
$t = preg_replace('/[^a-f0-9]/', '', $t);

$approved = false;
$message = '';

if ($t !== '') {
    $stmt = $conn->prepare("SELECT user_id, approved, expires FROM scan_sessions WHERE scan_id = ?");
    $stmt->bind_param("s", $t);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if (!$row) {
        $message = 'This sign-in code is invalid or has already been used. Please return to your computer and try again.';
    } elseif ((int)$row['expires'] < time()) {
        $conn->query("DELETE FROM scan_sessions WHERE scan_id = '" . $conn->real_escape_string($t) . "'");
        $message = 'This sign-in code has expired. Please return to your computer and log in again.';
    } elseif ((int)$row['approved'] === 1) {
        $approved = true;
        $message = 'This sign-in has already been approved.';
    } else {
        $upd = $conn->prepare("UPDATE scan_sessions SET approved = 1 WHERE scan_id = ?");
        $upd->bind_param("s", $t);
        $upd->execute();
        $approved = true;
        $message = 'Your sign-in has been approved. You can now close this page and return to your computer.';
    }
} else {
    $message = 'Missing sign-in code.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign-In Approval - MRC/UVRI/LSHTM</title>
    <style>
        body {
            font-family: system-ui, -apple-system, 'Segoe UI', sans-serif;
            margin: 0; padding: 20px;
            background: #0b1c2c; color: #0f172a;
            display: flex; align-items: center; justify-content: center;
            min-height: 100vh; box-sizing: border-box;
        }
        .card {
            background: #fff; max-width: 360px; width: 100%;
            border-radius: 14px; padding: 30px 24px; text-align: center;
            border-top: 5px solid #1d4ed8;
            box-shadow: 0 24px 48px -16px rgba(2,6,23,0.4);
        }
        .icon {
            font-size: 3rem; line-height: 1;
        }
        .ok { color: #16a34a; }
        .bad { color: #dc2626; }
        h2 { margin: 12px 0 6px; color: #1e3a8a; }
        p { margin: 0; color: #334155; font-size: 0.95rem; line-height: 1.5; }
        .sub { margin-top: 10px; color: #64748b; font-size: 0.8rem; }
    </style>
</head>
<body>
<div class="card">
    <div class="icon <?php echo $approved ? 'ok' : 'bad'; ?>"><?php echo $approved ? '&#10003;' : '&#10007;'; ?></div>
    <h2><?php echo $approved ? 'Approved' : 'Not Approved'; ?></h2>
    <p><?php echo htmlspecialchars($message); ?></p>
    <p class="sub">MRC/UVRI/LSHTM Lab Audit System</p>
</div>
</body>
</html>
