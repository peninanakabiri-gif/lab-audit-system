<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once 'configdb.php';
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = trim($_POST['user_id']);
    $password = trim($_POST['password']);
    $user_id = preg_replace('/[^A-Za-z0-9\-]/', '', $user_id);
    
    if (!empty($user_id) && !empty($password)) {
        $stmt = $conn->prepare("SELECT user_id, username, password_hash, role FROM users WHERE user_id = ?");
        $stmt->bind_param("s", $user_id);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        
        if ($res && password_verify($password, $res['password_hash'])) {
            // Create a one-time QR scan login session
            $scanId = bin2hex(random_bytes(16));
            $expires = time() + 120;
            $ins = $conn->prepare("INSERT INTO scan_sessions (scan_id, user_id, approved, expires) VALUES (?, ?, 0, ?)");
            $ins->bind_param("ssi", $scanId, $res['user_id'], $expires);
            $ins->execute();

            $_SESSION['scan_pending'] = ['scan_id' => $scanId, 'user_id' => $res['user_id'], 'expires' => $expires];
            header("Location: scan_approve.php");
            exit();
        } else {
            $error = "Invalid credentials.";
        }
    } else {
        $error = "All fields are required.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>MRC/UVRI/LSHTM Login</title>
    <link rel="stylesheet" href="cssstyle.css">
</head>
<body>
    <!-- Background: UVRI lab photo -->
    <div class="bg-slider">
        <div class="bg-slide" style="background-image:url('images/uvri10.jpg');"></div>
    </div>
    <div class="bg-overlay"></div>

    <div class="welcome-text">
        <img class="page-logo" src="logo.png" alt="MRC/UVRI/LSHTM Uganda Research Unit">
        <h1>MRC/UVRI/LSHTM Lab Audit System</h1>
        <p>Research Laboratory Workspace - Uganda Virus Research Institute</p>
    </div>

    <div class="auth-box">
        <h2>MRC/UVRI/LSHTM Sign In</h2>
        <?php if ($error) echo "<div class='alert alert-error'>$error</div>"; ?>
        <form method="POST">
            <label>User ID</label>
            <input type="text" name="user_id" required>
            <label>Password</label>
            <input type="password" name="password" required>
            <button type="submit">Login</button>
        </form>
        <p style="margin-bottom:0;"><a href="register.php">New Account? Register</a></p>
    </div>
<script src="bg-slider.js"></script>
</body>
</html>
