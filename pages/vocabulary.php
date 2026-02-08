<?php
$page = 'vocabulary';
$path_prefix = '../';
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/mock_data.php';
require_once __DIR__ . '/../includes/ai_service.php';
require_once __DIR__ . '/../includes/header.php';

$sessionKey = 'vocabulary_test';
$profile = getUserProfile();
$cefr = $profile['current_level'] ?? 'B1';
$validCefr = ['A1','A2','B1','B2','C1','C2'];
if (!in_array($cefr, $validCefr, true)) {
    $cefr = 'B1';
}

$user = $profile;

// Reset
if (isset($_GET['reset'])) {
    unset($_SESSION[$sessionKey]);
    header("Location: vocabulary.php");
    exit;
}

// Start test
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'start') {
    $questionsData = fetchAITestQuestions('vocabulary', $cefr, 20);
    
    $_SESSION[$sessionKey] = [
        'cefr' => $cefr,
        'questions' => $questionsData['questions'] ?? [],
        'source' => $questionsData['source'] ?? 'unknown',
        'started_at' => time(),
        'answers' => [],
        'idx' => 0
    ];
    
    header("Location: vocabulary.php");
    exit;
}

// Handle answer
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'answer') {
    if (isset($_SESSION[$sessionKey])) {
        $idx = (int)($_POST['idx'] ?? 0);
        $choice = (int)($_POST['choice'] ?? -1);
        $_SESSION[$sessionKey]['answers'][$idx] = $choice;
        $_SESSION[$sessionKey]['idx'] = $idx + 1;
        header("Location: vocabulary.php");
        exit;
    }
}

// Handle back
if (isset($_GET['back']) && isset($_SESSION[$sessionKey])) {
    $currentIdx = $_SESSION[$sessionKey]['idx'] ?? 0;
    if ($currentIdx > 0) {
        $_SESSION[$sessionKey]['idx'] = $currentIdx - 1;
    }
    header("Location: vocabulary.php");
    exit;
}

$state = $_SESSION[$sessionKey] ?? null;
?>

<div class="dashboard-grid" style="grid-template-columns: 1fr; max-width: 900px; margin: 0 auto;">
    <section class="card">
        <h1>AI Vocabulary Assessment</h1>
        <p>Test your English vocabulary with 20 AI-generated questions adapted to your level.</p>

<?php if (!$state): ?>
    <section class="card" style="margin-top:16px;">
        <h2>Ready?</h2>
        <p>Current CEFR: <strong><?php echo htmlspecialchars($cefr); ?></strong></p>
        <form method="post">
            <input type="hidden" name="action" value="start">
            <button class="btn-primary" type="submit">Start</button>
        </form>
        <p style="opacity:.8; margin-top:10px;">Start dediğinde sorular CEFR seviyene göre üretilir.</p>
    </section>

<?php else: ?>

    <?php
    $questions = $state["questions"];
    $total = count($questions);
    $idx = $state["idx"];
    ?>

    <?php
    $startedAt = $state["started_at"] ?? time();
    $duration = 25 * 60; // 25 minutes
    $elapsed = time() - $startedAt;
    $remaining = max(0, $duration - $elapsed);
    ?>
    
    <section class="card" style="margin-top:16px;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap;">
            <div>
                <div>Progress: <strong><?php echo min($idx + 1, $total); ?>/<?php echo $total; ?></strong></div>
                <?php
$displayCefr = $state["cefr"];

