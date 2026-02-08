<?php
require_once __DIR__ . "/../includes/auth_guard.php";
require_once __DIR__ . "/../config/db.php";

$role = strtoupper($_SESSION["user"]["role"] ?? "");
if ($role !== "LEARNER") { http_response_code(403); die("403 Forbidden (Learner only)"); }

$path_prefix = "../";
$page = "ai_coach";
require_once __DIR__ . "/../includes/header.php";

$user_id = (int)($_SESSION["user"]["id"] ?? 0);
if ($user_id <= 0) die("No session user");

// Kullanıcının son testini bul
$latest = $pdo->prepare("
  SELECT ar.assessment_id, ar.score_percent, ar.cefr_estimate, ar.created_at,
         a.category, a.level AS assessment_level
  FROM assessment_results ar
  JOIN assessments a ON a.id = ar.assessment_id
  WHERE a.user_id = ?
  ORDER BY ar.created_at DESC
  LIMIT 1
");
$latest->execute([$user_id]);
$lastResult = $latest->fetch(PDO::FETCH_ASSOC);

if (!$lastResult) { ?>
  <h2>AI Coach</h2>
  <div class="card" style="padding:16px;">
    <p>No assessment result found yet. Take a test first to get recommendations.</p>
    <a class="btn" href="<?= $path_prefix ?>pages/tests.php">Go to Tests</a>
  </div>
  <?php require_once __DIR__ . "/../includes/footer.php"; exit; ?>
<?php }

// AI üretimi (GERÇEK GEMINI)
require_once __DIR__ . "/ai_coach_learner.php";

// DB’de en yeni recommendation
$lastAssessmentId = (int)$lastResult["assessment_id"];

$recSel = $pdo->prepare("SELECT * FROM ai_recommendations WHERE user_id=? ORDER BY created_at DESC LIMIT 1");
$recSel->execute([$user_id]);
$rec = $recSel->fetch(PDO::FETCH_ASSOC);

$recBased = $rec ? (int)($rec["based_on_assessment_id"] ?? 0) : 0;

// test değiştiyse yeni üret
if ($lastAssessmentId > 0 && (!$rec || $recBased !== $lastAssessmentId)) {
  $gen = ai_coach_generateAndStore($pdo, $user_id); // <-- gerçek AI burada çağrılır
  // istersen debug:
  // echo "<pre>"; var_dump($gen); echo "</pre>";
  $recSel->execute([$user_id]);
  $rec = $recSel->fetch(PDO::FETCH_ASSOC);
}

$items = [];
if ($rec) {
  $itQ = $pdo->prepare("
    SELECT category, item_title, item_url, resource_kind, reason, priority
    FROM ai_recommendation_items
    WHERE recommendation_id=?
    ORDER BY priority ASC, id ASC
  ");
  $itQ->execute([(int)$rec["id"]]);
  $items = $itQ->fetchAll(PDO::FETCH_ASSOC);
}

// ekranda CEFR göster
$baseCefr = $lastResult["cefr_estimate"] ?: ($lastResult["assessment_level"] ?: "A2");
?>

<h2>AI Coach</h2>

<div class="card" style="padding:16px; margin-bottom:14px;">
  <h3 style="margin-top:0;">Your latest snapshot</h3>
  <ul style="margin:0; padding-left:18px;">
    <li><b>Category:</b> <?= htmlspecialchars($lastResult["category"]) ?></li>
    <li><b>Score:</b> <?= htmlspecialchars($lastResult["score_percent"]) ?>%</li>
    <li><b>CEFR estimate:</b> <?= htmlspecialchars($baseCefr) ?></li>
    <li><b>Date:</b> <?= htmlspecialchars($lastResult["created_at"]) ?></li>
  </ul>
</div>

<?php if ($rec): ?>
  <div class="card" style="padding:16px; margin-bottom:14px;">
    <h3 style="margin-top:0;">Recommendations</h3>
    <p style="color:#cbd5e1;"><?= htmlspecialchars($rec["summary"] ?? "") ?></p>
  </div>

  <div class="card" style="padding:16px;">
    <h3 style="margin-top:0;">Suggested resources</h3>

    <?php if (empty($items)): ?>
      <p style="color:#9ca3af;">No items returned from AI.</p>
    <?php else: ?>
      <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap:14px;">
        <?php foreach ($items as $it): ?>
          <div style="background: rgba(0,0,0,0.2); padding: 15px; border-radius: 12px; border:1px solid rgba(255,255,255,0.08);">
            <div style="font-size:12px; color:#9ca3af; margin-bottom:6px;">
              <?= htmlspecialchars($it["category"]) ?> • <?= htmlspecialchars($it["resource_kind"] ?? "PRACTICE") ?> • Priority <?= (int)$it["priority"] ?>
            </div>

            <div style="font-size: 1rem; font-weight:700; margin-bottom:6px;">
              <?= htmlspecialchars($it["item_title"] ?? $it["category"]) ?>
            </div>

            <div style="font-size: 0.85rem; color: var(--text-muted); margin-bottom:10px;">
              <?= htmlspecialchars($it["reason"] ?? "") ?>
            </div>

            <?php if (!empty($it["item_url"])): ?>
              <a href="<?= htmlspecialchars($it["item_url"]) ?>" target="_blank" class="btn btn-sm" style="margin-top:6px;">
                Open Resource
              </a>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . "/../includes/footer.php"; ?>
