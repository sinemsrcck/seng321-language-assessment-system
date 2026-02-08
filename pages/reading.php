<?php
// pages/reading.php

$page = 'reading';
$path_prefix = '../';

require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/mock_data.php';
require_once __DIR__ . '/../includes/ai_service.php';
require_once __DIR__ . '/../includes/header.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$sessionKey = 'reading_test';
$partResultsKey = 'reading_part_results';

$profile = getUserProfile();
$cefr = $profile['current_level'] ?? 'B1';

// ----------------------
// Reset
// ----------------------
if (isset($_GET['reset'])) {
    unset($_SESSION[$sessionKey]);
    unset($_SESSION[$partResultsKey]);
    unset($_SESSION['reading_submit_lock']);
    header("Location: reading.php");
    exit;
}

// ----------------------
// Start part (MUST be before any HTML output)
// SINGLE PART ONLY
// ----------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'start_part') {
    // Force single part
    $part = 1;

    // Generate reading test from AI
    $testData = fetchAITestQuestions('reading', $cefr, 10);

    $_SESSION[$sessionKey] = [
        'part' => $part,
        'cefr' => $cefr,
        'passage' => $testData['passage'] ?? '',
        'questions' => $testData['questions'] ?? [],
        'source' => $testData['source'] ?? 'unknown',
        'started_at' => time(),
        'answers' => [],
        'submitted' => false,
    ];

    header("Location: reading.php");
    exit;
}

// ----------------------
// Handle submit (MUST be before any HTML output)
// ----------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit') {
    if (isset($_SESSION[$sessionKey])) {

        // Double-submit lock (prevents timer+click, double click, etc.)
        $now = microtime(true);
        if (!isset($_SESSION['reading_submit_lock'])) {
            $_SESSION['reading_submit_lock'] = 0;
        }
        if ($now - (float)$_SESSION['reading_submit_lock'] < 0.8) {
            header("Location: reading.php");
            exit;
        }
        $_SESSION['reading_submit_lock'] = $now;

        $questionsAll = $_SESSION[$sessionKey]['questions'] ?? [];
        $answersIn = $_POST['answers'] ?? [];
        $answers = [];

        // Normalize & validate answers against actual choices
        foreach ($answersIn as $k => $v) {
            $qi = (int)$k;
            $ci = (int)$v;

            if ($qi < 0 || $qi >= count($questionsAll)) {
                continue;
            }
            $choices = $questionsAll[$qi]['choices'] ?? [];
            if (!is_array($choices) || !array_key_exists($ci, $choices)) {
                continue;
            }
            $answers[$qi] = $ci;
        }

        $_SESSION[$sessionKey]['answers'] = $answers;
        $_SESSION[$sessionKey]['submitted'] = true;

        // Force single part
        $currentPart = 1;

        if (!isset($_SESSION[$partResultsKey]) || !is_array($_SESSION[$partResultsKey])) {
            $_SESSION[$partResultsKey] = [];
        }

        // Score this part
        $partCorrect = 0;
        $partTotal = count($questionsAll);
        for ($i = 0; $i < $partTotal; $i++) {
            $ua = $answers[$i] ?? null;
            $ai = $questionsAll[$i]['answer_index'] ?? null;
            if ($ua !== null && $ai !== null && (int)$ua === (int)$ai) {
                $partCorrect++;
            }
        }

        $_SESSION[$partResultsKey][$currentPart] = [
            'correct' => $partCorrect,
            'total' => $partTotal,
            'percent' => $partTotal > 0 ? round(($partCorrect / $partTotal) * 100) : 0,
            'questions' => $questionsAll,
            'answers' => $answers,
        ];

        // Save to DB only once per part
        if (!isset($_SESSION[$partResultsKey][$currentPart]['saved'])) {
            $_SESSION[$partResultsKey][$currentPart]['saved'] = true;

            $pctScore = $partTotal > 0 ? round(($partCorrect / $partTotal) * 100, 2) : 0;

            // Simple CEFR mapping
            if ($pctScore >= 85) $estLevel = 'C1';
            elseif ($pctScore >= 70) $estLevel = 'B2';
            elseif ($pctScore >= 55) $estLevel = 'B1';
            elseif ($pctScore >= 40) $estLevel = 'A2';
            else $estLevel = 'A1';

            if (function_exists('addTestResult')) {
                addTestResult([
                    'test' => 'Reading Assessment',
                    'type' => 'reading',
                    'test_type' => 'reading',
                    'score' => $pctScore,
                    'max_score' => 100,
                    'level' => $estLevel,
                    'details' => [
                        'correct' => $partCorrect,
                        'total' => $partTotal,
                        'part' => $currentPart,
                    ],
                ]);
            }
        }

        header("Location: reading.php");
        exit;
    }
}

