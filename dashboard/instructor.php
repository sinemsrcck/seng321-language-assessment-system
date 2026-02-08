<?php
$page = 'dashboard';
$path_prefix = '../';

require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/header.php';

/**
 * XSS-safe output
 */
function h($s) {
  return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

/**
 * Role check (Instructor / Admin only)
 */
$role = strtolower(trim($_SESSION["user"]["role"] ?? ""));
if ($role !== "instructor" && $role !== "admin") {
  header("Location: /Seng321_Final/dashboard/learner.php");
  exit;
}

/**
 * Fetch assessment results with student name
 * (assessment_attempts is used ONLY as a relational bridge)
 */
$stmt = $pdo->prepare("
  SELECT
    a.id,
    u.name AS student_name,
    a.category,
    a.level,
    a.started_at,
    a.submitted_at
  FROM assessments a
  JOIN users u ON u.id = a.user_id
  ORDER BY a.started_at DESC
");

$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);


$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- ================== PAGE CONTENT ================== -->

<h2>Instructor Dashboard</h2>

<p>
  Welcome,
  <b><?= h($_SESSION["user"]["name"] ?? "Instructor") ?></b>
</p>

<hr style="margin:18px 0;">

<h3>Recent Assessment Results</h3>

<h3>Assessments Overview</h3>

<?php if (!$rows): ?>
  <p style="opacity:.7;">No assessments found.</p>
<?php else: ?>
  <div style="overflow-x:auto;">
    <table style="width:100%; border-collapse:collapse;">
      <thead>
        <tr>
          <th style="padding:8px;border-bottom:1px solid #ddd;">ID</th>
          <th style="padding:8px;border-bottom:1px solid #ddd;">Student</th>
          <th style="padding:8px;border-bottom:1px solid #ddd;">Category</th>
          <th style="padding:8px;border-bottom:1px solid #ddd;">Level</th>
          <th style="padding:8px;border-bottom:1px solid #ddd;">Started At</th>
          <th style="padding:8px;border-bottom:1px solid #ddd;">Submitted At</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td style="padding:8px;border-bottom:1px solid #f0f0f0;">
              <?= (int)$r["id"] ?>
            </td>
            <td style="padding:8px;border-bottom:1px solid #f0f0f0;">
              <?= h($r["student_name"]) ?>
            </td>
            <td style="padding:8px;border-bottom:1px solid #f0f0f0;">
              <?= h($r["category"]) ?>
            </td>
            <td style="padding:8px;border-bottom:1px solid #f0f0f0;">
              <?= h($r["level"]) ?>
            </td>
            <td style="padding:8px;border-bottom:1px solid #f0f0f0;">
              <?= h($r["started_at"]) ?>
            </td>
            <td style="padding:8px;border-bottom:1px solid #f0f0f0;">
              <?= h($r["submitted_at"] ?? "-") ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>


<?php require_once __DIR__ . '/../includes/footer.php'; ?>
