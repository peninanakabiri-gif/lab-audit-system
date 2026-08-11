<?php
// setup.php - One-time installer. Visit this once after copying the folder to a new PC.
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "mrc_uvri_lab_audit";

// Connect WITHOUT a database first (it may not exist yet on a new machine)
$conn = new mysqli($servername, $username, $password);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Build database + tables from schema.sql
$sql = file_get_contents('schema.sql');
if ($conn->multi_query($sql)) {
    do {
        if ($res = $conn->store_result()) $res->free();
    } while ($conn->more_results() && $conn->next_result());
    echo "Database & tables created successfully!<br>";
} else {
    die("Schema error: " . $conn->error);
}

$conn->select_db($dbname);

echo "Adding sample users...<br>";
$conn->query("DELETE FROM users");
$conn->query("DELETE FROM lab_records");

$pw = password_hash('password123', PASSWORD_BCRYPT);

$stmt = $conn->prepare("INSERT INTO users (user_id, username, telephone, password_hash, role, mfa_secret) VALUES (?, ?, ?, ?, ?, ?)");
$users = [
    ['MRC-CLIN-01', 'Dr. Alice',             '+256712345601', 'Clinician',                '123456'],
    ['MRC-TECH-01', 'Tech Bob',              '+256712345602', 'Lab Technologist',         '654321'],
    ['MRC-SEN-01',  'Senior Sara',           '+256712345603', 'Senior Lab Technologist',  '111222'],
    ['MRC-DOC-01',  'Dr. Dave',              '+256712345604', 'Doctor',                   '333444'],
    ['MRC-MGR-01',  'Manager Mary',          '+256712345605', 'Lab Manager',              '555666'],
    ['MRC-ADM-01',  'Admin',                 '+256712345606', 'Admin',                    '999999'],
];
foreach ($users as $u) {
    $stmt->bind_param("ssssss", $u[0], $u[1], $u[2], $pw, $u[3], $u[4]);
    $stmt->execute();
}

$stmt2 = $conn->prepare("INSERT INTO lab_records (participant_id, telephone, clinician_id, clinical_notes, status) VALUES (?, ?, ?, ?, 'Initiated')");
$participant_id = 'PT-0001';
$telephone = '0771234567';
$clinician_id = 'MRC-CLIN-01';
$notes = 'Initial audit record for testing the pipeline.';
$stmt2->bind_param("ssss", $participant_id, $telephone, $clinician_id, $notes);
$stmt2->execute();

echo "<br>Done! Use password <strong>password123</strong> for all sample accounts.<br>";
echo "<a href='index.php'>Go to Login</a>";
?>
