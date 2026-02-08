<?php
// includes/mock_data.php - NOW CONVERTED TO REAL DB ADAPTER
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/auth_guard.php';

function normalizeAssessmentCategory(string $raw): string
{
    $t = strtoupper(trim($raw));

    // common variants -> DB enum
    if (in_array($t, ['VOCABULARY', 'VOCAB', 'VOCAB_TEST', 'V'])) return 'VOCAB';
    if (in_array($t, ['GRAMMAR', 'G'])) return 'GRAMMAR';
    if (in_array($t, ['READING', 'R'])) return 'READING';
    if (in_array($t, ['LISTENING', 'L'])) return 'LISTENING';
    if (in_array($t, ['SPEAKING', 'S'])) return 'SPEAKING';
    if (in_array($t, ['WRITING', 'W'])) return 'WRITING';

    // last resort
    return 'VOCAB';
}

function estimateCefrFromPercent(float $p): string
{
    // simple deterministic mapping
    if ($p < 35) return 'A1';
    if ($p < 50) return 'A2';
    if ($p < 65) return 'B1';
    if ($p < 80) return 'B2';
    if ($p < 90) return 'C1';
    return 'C2';
}

function addTestResult($result)
{
    global $pdo;
    $userId = current_user_id();

    try {
        // Normalize category to match DB enum
        $rawType = (string)($result['type'] ?? 'VOCAB');
        $category = normalizeAssessmentCategory($rawType);

        $maxScore = (int)($result['max_score'] ?? 20);
        if ($maxScore <= 0) $maxScore = 20;

        // Vocabulary ekranlarında genelde score = correct_count gibi geliyor
        $score = (float)($result['score'] ?? 0);

        $scorePercent = round(($score / $maxScore) * 100, 2);

        // Correct/Wrong hesapla (details varsa onu kullan)
        $correctCount = isset($result['details']['correct'])
            ? (int)$result['details']['correct']
            : (int)round($score);

        $wrongCount = isset($result['details']['wrong'])
            ? (int)$result['details']['wrong']
            : max(0, $maxScore - $correctCount);

        // Level yoksa veya "Not Determined" ise yüzdeye göre üret
        $level = strtoupper(trim((string)($result['level'] ?? '')));
        if ($level === '' || $level === 'NOT DETERMINED') {
            $level = estimateCefrFromPercent($scorePercent);
        }

        // 1) assessments insert
        $stmt = $pdo->prepare("
            INSERT INTO assessments (user_id, category, level, started_at, submitted_at)
            VALUES (?, ?, ?, NOW(), NOW())
        ");
        $stmt->execute([$userId, $category, $level]);
        $assessmentId = (int)$pdo->lastInsertId();

        // 2) assessment_results insert
        $stmt2 = $pdo->prepare("
            INSERT INTO assessment_results
              (assessment_id, correct_count, wrong_count, score_percent, cefr_estimate, feedback_summary)
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        $detailsJson = isset($result['details']) ? json_encode($result['details']) : null;

        $stmt2->execute([
            $assessmentId,
            $correctCount,
            $wrongCount,
            $scorePercent,
            $level,
            $detailsJson
        ]);

        // 3) users.cefr_level güncelle (sen kolonu ekledin)
        updateUserProfile(['current_level' => $level]);

        // reports sayfasında kullanmak istersen:
        $_SESSION['last_assessment_id'] = $assessmentId;

    } catch (PDOException $e) {
        error_log("DB Insert Test Result Error: " . $e->getMessage());
        error_log("Payload type=" . ($result['type'] ?? '') . " normalized=" . ($category ?? ''));
    }
}




function getUserProfile()
{
    global $pdo;
    $userId = current_user_id();

    try {
        $stmt = $pdo->prepare("SELECT name, email, cefr_level, ielts_estimate, toefl_estimate FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // If column missing or DB error, ignore and fall through to fallback
        $user = false;
        error_log("DB Profile Fetch Error: " . $e->getMessage());
    }
    // If user not found, still attempt to return a safe fallback
    if (!$user) {
        $user = [
            'name' => 'Guest',
            'cefr_level' => null,
            'ielts_estimate' => null,
            'toefl_estimate' => null
        ];
    }

    // Try to compute aggregated CEFR and score estimates based on last 5 assessments
    try {
        $stmt2 = $pdo->prepare(
            "SELECT ar.cefr_estimate, ar.score_percent, ar.feedback_summary, ar.created_at
             FROM assessment_results ar
             JOIN assessments a ON a.id = ar.assessment_id
             WHERE a.user_id = :uid
             ORDER BY ar.created_at DESC
             LIMIT 5"
        );
        $stmt2->execute([':uid' => $userId]);
        $recent = $stmt2->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("getUserProfile recent results error: " . $e->getMessage());
        $recent = [];
    }

    // Mapping helpers
    $cefrMap = ['A1' => 0, 'A2' => 1, 'B1' => 2, 'B2' => 3, 'C1' => 4, 'C2' => 5];
    $ieltsMap = ['A1' => 3.0, 'A2' => 4.0, 'B1' => 5.0, 'B2' => 6.0, 'C1' => 7.0, 'C2' => 8.0];
    $toeflMap = ['A1' => 20, 'A2' => 35, 'B1' => 55, 'B2' => 75, 'C1' => 95, 'C2' => 110];

    $mapped = [];
    $ieltsVals = [];
    $toeflVals = [];

    foreach ($recent as $r) {
        $c = strtoupper(trim($r['cefr_estimate'] ?? ''));
        if (!isset($cefrMap[$c]) || $c === '') {
            // If CEFR not present, infer from score_percent
            $pct = floatval($r['score_percent'] ?? 0);
            if ($pct >= 85) $c = 'C1';
            elseif ($pct >= 70) $c = 'B2';
            elseif ($pct >= 55) $c = 'B1';
            elseif ($pct >= 40) $c = 'A2';
            else $c = 'A1';
        }
        $mapped[] = $cefrMap[$c];
        $ieltsVals[] = $ieltsMap[$c];
        $toeflVals[] = $toeflMap[$c];
    }

    if (count($mapped) > 0) {
        $avgIdx = round(array_sum($mapped) / count($mapped));
        // Ensure index within bounds
        $avgIdx = max(0, min(5, intval($avgIdx)));
        $rev = array_flip($cefrMap);
        $aggCefr = $rev[$avgIdx] ?? ($user['cefr_level'] ?? 'Not Determined');
        $aggIelts = round(array_sum($ieltsVals) / count($ieltsVals), 1);
        $aggToefl = intval(round(array_sum($toeflVals) / count($toeflVals)));
    } else {
        // fallback to stored user fields or defaults
        $aggCefr = $user['cefr_level'] ?? 'Not Determined';
        $aggIelts = $user['ielts_estimate'] !== null ? floatval($user['ielts_estimate']) : 0.0;
        $aggToefl = $user['toefl_estimate'] !== null ? intval($user['toefl_estimate']) : 0;
    }

    return [
        "name" => $user['name'] ?? "User",
        "current_level" => $aggCefr,
        "target_level" => "C1",
        "ielts_estimate" => $aggIelts,
        "toefl_estimate" => $aggToefl,
        "progress_percent" => 50,
        "streak_days" => 1,
        // include raw recent for debugging/UI if needed
        "recent_assessments_count" => count($recent)
    ];
}

function updateUserProfile($updates)
{
    global $pdo;
    $userId = current_user_id();

    // Map UI keys to DB columns
    $map = [
        "current_level" => "cefr_level",
        "ielts_estimate" => "ielts_estimate",
        "toefl_estimate" => "toefl_estimate"
    ];

    $setParts = [];
    $params = [];

    foreach ($updates as $k => $v) {
        if (isset($map[$k])) {
            $col = $map[$k];
            $setParts[] = "$col = ?";
            $params[] = $v;
        }
    }

    if (empty($setParts))
        return;

    $params[] = $userId;
    $sql = "UPDATE users SET " . implode(", ", $setParts) . " WHERE id = ?";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    // Also update session to reflect immediate changes
    if (isset($_SESSION['user_profile'])) {
        foreach ($updates as $k => $v) {
            $_SESSION['user_profile'][$k] = $v;
        }
    }
}

// Keep the mock function for recommendations as it doesn't need DB yet (can be added later)
function getAiRecommendations()
{
    return [
        ["type" => "grammar", "title" => "Review Past Perfect", "duration" => "15 min", "priority" => "High"],
        ["type" => "listening", "title" => "Podcast: Tech Trends", "duration" => "20 min", "priority" => "Medium"],
        ["type" => "speaking", "title" => "Describe your workspace", "duration" => "5 min", "priority" => "Low"]
    ];
}

function getTestResults(): array
{
    global $pdo;

    // Instructor sayfası olduğu için hepsini göstermek mantıklı,
    // ama istersen sadece kendi kullanıcını filtrelemek için WHERE a.user_id = :uid ekleyebilirsin.
    try {
        $stmt = $pdo->prepare("
            SELECT
                a.id AS id,
                a.category AS category,
                a.level AS level,
                a.submitted_at AS submitted_at,
                ar.score_percent AS score_percent,
                ar.correct_count AS correct_count,
                ar.wrong_count AS wrong_count,
                ar.feedback_summary AS feedback_summary
            FROM assessments a
            JOIN assessment_results ar ON ar.assessment_id = a.id
            ORDER BY a.submitted_at DESC
        ");
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("getTestResults error: " . $e->getMessage());
        return [];
    }

    $out = [];

    foreach ($rows as $r) {
        $details = [];
        if (!empty($r['feedback_summary'])) {
            $decoded = json_decode($r['feedback_summary'], true);
            if (is_array($decoded)) $details = $decoded;
        }

        $score = isset($r['score_percent']) ? (int)round((float)$r['score_percent']) : 0;
        $maxScore = ((int)($r['correct_count'] ?? 0)) + ((int)($r['wrong_count'] ?? 0));
        if ($maxScore <= 0) $maxScore = 20;

        $out[] = [
            'id' => (int)$r['id'],
            'test' => $r['category'] ?? 'Assessment',
            // review.php "writing/speaking/listening" gibi küçük harf bekliyor.
            'type' => strtolower($r['category'] ?? 'standard'),
            'score' => $score,
            'level' => $r['level'] ?? 'Not Determined',
            'date' => !empty($r['submitted_at']) ? date('Y-m-d', strtotime($r['submitted_at'])) : date('Y-m-d'),
            'status' => 'Completed',
            'max_score' => $maxScore,
            'details' => $details
        ];
    }

    return $out;
}

?>