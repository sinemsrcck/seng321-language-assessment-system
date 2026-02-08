<?php
$page = 'ai';
$path_prefix = '../';

require_once '../includes/auth_guard.php';
require_once '../config/db.php';
require_once '../includes/ai_service.php';
require_once '../includes/header.php';

$user_id = (int)($_SESSION["user"]["id"] ?? 0);
if ($user_id <= 0) {
  http_response_code(401);
  die("Unauthorized");
}

/**
 * 1) DB’den son recommendation çek
 */
$stmt = $pdo->prepare("
  SELECT *
  FROM ai_recommendations
  WHERE user_id = ?
  ORDER BY created_at DESC
  LIMIT 1
");
$stmt->execute([$user_id]);
$rec = $stmt->fetch(PDO::FETCH_ASSOC);

/**
 * 2) Yoksa üret ve tekrar çek
 */
if (!$rec) {
  if (function_exists('generateAndStoreAiCoachPlan')) {
    generateAndStoreAiCoachPlan($pdo, $user_id);
  }

  $stmt->execute([$user_id]);
  $rec = $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * 3) Items çek
 */
$items = [];
if ($rec) {
  $q = $pdo->prepare("
    SELECT *
    FROM ai_recommendation_items
    WHERE recommendation_id = ?
    ORDER BY priority ASC, id ASC
  ");
  $q->execute([(int)$rec["id"]]);
  $items = $q->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * 4) UI datasına çevir
 */
$daily_plan = [];
foreach ($items as $it) {
  $prio = (int)($it["priority"] ?? 3);
  $prioStr = ($prio <= 2) ? "High" : (($prio == 3) ? "Medium" : "Low");

  $title = trim((string)($it["reason"] ?? ""));
  if ($title === "") {
    $title = "Practice " . strtolower((string)($it["category"] ?? "skill"));
  }

  $daily_plan[] = [
    "title" => $title,
    "duration" => "15 min",
    "priority" => $prioStr,
    "type" => (string)($it["category"] ?? "Practice"),
  ];
}

/**
 * resources: şimdilik boş (istersen resources tablosu ile join ekleriz)
 */
// 5) Resources (DB’den çek)
$resources = [];
if ($rec) {
  // resources tablosu sende farklı isimdeyse burada değiştir:
  // örn: ai_resources / learning_resources vs.
  $rq = $pdo->prepare("
    SELECT
      r.id,
      r.title,
      r.description,
      r.type,
      r.url,
      ri.category,
      ri.priority
    FROM ai_recommendation_items ri
    JOIN resources r ON r.id = ri.resource_id
    WHERE ri.recommendation_id = ?
      AND ri.resource_id IS NOT NULL
    ORDER BY ri.priority ASC, ri.id ASC
  ");
  $rq->execute([(int)$rec["id"]]);
  $resources = $rq->fetchAll(PDO::FETCH_ASSOC);
}

$aiData = [
  "insight_text" => $rec["summary"] ?? "No insight available.",
  "focus_area"   => "Focus: " . ($rec["cefr_level"] ?? "A1"),
  "daily_plan"   => $daily_plan,
  "resources"    => array_map(function($r){
    return [
      "title" => $r["title"] ?? "Resource",
      "description" => $r["description"] ?? "",
      "type" => $r["type"] ?? ($r["category"] ?? "Resource"),
      "url" => $r["url"] ?? null
    ];
  }, $resources)
];
$aiData['resources'] = array_map(function($r){
  return [
    'title' => $r['title'],
    'description' => $r['category'] . ' • ' . $r['resource_kind'],
    'type' => $r['resource_kind'],
    'url' => $r['url']
  ];
}, $resources);



/**
 * Sayfada “Demo Mode” banner’ı gösterelim mi?
 * - DB’de recommendation varsa gösterme
 * - DB boşsa ve AI_MODE mock ise göster
 */
$showDemoBanner = (!$rec && (defined('AI_MODE') && AI_MODE === 'mock'));
?>

<div style="text-align: center; margin-bottom: 40px;">
  <h1 style="background: linear-gradient(to right, #38bdf8, #818cf8); -webkit-background-clip: text; -webkit-text-fill-color: transparent; font-size: 2.5rem;">
    AI Smart Coach
  </h1>
  <p style="color: var(--text-muted);">Analyzing your recent performance to build your personalized path.</p>
</div>

<div class="dashboard-grid">
  <!-- AI Insight -->
  <section class="card grid-col-2" style="position: relative; overflow: hidden;">
    <div style="position: absolute; top: -10px; right: -10px; opacity: 0.1;">
      <svg width="200" height="200" viewBox="0 0 24 24" fill="white">
        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z" />
      </svg>
    </div>

    <h2>Diagnostic Insight</h2>

    <?php if ($showDemoBanner): ?>
      <div style="margin-bottom: 10px; padding: 10px; background: rgba(255, 193, 7, 0.1); border-left: 4px solid #ffc107; border-radius: 4px; color: #ffc107;">
        <strong>⚠ Demo Mode:</strong> AI service is unavailable. Showing fallback recommendations.
      </div>
    <?php endif; ?>

    <p style="font-size: 1.1rem; line-height: 1.8;">
      <?php echo htmlspecialchars($aiData['insight_text'] ?? 'No insight available.'); ?>
    </p>

    <div style="margin-top: 20px; padding: 15px; background: rgba(56, 189, 248, 0.1); border-left: 4px solid var(--accent-color); border-radius: 4px;">
      <strong>Focus Area:</strong> <?php echo htmlspecialchars($aiData['focus_area'] ?? 'General Practice'); ?>
    </div>
  </section>

  <!-- Daily Plan -->
  <section class="card">
    <h2>Today's AI Plan (Personalized)</h2>

    <ul style="margin-top: 10px;">
      <?php if (empty($aiData['daily_plan'])): ?>
        <li style="padding: 15px 0; color: var(--text-muted);">
          No personalized plan available yet.
        </li>
      <?php else: ?>
        <?php foreach ($aiData['daily_plan'] as $recItem): ?>
          <?php
            $color = 'var(--text-muted)';
            if ($recItem['priority'] === 'High') $color = 'var(--danger)';
            if ($recItem['priority'] === 'Medium') $color = 'var(--secondary-color)';
            if ($recItem['priority'] === 'Low') $color = 'var(--success)';
          ?>

          <li class="todo-item" style="border: none; padding: 15px 0; display: flex; justify-content: space-between; align-items: center;">
            <div>
              <span style="display: flex; align-items: center; gap: 10px;">
                <span style="width: 10px; height: 10px; background: <?php echo $color; ?>; border-radius: 50%;"></span>
                <strong style="font-size: 1rem;"><?php echo htmlspecialchars($recItem['title']); ?></strong>
              </span>
              <span style="font-size: 0.85rem; color: var(--text-muted); margin-left: 20px;">
                Duration: <?php echo htmlspecialchars($recItem['duration']); ?> • Focus: <?php echo htmlspecialchars(ucfirst($recItem['type'])); ?>
              </span>
            </div>

            <!-- To-do entegrasyonu -->
            <form action="todo.php" method="POST" style="margin: 0;">
              <input type="hidden" name="task_text" value="<?php echo htmlspecialchars($recItem['title']); ?>">
              <input type="hidden" name="priority" value="<?php echo htmlspecialchars($recItem['priority']); ?>">
              <button type="submit" name="add" class="btn btn-sm" style="border: 1px solid var(--border-color); background: rgba(255,255,255,0.05);">
                + Add to List
              </button>
            </form>
          </li>
        <?php endforeach; ?>
      <?php endif; ?>
    </ul>

    <div style="text-align: center; margin-top: 15px; font-size: 0.9rem; color: var(--text-muted);">
      Accepting a task adds it directly to your To-Do List module.
    </div>
  </section>

 <!-- Content Recommendations -->
<section class="card grid-col-2">
  <h2>Recommended Resources</h2>

  <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 15px;">

    <?php if (empty($aiData['resources'])): ?>
      <div style="padding: 15px; color: var(--text-muted);">
        No resources available yet.
      </div>
    <?php else: ?>
      <?php foreach ($aiData['resources'] as $res): ?>
        <div style="background: rgba(0,0,0,0.2); padding: 15px; border-radius: 8px; border:1px solid var(--border-color);">
          
          <h3 style="font-size: 1rem; margin-bottom: 6px;">
            <?php echo htmlspecialchars($res['title']); ?>
          </h3>

          <p style="font-size: 0.8rem; color: var(--text-muted); margin-bottom: 10px;">
            <?php echo htmlspecialchars($res['description']); ?>
          </p>

          <a href="<?php echo htmlspecialchars($res['url']); ?>"
             target="_blank"
             class="btn btn-sm"
             style="width:100%; text-align:center;">
            Open Resource
          </a>

        </div>
      <?php endforeach; ?>
    <?php endif; ?>

  </div>
</section>


</div>

<?php require_once '../includes/footer.php'; ?>
