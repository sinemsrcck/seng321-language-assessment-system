<?php
$page = 'dashboard';
$path_prefix = '../';

require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/header.php';

$userId = (int)($_SESSION['user']['id'] ?? 0);

/* ===== 1. RECENT ATTEMPTS (GÜNCELLENDİ) ===== */
try {
  
    $stmt = $pdo->prepare("
        SELECT id, type, part, status, started_at, duration_seconds 
        FROM assessment_attempts 
        WHERE user_id = ? 
        ORDER BY id DESC 
        LIMIT 10
    ");
    $stmt->execute([$userId]);
    $attempts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $attempts = []; 
}

/* ===== 2. ASSIGNMENTS (GÜNCELLENDİ) ===== */
try {
    $as = $pdo->prepare("
        SELECT 
            a.id, 
            a.title, 
            a.due_date, 
            u.name AS instructor_name
        FROM assignments a
        JOIN users u ON u.id = a.instructor_id
        JOIN class_members cm ON cm.class_id = a.class_id
        WHERE cm.student_id = ?
        AND a.is_published = 1
        ORDER BY a.created_at DESC
    ");
    $as->execute([$userId]);
    $pendingAssignments = $as->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $pendingAssignments = [];
}

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?>

<div style="color: white; padding: 20px;">
    <h2>Learner Dashboard</h2>
    <p>Welcome, <b><?= h($_SESSION["user"]["name"] ?? "Badem") ?></b></p>

    <div style="border:1px solid #444; border-radius:12px; padding:15px; margin:20px 0; background: rgba(255,255,255,0.05);">
        <h3 style="color: #ff4d94;">Your Assignments</h3>
        <?php if (empty($pendingAssignments)): ?>
  <p style="opacity:0.7;">You have no assignments right now.</p>
<?php else: ?>
  <?php foreach ($pendingAssignments as $a): ?>
    <div style="border:1px solid #555;border-radius:10px;padding:10px;margin:10px 0;">
      <b><?= h($a['title'] ?? 'Assignment') ?></b><br>
      Instructor: <?= h($a['instructor_name'] ?? '-') ?><br>
      Due: <?= h($a['due_date'] ?? '-') ?>
    </div>
  <?php endforeach; ?>
<?php endif; ?>


            
    </div>

    <div style="border:1px solid #444; border-radius:12px; padding:15px; background: rgba(255,255,255,0.05);">
        <h3 style="color: #00d1ff;">Your Recent Attempts</h3>
        <?php if (empty($attempts)): ?>
            <p style="opacity:0.7;">No attempts recorded yet.</p>
        <?php else: ?>
            <table style="width:100%; border-collapse:collapse;">
                <tr style="text-align:left; border-bottom:1px solid #444;">
                    <th style="padding:10px;">Type</th>
                    <th>Status</th>
                    <th>Date</th>
                </tr>
                <?php foreach ($attempts as $a): ?>
                <tr style="border-bottom:1px solid #333;">
                    <td style="padding:10px;"><?= h($a['type']) ?></td>
                    <td><b style="color:#00d1ff;"><?= h($a['status']) ?></b></td>
                    <td><?= h($a['started_at']) ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>