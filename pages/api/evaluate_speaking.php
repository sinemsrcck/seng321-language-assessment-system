<?php
require_once __DIR__ . '/../../includes/auth_guard.php';
require_once __DIR__ . '/../../includes/mock_data.php';
require_once __DIR__ . '/../../includes/ai_service.php';

header('Content-Type: application/json; charset=utf-8');

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    echo json_encode(['ok' => false, 'error' => 'Invalid JSON']);
    exit;
}

$attemptId  = $input['attempt_id'] ?? null;
$topic      = trim((string)($input['topic'] ?? ''));
$transcript = trim((string)($input['transcript'] ?? ''));

if ($transcript === '' || mb_strlen($transcript) < 5) {
    echo json_encode(['ok' => false, 'error' => 'Transcript is too short or missing.']);
    exit;
}

$profile   = getUserProfile();
$knownCefr = $profile['current_level'] ?? null;

/**
 * 1) AI değerlendirme
 */
$evaluation = fetchAISpeakingEvaluation($transcript, $knownCefr);

/**
 * 2) CEFR normalize
 */
$cefrLevel = strtoupper(trim((string)($evaluation['cefr'] ?? ($knownCefr ?? 'B1'))));
if (!in_array($cefrLevel, ['A1','A2','B1','B2','C1','C2'], true)) {
    $cefrLevel = $knownCefr ?? 'B1';
}

/**
 * 3) Profil güncelle (Reports “Current CEFR” buradan besleniyor)
 */
$mapIelts = ["A1" => 3.0, "A2" => 4.0, "B1" => 5.0, "B2" => 6.0, "C1" => 7.0, "C2" => 8.0];
$mapToefl = ["A1" => 20,  "A2" => 35,  "B1" => 55,  "B2" => 75,  "C1" => 95,  "C2" => 110];

updateUserProfile([
    "current_level"    => $cefrLevel,
    "ielts_estimate"   => $evaluation['ielts_estimate'] ?? ($mapIelts[$cefrLevel] ?? null),
    "toefl_estimate"   => $evaluation['toefl_estimate'] ?? ($mapToefl[$cefrLevel] ?? null),
    // varsa koru, yoksa basit set
    "progress_percent" => $profile['progress_percent'] ?? 0
]);

/**
 * 4) Test sonucu kaydet (Reports tablosu buradan besleniyor)
 * Reports tablosu: date, test, score/max_score, level bekliyor.
 */
$overall = $evaluation['overall_score'] ?? null;
$score10 = (is_numeric($overall) ? (float)$overall : 0.0);

addTestResult([
    "id"        => $attemptId ?: time(),
    "date"      => date("Y-m-d"),
    "test"      => "Speaking Assessment",
    "type"      => "speaking",
    "score"     => $score10,   // 0-10
    "max_score" => 10,
    "level"     => $cefrLevel,
    "status"    => "Completed",
    "details"   => [
        "topic" => $topic,
        "transcript" => $transcript,
        "scores" => [
            "fluency"        => $evaluation['fluency_score'] ?? null,
            "pronunciation"  => $evaluation['pronunciation_score'] ?? null,
            "grammar"        => $evaluation['grammar_score'] ?? null,
            "vocabulary"     => $evaluation['vocabulary_score'] ?? null,
        ],
        "diagnostic" => $evaluation['diagnostic'] ?? null
    ]
]);

echo json_encode([
    'ok' => true,
    'evaluation' => $evaluation,
    'transcript' => $transcript
]);
