<?php
require_once __DIR__ . '/../../includes/ai_service.php';
require_once __DIR__ . '/../../includes/mock_data.php';
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['error' => 'Invalid JSON']);
    exit;
}

$topic = $input['topic'] ?? '';
$text  = $input['text'] ?? '';

if (empty($text) || strlen(trim($text)) < 5) {
    echo json_encode(['error' => 'Essay is too short. Please write more.']);
    exit;
}

// Get user's CEFR level for evaluation
$profile   = getUserProfile();
$knownCefr = $profile['current_level'] ?? null;

// Evaluate using AI service
$evaluation = fetchAIWritingEvaluation($text, $knownCefr);

/**
 * Save to DB (Reports'ta görünsün) + Profile update
 * Aynı essay'i refresh ile iki kere kaydetmemek için hash kontrolü
 */
$essayHash = md5(trim($text));
if (($_SESSION['writing_saved_hash'] ?? '') !== $essayHash) {
    $_SESSION['writing_saved_hash'] = $essayHash;

    // 1) Update profile (üstteki current CEFR kartları vs)
    if (function_exists('updateUserProfile')) {
        updateUserProfile([
            "current_level"    => $evaluation['cefr'] ?? ($knownCefr ?? 'B1'),
            "ielts_estimate"   => $evaluation['ielts_estimate'] ?? null,
            "toefl_estimate"   => $evaluation['toefl_estimate'] ?? null,
            "progress_percent" => 50
        ]);
    }

    // 2) Add test result (Reports listesine düşmesi için)
    if (function_exists('addTestResult')) {
        $ielts  = floatval($evaluation['ielts_estimate'] ?? 0);
        $score10 = ($ielts > 0) ? round(($ielts / 9) * 10, 1) : 0.0; // 0-10 ölçeği

        addTestResult([
            "id"        => time(),
            "date"      => date("Y-m-d"),
            "test"      => "Writing Assessment",
            "type"      => "writing",
            "score"     => $score10,
            "max_score" => 10,
            "level"     => $evaluation['cefr'] ?? ($knownCefr ?? 'B1'),
            "status"    => "Completed",
            "details"   => [
                "topic"      => $topic,
                "word_count" => $evaluation['word_count'] ?? 0,
                "ielts"      => $evaluation['ielts_estimate'] ?? null,
                "toefl"      => $evaluation['toefl_estimate'] ?? null,
            ]
        ]);
    }
}

echo json_encode([
    'ok' => true,
    'evaluation' => $evaluation
]);
?>
