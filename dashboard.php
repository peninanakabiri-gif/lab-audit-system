<?php
// dashboard.php - Role-Based Access, CRUD, Stage Timestamps, PDF/CSV/Print
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once 'configdb.php';

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

$user = $_SESSION['user'];
if ($user['role'] === 'Admin') {
    header("Location: admin.php");
    exit();
}

$msg = "";

// ============================================================
// Role-based access rules (which records each role may see)
// ============================================================
function can_view($role, $row, $uid) {
    switch ($role) {
        case 'Clinician':
            return $row['clinician_id'] === $uid;
        case 'Lab Technologist':
            return $row['lab_tech_id'] === $uid || $row['status'] === 'Initiated';
        case 'Senior Lab Technologist':
            return $row['senior_tech_id'] === $uid || in_array($row['status'], ['Tested', 'Report Generated']);
        case 'Doctor':
        case 'Lab Manager':
        case 'Head of Labs':
            return $row['doctor_id'] === $uid || in_array($row['status'], ['Report Generated', 'Completed']);
        default:
            return false;
    }
}

// ============================================================
// PDF / CSV / Print handlers (must run before any HTML output)
// ============================================================
if (isset($_GET['download']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("SELECT * FROM lab_records WHERE record_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if (!$row || !can_view($user['role'], $row, $user['id'])) {
        header("Location: dashboard.php");
        exit();
    }

    $fields = [
        'Audit ID'            => $row['record_id'],
        'Participant ID'      => $row['participant_id'],
        'Telephone'           => $row['telephone'],
        'Clinical Notes'      => $row['clinical_notes'],
        'Date/Time Created'   => $row['created_at'],
        'Test Results'        => $row['test_results'],
        'Date/Time Tested'    => $row['tested_at'],
        'Generated Report'    => $row['generated_report'],
        'Report Generated At' => $row['report_generated_at'],
        'Date/Time Completed' => $row['completed_at'],
        'Status'              => $row['status'],
    ];

    if ($_GET['download'] === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="audit_record_' . $row['record_id'] . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Field', 'Value']);
        foreach ($fields as $label => $value) {
            fputcsv($out, [$label, $value]);
        }
        fclose($out);
        exit();
    }

    if ($_GET['download'] === 'pdf') {
        $lines = [];
        foreach ($fields as $label => $value) {
            $value = (string)$value;
            $lines[] = $label . ': ' . (strlen($value) > 110 ? substr($value, 0, 110) . '...' : $value);
        }

        $stream = '';
        $y = 760;
        foreach ($lines as $line) {
            $safe = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
            $stream .= sprintf("BT /F1 11 Tf 50 %d Td (%s) Tj ET\n", $y, $safe);
            $y -= 18;
        }

        $objects = [];
        $objects[] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
        $objects[] = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
        $objects[] = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>\nendobj\n";
        $objects[] = "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";
        $objects[] = "5 0 obj\n<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream\nendobj\n";

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= $obj;
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $o) {
            $pdf .= sprintf("%010d 00000 n \n", $o);
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="audit_report_' . $row['record_id'] . '.pdf"');
        echo $pdf;
        exit();
    }
}

// ---- Printable report view (opens in a new window) ----
if (isset($_GET['print']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("SELECT * FROM lab_records WHERE record_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if (!$row || !can_view($user['role'], $row, $user['id'])) {
        header("Location: dashboard.php");
        exit();
    }
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Audit Report #<?php echo $row['record_id']; ?></title>
        <style>
            body { font-family: system-ui, sans-serif; color: #000; padding: 40px; }
            h1 { border-bottom: 2px solid #000; padding-bottom: 10px; }
            .field { margin-bottom: 12px; }
            .label { font-weight: bold; }
            .pre { white-space: pre-wrap; }
            .meta { color: #555; font-size: 0.9rem; }
            @media print { .no-print { display: none; } }
        </style>
    </head>
    <body onload="window.print()">
        <div class="no-print" style="margin-bottom:20px;">
            <button onclick="window.print()">Print</button>
            <button onclick="window.close()">Close</button>
        </div>
        <h1>MRC/UVRI/LSHTM Laboratory Audit Report</h1>
        <p class="meta">Generated by <?php echo htmlspecialchars($user['name']); ?> (<?php echo htmlspecialchars($user['role']); ?>) on <?php echo date('Y-m-d H:i:s'); ?></p>
        <hr>
        <div class="field"><span class="label">Audit ID:</span> <?php echo $row['record_id']; ?></div>
        <div class="field"><span class="label">Participant ID:</span> <?php echo htmlspecialchars($row['participant_id'] ?? ''); ?></div>
        <div class="field"><span class="label">Telephone:</span> <?php echo htmlspecialchars($row['telephone'] ?? ''); ?></div>
        <div class="field"><span class="label">Status:</span> <?php echo $row['status']; ?></div>
        <div class="field"><span class="label">Date/Time Created:</span> <?php echo $row['created_at']; ?></div>
        <div class="field"><span class="label">Clinical Notes:</span><div class="pre"><?php echo nl2br(htmlspecialchars($row['clinical_notes'] ?? 'None')); ?></div></div>
        <div class="field"><span class="label">Test Results:</span><div class="pre"><?php echo nl2br(htmlspecialchars($row['test_results'] ?? 'Pending')); ?></div></div>
        <?php if (!empty($row['tested_at'])): ?><div class="field"><span class="label">Date/Time Tested:</span> <?php echo $row['tested_at']; ?></div><?php endif; ?>
        <div class="field"><span class="label">Final Report:</span><div class="pre"><?php echo nl2br(htmlspecialchars($row['generated_report'] ?? 'Not generated')); ?></div></div>
        <?php if (!empty($row['report_generated_at'])): ?><div class="field"><span class="label">Report Generated:</span> <?php echo $row['report_generated_at']; ?></div><?php endif; ?>
        <?php if (!empty($row['completed_at'])): ?><div class="field"><span class="label">Completed:</span> <?php echo $row['completed_at']; ?></div><?php endif; ?>
    </body>
    </html>
    <?php
    exit();
}

// ============================================================
// Action Controller (CRUD + pipeline actions)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $record_id = intval($_POST['record_id'] ?? 0);

    // ---- Lab Technologist: run the test, comment and send ----
    if ($_POST['action'] === 'update_test_results' && $user['role'] === 'Lab Technologist') {
        $test_results = trim($_POST['test_results']);
        $tech_comment = trim($_POST['tech_comment'] ?? '');
        $stmt = $conn->prepare("UPDATE lab_records SET test_results = ?, lab_tech_id = ?, status = 'Tested', tested_at = NOW(), clinical_notes = CONCAT(COALESCE(clinical_notes,''), '\nLab Tech: ', ?) WHERE record_id = ?");
        $stmt->bind_param("sssi", $test_results, $user['id'], $tech_comment, $record_id);
        if ($stmt->execute()) $msg = "Test results and comment saved.";
    }
    // ---- Lab Technologist: edit their submitted test results ----
    elseif ($_POST['action'] === 'edit_test_results' && $user['role'] === 'Lab Technologist') {
        $test_results = trim($_POST['test_results']);
        $tech_comment = trim($_POST['tech_comment'] ?? '');
        $stmt = $conn->prepare("UPDATE lab_records SET test_results = ?, tested_at = NOW(), clinical_notes = CONCAT(COALESCE(clinical_notes,''), '\nLab Tech (edited): ', ?) WHERE record_id = ? AND lab_tech_id = ?");
        $stmt->bind_param("ssis", $test_results, $tech_comment, $record_id, $user['id']);
        if ($stmt->execute()) $msg = "Test results updated.";
    }
    // ---- Clinician: edit their own record ----
    elseif ($_POST['action'] === 'edit_record' && $user['role'] === 'Clinician') {
        $participant_id = trim($_POST['participant_id']);
        $telephone = trim($_POST['telephone']);
        $notes = trim($_POST['clinical_notes']);
        $stmt = $conn->prepare("UPDATE lab_records SET participant_id = ?, telephone = ?, clinical_notes = ? WHERE record_id = ? AND clinician_id = ?");
        $stmt->bind_param("sssss", $participant_id, $telephone, $notes, $record_id, $user['id']);
        if ($stmt->execute()) $msg = "Record updated.";
    }
    // ---- Clinician / Lab Tech: delete a record ----
    elseif ($_POST['action'] === 'delete_record' && in_array($user['role'], ['Clinician', 'Lab Technologist'])) {
        if ($user['role'] === 'Clinician') {
            $stmt = $conn->prepare("DELETE FROM lab_records WHERE record_id = ? AND clinician_id = ?");
            $stmt->bind_param("is", $record_id, $user['id']);
        } else {
            $stmt = $conn->prepare("DELETE FROM lab_records WHERE record_id = ? AND status = 'Initiated'");
            $stmt->bind_param("i", $record_id);
        }
        if ($stmt->execute() && $stmt->affected_rows > 0) $msg = "Record deleted.";
    }
    // ---- Senior Lab Tech: generate the report ----
    elseif ($_POST['action'] === 'generate_report' && $user['role'] === 'Senior Lab Technologist') {
        $report_text = trim($_POST['generated_report']);
        $senior_comment = trim($_POST['senior_comment'] ?? '');
        $full_report = $report_text . ($senior_comment ? "\n\nSenior Comment: " . $senior_comment : '');

        $stmt = $conn->prepare("UPDATE lab_records SET generated_report = ?, senior_tech_id = ?, status = 'Report Generated', report_generated_at = NOW() WHERE record_id = ?");
        $stmt->bind_param("ssi", $full_report, $user['id'], $record_id);
        if ($stmt->execute()) $msg = "Report generated successfully.";
    }
    // ---- Senior Lab Tech: edit the generated report ----
    elseif ($_POST['action'] === 'edit_report' && $user['role'] === 'Senior Lab Technologist') {
        $report_text = trim($_POST['generated_report']);
        $stmt = $conn->prepare("UPDATE lab_records SET generated_report = ?, report_generated_at = NOW() WHERE record_id = ?");
        $stmt->bind_param("si", $report_text, $record_id);
        if ($stmt->execute()) $msg = "Report edited successfully.";
    }
    // ---- Senior Lab Tech: approve the report ----
    elseif ($_POST['action'] === 'approve_report_senior' && $user['role'] === 'Senior Lab Technologist') {
        $stmt = $conn->prepare("UPDATE lab_records SET status = 'Completed', completed_at = NOW(), senior_tech_id = ? WHERE record_id = ?");
        $stmt->bind_param("si", $user['id'], $record_id);
        if ($stmt->execute()) $msg = "Report approved. Pipeline completed.";
    }
    // ---- Senior Lab Tech: send the record back to the Lab Tech ----
    elseif ($_POST['action'] === 'send_back' && $user['role'] === 'Senior Lab Technologist') {
        $stmt = $conn->prepare("UPDATE lab_records SET test_results = NULL, tested_at = NULL, status = 'Initiated', senior_tech_id = NULL, generated_report = NULL, report_generated_at = NULL WHERE record_id = ?");
        $stmt->bind_param("i", $record_id);
        if ($stmt->execute()) $msg = "Record sent back to Lab Technologist.";
    }
}

// ============================================================
// Fetch records filtered by the logged-in user's role
// ============================================================
$base = "SELECT r.*, u1.username as clinician_name, u2.username as tech_name, u3.username as senior_tech_name
         FROM lab_records r
         LEFT JOIN users u1 ON r.clinician_id = u1.user_id
         LEFT JOIN users u2 ON r.lab_tech_id = u2.user_id
         LEFT JOIN users u3 ON r.senior_tech_id = u3.user_id
         WHERE ";

switch ($user['role']) {
    case 'Clinician':
        $sql = $base . "r.clinician_id = ? ORDER BY r.record_id DESC";
        break;
    case 'Lab Technologist':
        $sql = $base . "(r.lab_tech_id = ? OR r.status = 'Initiated') ORDER BY r.record_id DESC";
        break;
    case 'Senior Lab Technologist':
        $sql = $base . "(r.senior_tech_id = ? OR r.status IN ('Tested', 'Report Generated')) ORDER BY r.record_id DESC";
        break;
    case 'Doctor':
    case 'Lab Manager':
    case 'Head of Labs':
        $sql = $base . "(r.doctor_id = ? OR r.status IN ('Report Generated', 'Completed')) ORDER BY r.record_id DESC";
        break;
    default:
        $sql = $base . "1 = 0";
}

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $user['id']);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>MRC/UVRI/LSHTM Laboratory Workspace Platform</title>
    <link rel="stylesheet" href="cssstyle.css">
    <style>
        body { font-family: system-ui, sans-serif; background: #f7fafc; padding: 20px; }
        .dashboard-container { max-width: 1400px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .header-meta { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #edf2f7; padding-bottom: 15px; margin-bottom: 25px; }
        .badge { padding: 4px 12px; border-radius: 20px; color: white; font-weight: bold; }
        .badge-role { background: #3182ce; }
        .badge-status { background: #dd6b20; }
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th, .data-table td { border: 1px solid #e2e8f0; padding: 12px; text-align: left; vertical-align: top; }
        .report-box { background: #edf2f7; padding: 12px; border-radius: 4px; white-space: pre-wrap; }
        .stamp { font-size: 0.8rem; color: #718096; margin-top: 2px; }
        .action-textarea { width: 100%; min-height: 60px; padding: 8px; border: 1px solid #cbd5e0; border-radius: 4px; }
        .action-input { width: 100%; padding: 8px; border: 1px solid #cbd5e0; border-radius: 4px; }
        .action-btn { padding: 8px 16px; margin-top: 5px; }
        .dl-btn { display: inline-block; padding: 6px 12px; margin: 3px 2px 0 0; border-radius: 4px; text-decoration: none; color: #fff; font-size: 0.85rem; }
        .dl-pdf { background: #e53e3e; }
        .dl-csv { background: #38a169; }
        .dl-print { background: #805ad5; }
        .mini-form { border: 1px solid #e2e8f0; border-radius: 6px; padding: 10px; margin-bottom: 8px; background: #fafafa; }
        .mini-form .ftitle { font-weight: bold; font-size: 0.85rem; color: #4a5568; margin-bottom: 6px; }
    </style>
</head>
<body>
<div class="dashboard-container">
    <div class="header-meta">
        <div>
            <img class="header-logo" src="logo.png" alt="MRC/UVRI/LSHTM Uganda Research Unit">
            <h2>MRC/UVRI/LSHTM Laboratory Audit Platform</h2>
            <p><strong><?php echo htmlspecialchars($user['name']); ?></strong>
               <span class="badge badge-role"><?php echo htmlspecialchars($user['role']); ?></span></p>
        </div>
        <div>
            <?php if ($user['role'] === 'Clinician'): ?>
                <a href="create_record.php" style="color:#38a169; font-weight:bold;">+ New Audit Record</a> |
            <?php endif; ?>
            <a href="profile.php">My Profile</a> |
            <a href="logout.php" style="color:#e53e3e;">Logout</a>
        </div>
    </div>

    <?php if (!empty($msg)): ?>
        <div style="background:#c6f6d5; color:#22543d; padding:12px; border-radius:4px; margin-bottom:20px;"><?php echo $msg; ?></div>
    <?php endif; ?>

    <h3>Tracked Lab Audit Pipelines</h3>
    <table class="data-table">
        <thead>
            <tr>
                <th>Audit ID</th>
                <th>Participant</th>
                <th>Pipeline Data & Timestamps</th>
                <th>Status</th>
                <th>Actions / CRUD</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $row['record_id']; ?></td>
                        <td><strong><?php echo htmlspecialchars($row['participant_id'] ?? 'N/A'); ?></strong>
                            <div class="stamp">Tel: <?php echo htmlspecialchars($row['telephone'] ?? ''); ?></div>
                        </td>
                        <td>
                            <div><strong>Clinician Notes:</strong> <?php echo htmlspecialchars($row['clinical_notes'] ?? 'None'); ?>
                                <?php if (!empty($row['created_at'])): ?><div class="stamp">Created: <?php echo $row['created_at']; ?></div><?php endif; ?>
                            </div>
                            <div><strong>Test Results:</strong> <?php echo htmlspecialchars($row['test_results'] ?? 'Pending'); ?>
                                <?php if (!empty($row['tested_at'])): ?><div class="stamp">Tested: <?php echo $row['tested_at']; ?></div><?php endif; ?>
                            </div>
                            <?php if (!empty($row['generated_report'])): ?>
                                <div class="report-box"><strong>Final Report:</strong><br><?php echo nl2br(htmlspecialchars($row['generated_report'])); ?></div>
                                <?php if (!empty($row['report_generated_at'])): ?><div class="stamp">Report generated: <?php echo $row['report_generated_at']; ?></div><?php endif; ?>
                            <?php endif; ?>
                            <?php if (!empty($row['completed_at'])): ?><div class="stamp">Completed: <?php echo $row['completed_at']; ?></div><?php endif; ?>
                        </td>
                        <td><span class="badge badge-status"><?php echo $row['status']; ?></span></td>
                        <td>
                            <?php /* ---------- CLINICIAN: edit + delete own records ---------- */ ?>
                            <?php if ($user['role'] === 'Clinician'): ?>
                                <div class="mini-form">
                                    <div class="ftitle">Edit Record</div>
                                    <form method="POST">
                                        <input type="hidden" name="action" value="edit_record">
                                        <input type="hidden" name="record_id" value="<?php echo $row['record_id']; ?>">
                                        <input type="text" name="participant_id" class="action-input" value="<?php echo htmlspecialchars($row['participant_id'] ?? ''); ?>" placeholder="Participant ID" required>
                                        <input type="text" name="telephone" class="action-input" value="<?php echo htmlspecialchars($row['telephone'] ?? ''); ?>" placeholder="Telephone" required>
                                        <textarea name="clinical_notes" class="action-textarea"><?php echo htmlspecialchars($row['clinical_notes'] ?? ''); ?></textarea>
                                        <button type="submit" class="action-btn">Save Edit</button>
                                    </form>
                                    <form method="POST" onsubmit="return confirm('Delete this record? This cannot be undone.');">
                                        <input type="hidden" name="action" value="delete_record">
                                        <input type="hidden" name="record_id" value="<?php echo $row['record_id']; ?>">
                                        <button type="submit" class="action-btn" style="background:#e53e3e;">Delete</button>
                                    </form>
                                </div>
                            <?php endif; ?>

                            <?php /* ---------- LAB TECH: test, comment, send / edit results / delete pending ---------- */ ?>
                            <?php if ($user['role'] === 'Lab Technologist' && $row['status'] === 'Initiated'): ?>
                                <div class="mini-form">
                                    <div class="ftitle">Run Test, Comment & Send</div>
                                    <form method="POST">
                                        <input type="hidden" name="action" value="update_test_results">
                                        <input type="hidden" name="record_id" value="<?php echo $row['record_id']; ?>">
                                        <textarea name="test_results" class="action-textarea" placeholder="Test Results" required></textarea>
                                        <textarea name="tech_comment" class="action-textarea" placeholder="Lab Tech Comment"></textarea>
                                        <button type="submit" class="action-btn">Submit Results + Comment</button>
                                    </form>
                                    <form method="POST" onsubmit="return confirm('Delete this pending record?');">
                                        <input type="hidden" name="action" value="delete_record">
                                        <input type="hidden" name="record_id" value="<?php echo $row['record_id']; ?>">
                                        <button type="submit" class="action-btn" style="background:#e53e3e;">Delete</button>
                                    </form>
                                </div>
                            <?php elseif ($user['role'] === 'Lab Technologist' && $row['status'] === 'Tested' && $row['lab_tech_id'] === $user['id']): ?>
                                <div class="mini-form">
                                    <div class="ftitle">Edit Test Results</div>
                                    <form method="POST">
                                        <input type="hidden" name="action" value="edit_test_results">
                                        <input type="hidden" name="record_id" value="<?php echo $row['record_id']; ?>">
                                        <textarea name="test_results" class="action-textarea" required><?php echo htmlspecialchars($row['test_results'] ?? ''); ?></textarea>
                                        <textarea name="tech_comment" class="action-textarea" placeholder="New comment (optional)"></textarea>
                                        <button type="submit" class="action-btn">Save Edits</button>
                                    </form>
                                </div>
                            <?php endif; ?>

                            <?php /* ---------- SENIOR TECH: generate / edit / approve report + send back ---------- */ ?>
                            <?php if ($user['role'] === 'Senior Lab Technologist' && $row['status'] === 'Tested'): ?>
                                <div class="mini-form">
                                    <div class="ftitle">Generate Report</div>
                                    <form method="POST">
                                        <input type="hidden" name="action" value="generate_report">
                                        <input type="hidden" name="record_id" value="<?php echo $row['record_id']; ?>">
                                        <textarea name="generated_report" class="action-textarea" placeholder="Write Final Report" required></textarea>
                                        <textarea name="senior_comment" class="action-textarea" placeholder="Senior Comment"></textarea>
                                        <button type="submit" class="action-btn">Generate Report</button>
                                    </form>
                                </div>
                            <?php elseif ($user['role'] === 'Senior Lab Technologist' && $row['status'] === 'Report Generated'): ?>
                                <div class="mini-form">
                                    <div class="ftitle">Edit Report</div>
                                    <form method="POST">
                                        <input type="hidden" name="action" value="edit_report">
                                        <input type="hidden" name="record_id" value="<?php echo $row['record_id']; ?>">
                                        <textarea name="generated_report" class="action-textarea" required><?php echo htmlspecialchars($row['generated_report'] ?? ''); ?></textarea>
                                        <button type="submit" class="action-btn">Save Report</button>
                                    </form>
                                    <form method="POST">
                                        <input type="hidden" name="action" value="approve_report_senior">
                                        <input type="hidden" name="record_id" value="<?php echo $row['record_id']; ?>">
                                        <button type="submit" class="action-btn" style="background:#38a169;">Approve Report</button>
                                    </form>
                                </div>
                            <?php endif; ?>

                            <?php /* ---------- SENIOR TECH: send back (on tested or report generated) ---------- */ ?>
                            <?php if ($user['role'] === 'Senior Lab Technologist' && in_array($row['status'], ['Tested', 'Report Generated'])): ?>
                                <form method="POST" style="margin-top:6px;">
                                    <input type="hidden" name="action" value="send_back">
                                    <input type="hidden" name="record_id" value="<?php echo $row['record_id']; ?>">
                                    <button type="submit" class="action-btn" style="background:#e53e3e;">Send Back</button>
                                </form>
                            <?php endif; ?>

                            <?php /* ---------- DOWNLOAD / PRINT (viewers of a report) ---------- */ ?>
                            <?php if (!empty($row['generated_report'])): ?>
                                <div style="margin-top:8px;">
                                    <strong>Report:</strong><br>
                                    <a class="dl-btn dl-print" href="dashboard.php?print=1&id=<?php echo $row['record_id']; ?>" target="_blank">Print</a>
                                    <a class="dl-btn dl-pdf" href="dashboard.php?download=pdf&id=<?php echo $row['record_id']; ?>">PDF</a>
                                    <a class="dl-btn dl-csv" href="dashboard.php?download=csv&id=<?php echo $row['record_id']; ?>">CSV</a>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" style="text-align:center; padding:50px; color:#888;">
                        No records available for your role.<br><br>
                        <?php if ($user['role'] === 'Clinician'): ?>
                            <a href="create_record.php" style="color:#38a169; font-size:1.1rem;">Create First Record →</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
</body>
</html>