// ----------------------
// Page state
// ----------------------
$state = $_SESSION[$sessionKey] ?? null;
$allPartResults = $_SESSION[$partResultsKey] ?? [];
?>

<div class="dashboard-grid" style="grid-template-columns: 1fr; max-width: 900px; margin: 0 auto;">
    <section class="card">
        <h1>AI Reading Comprehension</h1>
        <p>Read the AI-generated passage and answer comprehension questions. This test has 1 part with 10 questions.</p>

        <?php if (!$state): ?>
            <section class="card" style="margin-top:16px;">
                <h2>Ready to start?</h2>
                <p>You will read a passage and answer 10 multiple choice questions.</p>
                <p>Current CEFR: <strong><?php echo htmlspecialchars($cefr); ?></strong></p>
                <form method="post">
                    <input type="hidden" name="action" value="start_part">
                    <input type="hidden" name="part" value="1">
                    <button class="btn-primary" type="submit">Start Reading Test</button>
                </form>
            </section>
        <?php else: ?>
            <?php
            $part = 1; // single part
            $passage = $state['passage'] ?? '';
            $questions = $state['questions'] ?? [];
            $submitted = (bool)($state['submitted'] ?? false);
            $answers = $state['answers'] ?? [];
            $startedAt = (int)($state['started_at'] ?? time());

            $duration = 20 * 60; // 20 minutes
            $elapsed = time() - $startedAt;
            $remaining = max(0, $duration - $elapsed);

            $part1Result = $allPartResults[1] ?? null;
            ?>

            <section class="card" style="margin-top:16px;">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap;">
                    <div>
                        <h3>Reading Test</h3>
                        <div style="opacity:.75;">Source: <?php echo htmlspecialchars($state['source'] ?? 'unknown'); ?></div>
                    </div>
                    <div style="text-align:right;">
                        <div style="opacity:.75;">Time remaining</div>
                        <div id="timer" style="font-weight:800; font-size:1.2rem;">
                            <?php
                            $mm = floor($remaining / 60);
                            $ss = $remaining % 60;
                            echo sprintf("%02d:%02d", $mm, $ss);
                            ?>
                        </div>
                    </div>
                </div>
            </section>

            <?php if (!$submitted): ?>
                <!-- Passage and Questions -->
                <section class="card" style="margin-top:16px;">
                    <h3>Reading Passage</h3>
                    <div id="passageContainer"
                        style="background:#eef2ff; color:#1e1b4b; padding:25px; border-radius:8px; border:1px solid #c7d2fe; margin-bottom:30px; line-height:1.8; font-family:Georgia, serif; font-size:1.05rem;">
                        <?php echo nl2br(htmlspecialchars($passage)); ?>
                    </div>

                    <form id="readingForm" method="post">
                        <input type="hidden" name="action" value="submit">
                        <h3>Questions (10 questions)</h3>

                        <?php foreach ($questions as $i => $q): ?>
                            <div style="padding:12px; border:1px solid var(--border-color); border-radius:8px; margin:12px 0;">
                                <div style="font-weight:700; margin-bottom:8px;">
                                    Q<?php echo $i + 1; ?>: <?php echo htmlspecialchars($q['stem'] ?? ''); ?>
                                </div>

                                <div style="margin-top:10px;">
                                    <?php foreach (($q['choices'] ?? []) as $ci => $c): ?>
                                        <label style="display:block; margin:8px 0; cursor:pointer; color:#e5e7eb;">
                                            <input
                                                type="radio"
                                                name="answers[<?php echo (int)$i; ?>]"
                                                value="<?php echo (int)$ci; ?>"
                                                <?php echo (isset($answers[$i]) && (int)$answers[$i] === (int)$ci) ? 'checked' : ''; ?>
                                                required
                                            >
                                            <?php echo htmlspecialchars($c); ?>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <div style="margin-top:12px;">
                            <button id="submitBtn" class="btn-primary" type="submit">Submit Answers</button>
                        </div>
                    </form>
                </section>

                <script>
                    (function () {
                        let remaining = <?php echo (int)$remaining; ?>;
                        const timerEl = document.getElementById("timer");
                        const form = document.getElementById("readingForm");
                        const btn = document.getElementById("submitBtn");

                        function fmt(s) {
                            const mm = String(Math.floor(s / 60)).padStart(2, "0");
                            const ss = String(s % 60).padStart(2, "0");
                            return mm + ":" + ss;
                        }

                        timerEl.textContent = fmt(remaining);

                        // Disable button on submit to prevent double submit
                        if (form) {
                            form.addEventListener("submit", function () {
                                if (btn) {
                                    btn.disabled = true;
                                    btn.textContent = "Submitting...";
                                }
                            });
                        }

                        const tick = setInterval(() => {
                            remaining--;
                            if (remaining < 0) remaining = 0;
                            timerEl.textContent = fmt(remaining);

                            if (remaining === 0) {
                                clearInterval(tick);
                                if (form) form.submit();
                            }
                        }, 1000);
                    })();
                </script>

            <?php else: ?>
                <?php
                // Calculate score for display
                $correct = 0;
                foreach ($questions as $i => $q) {
                    $userAnswer = $answers[$i] ?? null;
                    if ($userAnswer !== null && (int)$userAnswer === (int)($q['answer_index'] ?? -999)) {
                        $correct++;
                    }
                }
                $total = count($questions);
                $pct = $total > 0 ? round(($correct / $total) * 100) : 0;
                ?>

                <section class="card" style="margin-top:16px;">
                    <h2>Completed</h2>
                    <p>Score: <strong><?php echo (int)$correct; ?>/<?php echo (int)$total; ?></strong> (<?php echo (int)$pct; ?>%)</p>

                    <div style="margin-top:12px;">
                        <a class="btn" href="reports.php">Go to Reports</a>
                        <a class="btn" href="reading.php?reset=1">Restart</a>
                    </div>
                </section>

                <section class="card" style="margin-top:16px;">
                    <h2>Review</h2>
                    <?php foreach ($questions as $i => $q): ?>
                        <?php
                        $userAnswer = $answers[$i] ?? null;
                        $correctIdx = (int)($q['answer_index'] ?? -999);
                        $isCorrect = ($userAnswer !== null && (int)$userAnswer === $correctIdx);
                        $choices = $q['choices'] ?? [];
                        ?>
                        <div style="padding:12px; border:1px solid var(--border-color); border-radius:10px; margin:10px 0;">
                            <div style="font-weight:700;">Q<?php echo $i + 1; ?>: <?php echo htmlspecialchars($q['stem'] ?? ''); ?></div>
                            <div style="margin-top:6px; opacity:.85;">
                                Your answer:
                                <strong><?php echo ($userAnswer !== null && isset($choices[(int)$userAnswer])) ? htmlspecialchars($choices[(int)$userAnswer]) : "—"; ?></strong>
                                <span style="margin-left:10px;">(<?php echo $isCorrect ? "✓ Correct" : "✗ Wrong"; ?>)</span>
                            </div>
                            <div style="margin-top:4px; opacity:.85;">
                                Correct:
                                <strong><?php echo isset($choices[$correctIdx]) ? htmlspecialchars($choices[$correctIdx]) : "—"; ?></strong>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </section>

            <?php endif; ?>
        <?php endif; ?>

        <?php require_once __DIR__ . '/../includes/footer.php'; ?>
    </section>
</div>
