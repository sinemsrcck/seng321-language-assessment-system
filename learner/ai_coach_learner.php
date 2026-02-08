<?php
// includes/ai_coach_learner.php
require_once __DIR__ . "/../includes/ai_coach_server.php";


// -------------------- MAPPINGS --------------------
function ai_coach_mapIelts(string $cefr): ?string {
  $map = [
    "A1" => "3.0 - 3.5",
    "A2" => "3.5 - 4.0",
    "B1" => "4.0 - 5.0",
    "B2" => "5.5 - 6.5",
    "C1" => "7.0 - 8.0",
    "C2" => "8.5 - 9.0",
  ];
  return $map[$cefr] ?? null;
}
function ai_coach_mapToefl(string $cefr): ?string {
  $map = [
    "A1" => "0 - 31",
    "A2" => "32 - 45",
    "B1" => "46 - 71",
    "B2" => "72 - 94",
    "C1" => "95 - 114",
    "C2" => "115 - 120",
  ];
  return $map[$cefr] ?? null;
}

/**
 * ai_recommendation_items tablosunda aşağıdaki kolonlar olmalı:
 * - item_title VARCHAR(255) NULL
 * - item_url VARCHAR(500) NULL
 * - resource_kind ENUM('VIDEO','QUIZ','PRACTICE','ARTICLE','EXAM','TASK') NULL
 *
 * Yoksa SQL:
 * ALTER TABLE ai_recommendation_items
 *   ADD COLUMN item_title VARCHAR(255) NULL,
 *   ADD COLUMN item_url VARCHAR(500) NULL,
 *   ADD COLUMN resource_kind ENUM('VIDEO','QUIZ','PRACTICE','ARTICLE','EXAM','TASK') NULL;
 */


/**
 * Kullanıcının son sonuçlarına göre AI’dan öneri alır ve DB’ye kaydeder.
 * DÖNÜŞ: ["status"=>"created","recommendation_id"=>X] gibi.
 */