if ($total > 0 && $idx >= $total) {
    // tamamlandıysa, sonuçtan yeni seviye hesapla ve onu göster
    $correctTmp = 0;
    foreach ($questions as $i => $q) {
        $u = $state["answers"][$i] ?? null;
        if ($u !== null && intval($u) === intval($q["answer_index"])) $correctTmp++;
    }
    $pctTmp = $total > 0 ? round(($correctTmp / $total) * 100) : 0;

    if ($pctTmp <= 20) $displayCefr = "A1";
    elseif ($pctTmp <= 40) $displayCefr = "A2";
    elseif ($pctTmp <= 60) $displayCefr = "B1";
    elseif ($pctTmp <= 80) $displayCefr = "B2";
    elseif ($pctTmp <= 95) $displayCefr = "C1";
    else $displayCefr = "C2";
}
?>

                <div style="margin-top:4px;">CEFR: <strong><?php echo htmlspecialchars($displayCefr); ?></strong></div>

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
        <div style="margin-top:8px; opacity:.75;">Source: <?php echo htmlspecialchars($state["source"]); ?></div>
    </section>

    <?php if ($total === 0): ?>
        <section class="card" style="margin-top:16px;">
            <h2>No questions generated</h2>
            <a class="btn" href="vocabulary.php?reset=1">Try Again</a>
        </section>

    <?php elseif ($idx >= $total): ?>
        <?php
        $correct = 0;
        foreach ($questions as $i => $q) {
            $u = $state["answers"][$i] ?? null;
            if ($u !== null && intval($u) === intval($q["answer_index"]))
                $correct++;
        }
        $pct = $total > 0 ? round(($correct / $total) * 100) : 0;

        // --- SAVE RESULT LOGIC ---
        if (!isset($_SESSION[$sessionKey]["saved"])) {
            $_SESSION[$sessionKey]["saved"] = true;

            // 1. Determine new level
            // 1. Determine new level based on Mixed-Difficulty Score
            // 0-20% -> A1, 21-40% -> A2, 41-60% -> B1, 61-80% -> B2, 81-95% -> C1, >95% -> C2
            if ($pct <= 20)
                $newLevel = "A1";
            elseif ($pct <= 40)
                $newLevel = "A2";
            elseif ($pct <= 60)
                $newLevel = "B1";
            elseif ($pct <= 80)
                $newLevel = "B2";
            elseif ($pct <= 95)
                $newLevel = "C1";
            else
                $newLevel = "C2";

            $change = 1; // Always animate progress for new placement

            // 2. Update Profile
            $mapIelts = ["A1" => 3.0, "A2" => 4.0, "B1" => 5.0, "B2" => 6.0, "C1" => 7.0, "C2" => 8.0];
            $mapToefl = ["A1" => 20, "A2" => 35, "B1" => 55, "B2" => 75, "C1" => 95, "C2" => 110];

            updateUserProfile([
                "current_level" => $newLevel,
                "ielts_estimate" => $mapIelts[$newLevel],
                "toefl_estimate" => $mapToefl[$newLevel],
                "progress_percent" => ($change > 0) ? 20 : 50
            ]);

            // 3. Add History (save to DB)
            addTestResult([
                "id" => time(),
                "date" => date("Y-m-d"),
                "test" => "Vocabulary Assessment",
                "type" => "VOCAB",
                "score" => $correct,
                "max_score" => $total,
                "level" => $newLevel,
                "status" => "Completed",
                "details" => [
                    "correct" => $correct,
                    "total" => $total,
                    "percent" => $pct
                ]
            ]);
        }
        // --- END SAVE LOGIC ---
        ?>
        <section class="card" style="margin-top:16px;">
            <h2>Completed</h2>
            <p>Score: <strong><?php echo $correct; ?>/<?php echo $total; ?></strong> (<?php echo $pct; ?>%)</p>

            <div style="display:flex; gap:10px; margin-top:12px;">
                <a class="btn" href="vocabulary.php?reset=1">Restart</a>
                <a class="btn" href="reports.php">Go to Reports</a>
            </div>
        </section>

        <section class="card" style="margin-top:16px;">
            <h2>Review</h2>
            <?php foreach ($questions as $i => $q): ?>
                <?php
                $u = $state["answers"][$i] ?? null;
                $isCorrect = ($u !== null && intval($u) === intval($q["answer_index"]));
                ?>
                <div style="padding:12px; border:1px solid var(--border-color); border-radius:10px; margin:10px 0;">
                    <div style="font-weight:600;">Q<?php echo $i + 1; ?>: <?php echo htmlspecialchars($q["stem"]); ?></div>
                    <div style="margin-top:6px; opacity:.85;">
                        Your answer: <strong><?php echo $u !== null ? htmlspecialchars($q["choices"][$u]) : "—"; ?></strong>
                        <span style="margin-left:10px;">(<?php echo $isCorrect ? "Correct" : "Wrong"; ?>)</span>
                    </div>
                    <div style="margin-top:4px; opacity:.85;">
                        Correct: <strong><?php echo htmlspecialchars($q["choices"][intval($q["answer_index"])]); ?></strong>
                    </div>
                </div>
            <?php endforeach; ?>
        </section>

    <?php else: ?>
        <?php 
        // Auto-submit if time expired
        if ($remaining <= 0 && $idx < $total) {
            // Mark all unanswered questions as -1 (not answered)
            for ($i = $idx; $i < $total; $i++) {
                if (!isset($state["answers"][$i])) {
                    $_SESSION[$sessionKey]["answers"][$i] = -1;
                }
            }
            $_SESSION[$sessionKey]["idx"] = $total;
            header("Location: vocabulary.php");
            exit;
        }
        
        $q = $questions[$idx]; 
        ?>
        <section class="card" style="margin-top:16px;">
            <h2>Question <?php echo $idx + 1; ?></h2>
            <p style="margin-top:10px;"><?php echo htmlspecialchars($q["stem"]); ?></p>

            <form id="vocabularyForm" method="post" style="margin-top:12px;">
                <input type="hidden" name="action" value="answer">
                <input type="hidden" name="idx" value="<?php echo $idx; ?>">

                <?php foreach ($q["choices"] as $i => $c): ?>
                    <label style="display:block; margin:10px 0;">
                        <input type="radio" name="choice" value="<?php echo $i; ?>" required>
                        <?php echo htmlspecialchars($c); ?>
                    </label>
                <?php endforeach; ?>

                <div style="display:flex; gap:10px; margin-top:12px;">
                    <button class="btn-primary" type="submit">Next</button>
                    <?php if ($idx > 0): ?>
                        <a class="btn" href="vocabulary.php?back=1">Previous</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>
        
        <script>
        (function() {
            let remaining = <?php echo intval($remaining); ?>;
            const timerEl = document.getElementById("timer");
            const form = document.getElementById("vocabularyForm");
            
            function fmt(s) {
                const mm = String(Math.floor(s / 60)).padStart(2, "0");
                const ss = String(s % 60).padStart(2, "0");
                return mm + ":" + ss;
            }
            
            timerEl.textContent = fmt(remaining);
            
            const tick = setInterval(function() {
                remaining--;
                if (remaining < 0) remaining = 0;
                timerEl.textContent = fmt(remaining);
                
                if (remaining === 0) {
                    clearInterval(tick);
                    if (form) {
                        // Auto-submit by redirecting to completion
                        window.location.href = "vocabulary.php";
                    }
                }
            }, 1000);
        })();
        </script>
    <?php endif; ?>
<?php endif; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>