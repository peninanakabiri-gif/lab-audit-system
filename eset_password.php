<?php
// reset_password.php
session_start();
require_once 'configdb.php';

$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = trim($_POST['user_id']);
    $mfa_code = trim($_POST['mfa_code']);
    $new_password = trim($_POST['new_password']);
    
    // Auto-strip trailing typo fragments like links or parentheses
    $user_id = preg_replace('/[^A-Za-z0-9\-]/', '', $user_id);

    if (empty($user_id) || empty($mfa_code) || empty($new_password)) {
        $error = "All fields are required to authenticate updates.";
    } else {
        $stmt = $conn->prepare("SELECT user_id, mfa_secret, mfa_code, mfa_code_expires FROM users WHERE user_id = ?");
        $stmt->bind_param("s", $user_id);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        
        if (!$res) {
            $error = "The User ID structure could not be found.";
        } else {
            $codeOk = false;
            if (trim($mfa_code) === trim($res['mfa_secret'])) {
                $codeOk = true;
            } elseif (!empty($res['mfa_code']) && (int)$res['mfa_code_expires'] > time()
                   && hash_equals($res['mfa_code'], $mfa_code)) {
                $codeOk = true;
            } else {
                $error = "Verification token match failure. Access to alter password denied.";
            }

            if ($codeOk) {
                $new_hash = password_hash($new_password, PASSWORD_BCRYPT);
                $update_stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
                $update_stmt->bind_param("ss", $new_hash, $user_id);
                
                if ($update_stmt->execute()) {
                    $success = "Password updated successfully. <a href='index.php'>Click here to Sign In</a>";
                } else {
                    $error = "Internal database updating constraint malfunction.";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reset Password - MRC/UVRI/LSHTM Lab Audit</title>
    <link rel="stylesheet" href="cssstyle.css">
</head>
<body>
<img class="page-logo" src="logo.png" alt="MRC/UVRI/LSHTM Uganda Research Unit">
<div class="bg-slider">
    <div class="bg-slide" style="background-image:url('images/uvri10.jpg');"></div>
</div>
<div class="bg-overlay"></div>
<div class="auth-box" style="max-width: 450px;">
    <h2>Change Account Password</h2>
    <p class="form-hint">Enter your User ID and verification MFA token, then set a new password.</p>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <form method="POST">
        <label>Your Registered Custom User ID:</label>
        <input type="text" name="user_id" required placeholder="e.g. MRC-ADM-01">
        
        <label>Your 6-Digit MFA Code:</label>
        <input type="text" name="mfa_code" required placeholder="000000" style="text-align: center; font-size: 1.2rem; letter-spacing: 2px;">
        
        <label>New Password:</label>
        <input type="password" name="new_password" required placeholder="Enter a new password">
        
        <button type="submit">Update Password</button>
    </form>
    <p style="text-align: center; margin-top: 20px; font-size: 0.9rem; margin-bottom:0;"><a href="index.php" style="text-decoration: none;">Back to Login</a></p>
</div>
<script src="bg-slider.js"></script>
</body>
</html>