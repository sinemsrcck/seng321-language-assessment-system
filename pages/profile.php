<?php
session_start();
require_once __DIR__ . '/../config/db.php';

$page = 'profile';
$path_prefix = '../';
$base = "/Seng321_Final";

if (!isset($_SESSION['user'])) {
    header("Location: {$base}/login_part/index.php");
    exit;
}

$userId = (int)$_SESSION['user']['id'];

/* ===== MESSAGE BUCKETS ===== */
$profileMessage = "";
$educationMessage = "";
$passwordMessage = "";
$passwordError = "";

/* ===== USER FETCH ===== */
$stmt = $pdo->prepare("
    SELECT id, name, email, password_hash, password_plain, education_level, institution
    FROM users 
    WHERE id = ? 
    LIMIT 1
");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header("Location: {$base}/login_part/logout.php");
    exit;
}

/* ===== UPDATE PERSONAL INFO ===== */
if (isset($_POST['update_info'])) {
    $name = trim($_POST['name'] ?? '');

    if ($name === '') {
        $profileMessage = "Name cannot be empty.";
    } else {
        $stmt = $pdo->prepare("UPDATE users SET name = ? WHERE id = ?");
        $stmt->execute([$name, $userId]);

        $_SESSION['user']['name'] = $name;
        $user['name'] = $name;

        $profileMessage = "Profile updated successfully.";
    }
}

/* ===== UPDATE EDUCATION INFO ===== */
if (isset($_POST['update_education'])) {
    $level = $_POST['education_level'] ?? null;
    $institution = trim($_POST['institution'] ?? '');

    $stmt = $pdo->prepare("
        UPDATE users 
        SET education_level = ?, institution = ?
        WHERE id = ?
    ");
    $stmt->execute([
        $level ?: null,
        $institution !== '' ? $institution : null,
        $userId
    ]);

    $user['education_level'] = $level;
    $user['institution'] = $institution;

    $educationMessage = "Education information updated successfully.";
}

/* ===== CHANGE PASSWORD (PASSWORD_PLAIN FIXED) ===== */
if (isset($_POST['change_password'])) {
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    // ❗ current password kontrolü:
    // önce hash ile dene, olmazsa plain ile fallback
    $currentOk = password_verify($current, $user['password_hash']) 
                 || $current === $user['password_plain'];

    if (!$currentOk) {
        $passwordError = "Current password is incorrect.";
    } elseif (strlen($new) < 6) {
        $passwordError = "New password must be at least 6 characters.";
    } elseif ($new !== $confirm) {
        $passwordError = "New passwords do not match.";
    } else {
        $newHash = password_hash($new, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("
            UPDATE users 
            SET password_hash = ?, password_plain = ?
            WHERE id = ?
        ");
        $stmt->execute([$newHash, $new, $userId]);

        if ($stmt->rowCount() === 1) {
            $passwordMessage = "Password successfully changed.";
            $user['password_hash']  = $newHash;
            $user['password_plain'] = $new;
        } else {
            $passwordError = "Password update failed.";
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="profile-page">
    <link rel="stylesheet" href="../assets/style.css">
    <div class="page-title">
        <h2>My Profile</h2>
    </div>

    <div class="profile-grid">

        <!-- PERSONAL INFO -->
        <section class="card">
            <div class="card-header"><h3>Personal Information</h3></div>

            <?php if ($profileMessage): ?>
                <div class="alert success"><?= htmlspecialchars($profileMessage) ?></div>
            <?php endif; ?>

            <form method="POST" class="form">
                <div class="form-row">
                    <label class="form-label">Full Name</label>
                    <input class="form-input" type="text" name="name"
                           value="<?= htmlspecialchars($user['name']) ?>" required>
                </div>

                <div class="form-row">
                    <label class="form-label">Email</label>
                    <input class="form-input" type="email"
                           value="<?= htmlspecialchars($user['email']) ?>" disabled>
                </div>
                <br>
                <button class="btn primary" type="submit" name="update_info">
                    Update Profile
                </button>
            </form>
        </section>

        <!-- EDUCATION INFO -->
        <section class="card">
            <div class="card-header"><h3>Education Information</h3></div>

            <?php if ($educationMessage): ?>
                <div class="alert success"><?= htmlspecialchars($educationMessage) ?></div>
            <?php endif; ?>

            <form method="POST" class="form">
                <div class="form-row">
                    <label class="form-label">Education Level</label>
                    <select class="form-input" name="education_level">
                        <option value="">— Select —</option>
                        <?php foreach (['High School','Undergraduate','Graduate','Other'] as $lvl): ?>
                            <option value="<?= $lvl ?>" <?= ($user['education_level'] === $lvl) ? 'selected' : '' ?>>
                                <?= $lvl ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-row" >
                    <label class="form-label">Institution</label>
                    <input class="form-input" type="text" name="institution"
                           value="<?= htmlspecialchars($user['institution'] ?? '') ?>">
                </div>
    
                <button class="btn primary" type="submit" name="update_education">
                    Save Education Info
                </button>
            </form>
        </section>

        <!-- CHANGE PASSWORD -->
        <section class="card">
            <div class="card-header"><h3>Change Password</h3></div>

            <?php if ($passwordMessage): ?>
    <div class="alert success" style="colr:green;">
        <?= htmlspecialchars($passwordMessage) ?>
    </div>
<?php endif; ?>

<?php if ($passwordError): ?>
    <div class="alert error" style="color:red;">
        <?= htmlspecialchars($passwordError) ?>
    </div>
<?php endif; ?>


            <form method="POST" class="form">
                <div class="form-row">
                    <label class="form-label">Current password</label>
                    <input class="form-input" type="password" name="current_password" required>
                </div>

                <div class="form-row">
                    <label class="form-label">New password</label>
                    <input class="form-input" type="password" name="new_password" required>
                </div>

                <div class="form-row">
                    <label class="form-label">Confirm new password</label>
                    <input class="form-input" type="password" name="confirm_password" required>
                </div>
                <br>
                <button class="btn" type="submit" name="change_password">
                    Change Password
                </button>
            </form>
        </section>

    </div>
    <script>
        setTimeout(() => { const alert = document.querySelector('.alert.success, .alert.error');
        if (alert) { alert.style.opacity = '0'; 
         alert.style.transition = 'opacity 3s ease'; 
         setTimeout(() => alert.remove(), 400); } }, 3000);
      </script>

    <div class="profile-footer">
        <a class="link" href="<?= $base ?>/dashboard/instructor.php">← Back to Dashboard</a>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
