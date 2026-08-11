<?php
// scan_approve.php - QR scan-to-approve login (no codes displayed)
session_start();
require_once 'configdb.php';

if (!isset($_SESSION['scan_pending'])) {
    header("Location: index.php");
    exit();
}
$pending = $_SESSION['scan_pending'];
$scanId = $pending['scan_id'];

$stmt = $conn->prepare("SELECT user_id, approved, expires FROM scan_sessions WHERE scan_id = ?");
$stmt->bind_param("s", $scanId);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if (!$row || (int)$row['expires'] < time()) {
    unset($_SESSION['scan_pending']);
    header("Location: index.php?expired=1");
    exit();
}

$u = $conn->query("SELECT username FROM users WHERE user_id = '" . $conn->real_escape_string($row['user_id']) . "'")->fetch_assoc();
$username = $u['username'] ?? $row['user_id'];

// Build a URL the phone can reach (LAN IP, not localhost)
function scan_base_url() {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($host && !preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/i', $host)) {
        return 'http://' . $host;
    }
    $port = (int)($_SERVER['SERVER_PORT'] ?? 80);
    $suffix = ($port === 80 || $port === 443) ? '' : ':' . $port;
    $ip = detect_lan_ip();
    return 'http://' . $ip . $suffix;
}

function detect_lan_ip() {
    $route = @shell_exec('route print 0.0.0.0');
    if ($route) {
        foreach (explode("\n", $route) as $line) {
            $parts = preg_split('/\s+/', trim($line));
            if (isset($parts[0]) && $parts[0] === '0.0.0.0' && isset($parts[3])
                && filter_var($parts[3], FILTER_VALIDATE_IP)
                && !preg_match('/^(127\.|169\.254\.|192\.168\.254\.|192\.168\.230\.)/', $parts[3])) {
                return $parts[3];
            }
        }
    }
    $candidates = [];
    $out = @shell_exec('ipconfig');
    if ($out && preg_match_all('/IPv4[^\r\n]*:\s*([0-9.]+)/i', $out, $m)) {
        $candidates = $m[1];
    }
    if (!empty($_SERVER['SERVER_ADDR'])) $candidates[] = $_SERVER['SERVER_ADDR'];
    $hostname = php_uname('n');
    $ip = @gethostbyname($hostname);
    if ($ip && filter_var($ip, FILTER_VALIDATE_IP) && $ip !== $hostname) $candidates[] = $ip;

    foreach ($candidates as $cand) {
        if (!filter_var($cand, FILTER_VALIDATE_IP)) continue;
        if (preg_match('/^(127\.|169\.254\.|192\.168\.254\.|192\.168\.230\.)/', $cand)) continue;
        return $cand;
    }
    return 'localhost';
}
$dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
$approveUrl = scan_base_url() . $dir . '/scan_auth.php?t=' . $scanId;
$expiresIn = max(0, (int)$row['expires'] - time());
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Scan to Sign In - MRC/UVRI/LSHTM Lab Audit</title>
    <link rel="stylesheet" href="cssstyle.css">
    <style>
        .scan-card { max-width: 480px; margin: 40px auto; }
        .scan-qr {
            display: inline-block;
            background: #fff;
            padding: 16px;
            border: 1px solid var(--border);
            border-radius: 10px;
        }
        .scan-status { min-height: 22px; margin-top: 12px; font-weight: 600; }
    </style>
</head>
<body>
<div class="bg-slider">
    <div class="bg-slide" style="background-image:url('images/uvri10.jpg');"></div>
</div>
<div class="bg-overlay"></div>

<div class="auth-box scan-card">
    <h2>Scan to Sign In</h2>
    <p class="form-hint">Welcome, <strong><?php echo htmlspecialchars($username); ?></strong>.</p>

    <div style="text-align:center;">
        <div class="scan-qr" id="qr"></div>
    </div>

    <p class="form-hint" style="text-align:center; margin-top:12px;">
        1. Open the camera on your phone and scan the QR code above.<br>
        2. When your phone confirms the login, this page signs you in automatically.
    </p>

    <p class="scan-status" id="status" style="text-align:center;">Waiting for your scan...</p>

    <p class="form-hint" id="countdown" style="text-align:center;">This code expires in <?php echo $expiresIn; ?>s</p>

    <p class="form-hint" style="text-align:center; margin-top:14px; margin-bottom:0;">
        <a href="logout.php">Cancel</a>
    </p>
</div>

<script src="qrcode.min.js"></script>
<script src="bg-slider.js"></script>
<script>
    var TOKEN = <?php echo json_encode($scanId); ?>;
    new QRCode(document.getElementById('qr'), {
        text: <?php echo json_encode($approveUrl); ?>,
        width: 210,
        height: 210,
        correctLevel: QRCode.CorrectLevel.M
    });

    var secs = <?php echo $expiresIn; ?>;
    var cd = document.getElementById('countdown');
    var statusEl = document.getElementById('status');

    setInterval(function () {
        secs--;
        if (secs <= 0) {
            statusEl.textContent = 'Code expired.';
            cd.textContent = '';
            setTimeout(function () { window.location = 'index.php?expired=1'; }, 1500);
            return;
        }
        cd.textContent = 'This code expires in ' + secs + 's';
    }, 1000);

    (function poll() {
        fetch('scan_status.php?t=' + encodeURIComponent(TOKEN))
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (d.approved) {
                    statusEl.textContent = 'Approved! Signing you in...';
                    window.location = 'dashboard.php';
                    return;
                }
                if (d.expired) {
                    statusEl.textContent = 'Code expired.';
                    setTimeout(function () { window.location = 'index.php?expired=1'; }, 1500);
                    return;
                }
                setTimeout(poll, 1500);
            })
            .catch(function () { setTimeout(poll, 1500); });
    })();
</script>
</body>
</html>
