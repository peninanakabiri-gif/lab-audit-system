<?php
// create_record.php
session_start();
require_once 'configdb.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'Clinician') {
    header("Location: index.php"); exit();
}
$user = $_SESSION['user'];

$msg = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $participant_id = trim($_POST['participant_id']);
    $telephone = trim($_POST['telephone']);
    $notes = trim($_POST['clinical_notes']);
    if (!empty($participant_id) && !empty($telephone)) {
        $stmt = $conn->prepare("INSERT INTO lab_records (participant_id, telephone, clinician_id, clinical_notes, status) VALUES (?, ?, ?, ?, 'Initiated')");
        $stmt->bind_param("ssss", $participant_id, $telephone, $user['id'], $notes);
        if ($stmt->execute()) $msg = "New audit record created successfully!";
    } else {
        $msg = "Participant ID and telephone are required.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>New Lab Audit</title>
    <link rel="stylesheet" href="cssstyle.css">
</head>
<body>
<img class="page-logo" src="logo.png" alt="MRC/UVRI/LSHTM Uganda Research Unit">
<div class="bg-slider">
    <div class="bg-slide" style="background-image:url('images/uvri10.jpg');"></div>
</div>
<div class="bg-overlay"></div>
<div class="auth-box" style="max-width:600px;margin:40px auto;">
    <h2>Create New Participant Audit</h2>
    <?php if ($msg): ?>
        <div class="alert <?php echo (strpos($msg, 'successfully') !== false) ? 'alert-success' : 'alert-error'; ?>"><?php echo $msg; ?></div>
    <?php endif; ?>
    <form method="POST">
        <label>Participant ID Number</label>
        <input type="text" name="participant_id" placeholder="e.g. PT-0001" required>
        <label>Telephone Number</label>
        <input type="text" name="telephone" placeholder="e.g. 0771 234 567" required>
        <label>Clinical Notes</label>
        <textarea name="clinical_notes" rows="5"></textarea>
        <button type="submit">Initiate Audit</button>
    </form>
    <p><a href="dashboard.php">← Back to Dashboard</a></p>
</div>
<script src="bg-slider.js"></script>
</body>
</html>