function ai_coach_generateAndStore(PDO $pdo, int $user_id): array
{
  // 1) Son N sonucu çek (kullanıcının çözdüğü testler)
  $N = 20;
  $lastN = $pdo->prepare("
    SELECT ar.assessment_id, ar.score_percent, ar.cefr_estimate, ar.created_at,
           a.category, a.level AS assessment_level
    FROM assessment_results ar
    JOIN assessments a ON a.id = ar.assessment_id
    WHERE a.user_id = ?
    ORDER BY ar.created_at DESC
    LIMIT $N
  ");
  $lastN->execute([$user_id]);
  $results = $lastN->fetchAll(PDO::FETCH_ASSOC);

  if (!$results) {
    return ["status" => "no_tests"];
  }

  $last = $results[0];
  $baseCefr = $last["cefr_estimate"] ?: ($last["assessment_level"] ?: "A2");

  // 2) kategori ortalamaları (sadece çözülmüş kategoriler)
  $catStats = [];
  foreach ($results as $r) {
    $cat = (string)$r["category"];
    $score = (float)$r["score_percent"];
    if (!isset($catStats[$cat])) $catStats[$cat] = ["sum" => 0.0, "cnt" => 0];
    $catStats[$cat]["sum"] += $score;
    $catStats[$cat]["cnt"] += 1;
  }

  $avgList = [];
  foreach ($catStats as $cat => $v) {
    $avgList[] = ["category" => $cat, "avg" => ($v["cnt"] ? $v["sum"] / $v["cnt"] : 0.0), "cnt" => $v["cnt"]];
  }
  usort($avgList, function($a,$b){
    if ($a["avg"] == $b["avg"]) return $b["cnt"] <=> $a["cnt"];
    return $a["avg"] <=> $b["avg"];
  });

  $weakCats = [];
  for ($i=0; $i<min(3, count($avgList)); $i++) $weakCats[] = $avgList[$i]["category"];
  if (!$weakCats) $weakCats = [(string)$last["category"]];

  $summaryInput = [];
  foreach ($avgList as $x) {
    $summaryInput[] = $x["category"] . ":" . number_format((float)$x["avg"], 2) . "%";
  }

  // 3) Prompt
  $cefr = $baseCefr;

  $prompt = "
Return ONLY valid JSON. No markdown. No code fences. No extra text.

You are an English learning coach for a CEFR-based language platform.

User CEFR level: {$cefr}
Weak skill categories (lowest average scores): " . implode(", ", $weakCats) . "
Recent category averages: " . implode(" | ", $summaryInput) . "

Schema (STRICT):
{
  \"summary\": \"short diagnostic summary\",
  \"items\": [
    {
      \"category\": \"LISTENING|READING|WRITING|SPEAKING|GRAMMAR|VOCAB\",
      \"resource_kind\": \"VIDEO|QUIZ|PRACTICE|ARTICLE|EXAM|TASK\",
      \"title\": \"resource title\",
      \"url\": \"https://...\",
      \"reason\": \"1-2 sentences\",
      \"priority\": 1
    }
  ]
}

Rules:
- Return 3 to 6 items.
- MUST include at least 1 VIDEO.
- MUST include at least 1 QUIZ or PRACTICE.
- MUST include at least 1 ARTICLE or EXAM or TASK.
- Every item MUST have a REAL clickable URL that starts with https://
  (VIDEO -> YouTube link or YouTube search link, QUIZ/PRACTICE -> a quiz/practice page or search link,
   ARTICLE -> an article or search link, EXAM/TASK -> exam/task page or search link).
- priority is 1..6.
";


  // 4) AI call + parse
  try {
    $raw = ai_coach_callAiJson($prompt);
    $ai  = ai_coach_parseAiJson($raw);
    
    echo "<pre style='white-space:pre-wrap; background:#111; color:#0f0; padding:12px; border-radius:8px;'>";
echo "AI_RAW:\n" . htmlspecialchars($raw);
echo "\n\nAI_PARSED:\n";
var_dump($ai);
echo "</pre>";
exit;

  } catch (Exception $e) {
    // AI hata verirse yine de DB’ye boş basmayalım
    return ["status" => "ai_error", "error" => $e->getMessage()];
  }

  if (!is_array($ai) || empty($ai["items"]) || !is_array($ai["items"])) {
    return ["status" => "ai_invalid_response"];
  }

  // 5) DB insert
  $ielts = ai_coach_mapIelts($cefr);
  $toefl = ai_coach_mapToefl($cefr);

  $pdo->beginTransaction();
  try {
    $insRec = $pdo->prepare("
      INSERT INTO ai_recommendations
        (user_id, based_on_assessment_id, cefr_level, ielts_estimate, toefl_estimate, summary, created_at)
      VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");
    $insRec->execute([
      $user_id,
      (int)$last["assessment_id"],
      $cefr,
      $ielts,
      $toefl,
      (string)($ai["summary"] ?? "Personalized plan based on your recent results.")
    ]);
    $recId = (int)$pdo->lastInsertId();

   $insItem = $pdo->prepare("
  INSERT INTO ai_recommendation_items
    (recommendation_id, resource_id, category, reason, priority, item_title, item_url, resource_kind)
  VALUES (?, NULL, ?, ?, ?, ?, ?, ?)
");

$usedUrl = [];
$count = 0;

foreach (($ai["items"] ?? []) as $it) {
  if ($count >= 6) break;

  $cat   = strtoupper(trim((string)($it["category"] ?? "")));
  $kind  = strtoupper(trim((string)($it["resource_kind"] ?? "")));
  $title = trim((string)($it["title"] ?? ""));
  $url   = trim((string)($it["url"] ?? ""));
  $reason= trim((string)($it["reason"] ?? ""));
  $prio  = (int)($it["priority"] ?? ($count + 1));

  // ZORUNLU: title ve url yoksa DB’ye basma
  if ($title === "" || $url === "") continue;
  if (isset($usedUrl[$url])) continue;

  if ($prio < 1) $prio = 1;
  if ($prio > 6) $prio = 6;

  // normalize
  if ($cat === "") $cat = "GENERAL";
  if ($kind === "") $kind = "PRACTICE";
  if ($reason === "") $reason = "Recommended to improve your {$cat} skills at {$cefr}.";

  $insItem->execute([
    $recId,
    $cat,
    $reason,
    $prio,
    $title,
    $url,
    $kind
  ]);

  $usedUrl[$url] = true;
  $count++;
}



    $pdo->commit();
    return ["status" => "created", "recommendation_id" => $recId];
  } catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    return ["status" => "db_error", "error" => $e->getMessage()];
  }
}
