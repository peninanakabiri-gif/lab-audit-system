<?php
// profile.php - Professional user profile (view + edit name/phone + upload photo)
session_start();
require_once 'configdb.php';

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}
$user = $_SESSION['user'];

$msg = "";
$err = "";

$stmt = $conn->prepare("SELECT user_id, username, telephone, role, photo FROM users WHERE user_id = ?");
$stmt->bind_param("s", $user['id']);
$stmt->execute();
$prof = $stmt->get_result()->fetch_assoc();
if (!$prof) {
    header("Location: logout.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'update_profile';

    if ($action === 'upload_photo') {
        if (empty($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
            $err = "Please choose an image file to upload.";
        } else {
            $tmp = $_FILES['photo']['tmp_name'];
            $size = $_FILES['photo']['size'];
            $info = @getimagesize($tmp);
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
            if ($info === false || !isset($allowed[$info['mime']])) {
                $err = "Only JPG, PNG, GIF or WEBP images are allowed.";
            } elseif ($size > 2 * 1024 * 1024) {
                $err = "Image is too large. Maximum size is 2 MB.";
            } else {
                $ext = $allowed[$info['mime']];
                $safeId = preg_replace('/[^A-Za-z0-9]/', '', $user['id']);
                $name = $safeId . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
                $dir = __DIR__ . '/uploads/';
                if (!is_dir($dir)) {
                    @mkdir($dir, 0777, true);
                }
                if (move_uploaded_file($tmp, $dir . $name)) {
                    if (!empty($prof['photo'])) {
                        $old = $dir . basename($prof['photo']);
                        if (is_file($old)) @unlink($old);
                    }
                    $upd = $conn->prepare("UPDATE users SET photo = ? WHERE user_id = ?");
                    $upd->bind_param("ss", $name, $user['id']);
                    $upd->execute();
                    $prof['photo'] = $name;
                    $msg = "Photo updated successfully.";
                } else {
                    $err = "Photo upload failed. Please try again.";
                }
            }
        }
    } elseif ($action === 'remove_photo') {
        if (!empty($prof['photo'])) {
            $old = __DIR__ . '/uploads/' . basename($prof['photo']);
            if (is_file($old)) @unlink($old);
            $upd = $conn->prepare("UPDATE users SET photo = NULL WHERE user_id = ?");
            $upd->bind_param("s", $user['id']);
            $upd->execute();
            $prof['photo'] = null;
            $msg = "Photo removed.";
        }
    } else {
        $uname = trim($_POST['username']);
        $telephone = trim($_POST['telephone'] ?? '');
        if ($uname === '') {
            $err = "Name cannot be empty.";
        } elseif ($telephone !== '' && !preg_match('/^[0-9+\-() ]{9,20}$/', $telephone)) {
            $err = "Please enter a valid phone number.";
        } else {
            $upd = $conn->prepare("UPDATE users SET username = ?, telephone = ? WHERE user_id = ?");
            $upd->bind_param("sss", $uname, $telephone, $user['id']);
            if ($upd->execute()) {
                $_SESSION['user']['name'] = $uname;
                $prof['username'] = $uname;
                $prof['telephone'] = $telephone;
                $msg = "Profile updated successfully.";
            } else {
                $err = "Update failed. Please try again.";
            }
        }
    }
}

// Initials avatar from the display name (fallback when no photo)
$nameParts = preg_split('/\s+/', trim($prof['username']));
$initials = strtoupper(substr($nameParts[0], 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));
$photoPath = (!empty($prof['photo']) && is_file(__DIR__ . '/uploads/' . basename($prof['photo']))) ? 'uploads/' . basename($prof['photo']) : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Profile - MRC/UVRI/LSHTM Lab Audit</title>
    <link rel="stylesheet" href="cssstyle.css">
    <style>
        .profile-card {
            max-width: 520px;
            margin: 40px auto;
            border-radius: var(--radius);
            background: #fff;
            box-shadow: var(--shadow);
            overflow: hidden;
        }
        .pc-banner {
            height: 110px;
            background: linear-gradient(135deg, var(--brand-deep), var(--brand-2));
            display: flex;
            align-items: flex-end;
            justify-content: center;
        }
        .pc-avatar {
            width: 96px; height: 96px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--brand-2), var(--brand));
            color: #fff;
            font-size: 2rem;
            font-weight: 700;
            display: flex; align-items: center; justify-content: center;
            overflow: hidden;
            border: 4px solid #fff;
            transform: translateY(48px);
            box-shadow: 0 8px 18px -6px rgba(29, 78, 216, 0.5);
            font-family: Consolas, Menlo, monospace;
        }
        .pc-avatar img {
            width: 100%; height: 100%;
            object-fit: cover;
        }
        .pc-body {
            padding: 60px 28px 24px;
            text-align: center;
        }
        .pc-body h2 {
            margin: 0;
        }
        .pc-role {
            display: inline-block;
            margin-top: 8px;
            padding: 4px 14px;
            border-radius: 20px;
            color: #fff;
            font-size: 0.82rem;
            font-weight: 600;
            background: #3182ce;
        }
        .pc-role.r-clinician { background: #2f855a; }
        .pc-role.r-tech { background: #2b6cb0; }
        .pc-role.r-senior { background: #6b46c1; }
        .pc-role.r-doctor { background: #c05621; }
        .pc-role.r-manager { background: #975a16; }
        .pc-role.r-head { background: #2c5282; }
        .pc-role.r-admin { background: #c53030; }

        .pc-rows {
            margin: 22px 0 6px;
            text-align: left;
        }
        .pc-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 4px;
            border-bottom: 1px solid var(--border);
            font-size: 0.95rem;
        }
        .pc-row:last-child { border-bottom: none; }
        .pc-label { color: var(--muted); font-weight: 600; }
        .pc-value { color: var(--ink); font-weight: 500; word-break: break-all; }

        .pc-edit {
            margin-top: 14px;
            padding: 18px;
            background: #f8fafc;
            border: 1px solid var(--border);
            border-radius: 10px;
            text-align: left;
        }
        .pc-edit label { margin: 10px 0 5px; }

        .pc-actions {
            display: flex;
            justify-content: center;
            gap: 18px;
            margin: 18px 0 4px;
            font-size: 0.92rem;
        }
    </style>
</head>
<body>
<div class="bg-slider">
    <div class="bg-slide" style="background-image:url('images/uvri10.jpg');"></div>
</div>
<div class="bg-overlay"></div>

<div class="profile-card">
    <div class="pc-banner">
        <div class="pc-avatar">
            <?php if ($photoPath): ?>
                <img src="<?php echo htmlspecialchars($photoPath); ?>" alt="<?php echo htmlspecialchars($prof['username']); ?>">
            <?php else: ?>
                <?php echo htmlspecialchars($initials); ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="pc-body">
        <h2><?php echo htmlspecialchars($prof['username']); ?></h2>
        <?php
        $roleClass = [
            'Clinician' => 'r-clinician',
            'Lab Technologist' => 'r-tech',
            'Senior Lab Technologist' => 'r-senior',
            'Doctor' => 'r-doctor',
            'Lab Manager' => 'r-manager',
            'Head of Labs' => 'r-head',
            'Admin' => 'r-admin',
        ];
        ?>
        <span class="pc-role <?php echo $roleClass[$prof['role']] ?? ''; ?>"><?php echo htmlspecialchars($prof['role']); ?></span>

        <div class="pc-rows">
            <div class="pc-row"><span class="pc-label">User ID</span><span class="pc-value"><?php echo htmlspecialchars($prof['user_id']); ?></span></div>
            <div class="pc-row"><span class="pc-label">Phone</span><span class="pc-value"><?php echo htmlspecialchars($prof['telephone'] ?? '—'); ?></span></div>
        </div>

        <?php if (!empty($msg)): ?>
            <div class="alert alert-success"><?php echo $msg; ?></div>
        <?php endif; ?>
        <?php if (!empty($err)): ?>
            <div class="alert alert-error"><?php echo $err; ?></div>
        <?php endif; ?>

        <div class="pc-edit">
            <strong style="font-size:0.95rem; color:var(--brand-deep);">Profile Photo</strong>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="upload_photo">
                <label>Choose a photo (JPG, PNG, GIF or WEBP - max 2 MB)</label>
                <input type="file" name="photo" accept="image/jpeg,image/png,image/gif,image/webp" required>
                <button type="submit">Upload Photo</button>
            </form>
            <?php if ($photoPath): ?>
                <form method="POST" onsubmit="return confirm('Remove your profile photo?');" style="margin-top:6px;">
                    <input type="hidden" name="action" value="remove_photo">
                    <button type="submit" style="background:#dc2626;">Remove Photo</button>
                </form>
            <?php endif; ?>
        </div>

        <div class="pc-edit">
            <strong style="font-size:0.95rem; color:var(--brand-deep);">Edit Profile</strong>
            <form method="POST">
                <label>Full Name</label>
                <input type="text" name="username" value="<?php echo htmlspecialchars($prof['username']); ?>" required>
                <label>Phone Number</label>
                <input type="tel" name="telephone" value="<?php echo htmlspecialchars($prof['telephone'] ?? ''); ?>" placeholder="e.g. 0771 234 567">
                <button type="submit">Save Changes</button>
            </form>
        </div>

        <div class="pc-actions">
            <a href="dashboard.php">← Back to Dashboard</a>
            <a href="eset_password.php">Change Password</a>
        </div>
    </div>
</div>

<script src="bg-slider.js"></script>
</body>
</html>
