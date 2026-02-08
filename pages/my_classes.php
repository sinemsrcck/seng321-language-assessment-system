<?php
$page = 'classes';
$path_prefix = '../';

require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/header.php';

$userId = (int)($_SESSION['user']['id'] ?? 0);

try {
    $stmt = $pdo->prepare("
        SELECT 
            c.id,
            c.title, -- 'name' yerine 'title' yapıldı
            c.class_code,
            u.name AS instructor_name
        FROM class_members cm
        JOIN classes c ON c.id = cm.class_id
        JOIN users u ON u.id = c.instructor_id
        WHERE cm.student_id = ? -- 'user_id' yerine 'student_id' deniyoruz
    ");
    $stmt->execute([$userId]);
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "<div style='color:red; padding:20px;'>Veritabanı hatası: " . htmlspecialchars($e->getMessage()) . "</div>";
    $classes = [];
}

function h($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}
?>

<div class="page-container" style="color:white; padding:20px;">
    <h2>My Classes</h2>
    <?php if (empty($classes)): ?>
        <p>You are not enrolled in any class..</p>
    <?php else: ?>
        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap:20px;">
            <?php foreach ($classes as $c): ?>
                <div style="border:1px solid #444; padding:15px; border-radius:10px; background:rgba(255,255,255,0.05);">
                    <h3>Class Name: <?= h($c['title']) ?></h3>
                    <p>Code: <b><?= h($c['class_code']) ?></b></p>
                    <p>Instructor: <?= h($c['instructor_name']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>