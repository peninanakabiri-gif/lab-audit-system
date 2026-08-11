
<?php
$servername = "localhost";
$username = "root";
$password = ""; 
$dbname = "mrc_uvri_lab_audit"; 

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Database Link Failure: " . $conn->connect_error);
}
?> 