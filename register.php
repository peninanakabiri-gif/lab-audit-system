<?php
// register.php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once 'configdb.php';
$error = ""; 
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = trim($_POST['user_id']);
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $role = $_POST['role'];
    $mfa_secret = strval(rand(100000, 999999));   // Initial one-time code

    $user_id = preg_replace('/[^A-Za-z0-9\-]/', '', $user_id);

    if (!empty($user_id) && !empty($username) && !empty($password) && !empty($role)) {
        $check = $conn->prepare("SELECT user_id FROM users WHERE user_id = ?");
        $check->bind_param("s", $user_id);
        $check->execute();
        $checkRes = $check->get_result();
        if ($checkRes->num_rows > 0) {
            $error = "User ID already registered.";
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $conn->prepare("INSERT INTO users (user_id, username, password_hash, role, mfa_secret) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $user_id, $username, $hash, $role, $mfa_secret);
            if ($stmt->execute()) {
                $success = "Registration Successful!<br><br>
                <strong>User ID:</strong> $user_id<br>
                <small>You can now sign in.</small><br><br>
                <a href='index.php'>→ Go to Login</a>";
            } else { 
                $error = "Registration failed."; 
            }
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
    <title>Create System Profile</title>
    <link rel="stylesheet" href="cssstyle.css">
</head>
<body>
<img class="page-logo" src="logo.png" alt="MRC/UVRI/LSHTM Uganda Research Unit">
<div class="bg-slider">
    <div class="bg-slide" style="background-image:url('images/uvri10.jpg');"></div>
</div>
<div class="bg-overlay"></div>
<div class="auth-box">
    <h2>Create New Profile</h2>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php else: ?>
        <form method="POST">
            <label>Custom User ID:</label>
            <input type="text" name="user_id" required placeholder="e.g. MRC-CLIN-99">
            
            <label>Full Username:</label>
            <input type="text" name="username" required placeholder="e.g. John Doe">
            
            <label>Password:</label>
            <input type="password" name="password" required>
            
            <label>Role:</label>
            <select name="role" required>
                <option value="Clinician">Clinician</option>
                <option value="Lab Technologist">Lab Technologist</option>
                <option value="Senior Lab Technologist">Senior Lab Technologist</option>
                <option value="Doctor">Doctor</option>
                <option value="Lab Manager">Lab Manager</option>
                <option value="Head of Labs">Head of Labs</option>
            </select>
            <button type="submit">Register</button>
        </form>
    <?php endif; ?>
    
    <p><a href="index.php">Back to Login</a></p>
</div>
<script src="bg-slider.js"></script>
</body>
</html>