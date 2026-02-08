<?php
$page = 'review';
$path_prefix = '../';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/mock_data.php';



$testId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$allResults = getTestResults();
$currentTest = null;

if (empty($allResults)) {
    echo '<div class="card" style="margin-top:20px;">
            <h2>No results yet</h2>
            <p>No test results found. Please complete an assessment first or open this page from Reports.</p>
          </div>';
    require_once '../includes/footer.php';
    exit;
}


foreach ($allResults as $res) {
    if ($res['id'] === $testId) {
        $currentTest = $res;
        break;
    }
}

// Fallback if not found
if (!$currentTest) {
    $currentTest = $allResults[0]; // Default to first
}
?>

<div style="margin-bottom: 20px;">
    <a href="reports.php" style="color: var(--text-muted); font-size: 0.9rem;">&larr; Back to Reports</a>
    <h1 style="margin-top: 10px;">
  Review: <?php echo htmlspecialchars($currentTest['test'] ?? 'Assessment'); ?></h1>

    <span class="badge badge-b2"><?php echo ucfirst($currentTest['type'] ?? 'Standard'); ?> Assessment</span>
</div>

<div class="dashboard-grid">
    <section class="card">
        <h2>Score Summary</h2>
        <div style="font-size: 3rem; font-weight: 800; color: var(--success); text-align: center;">
            <?php echo $currentTest['score']; ?>%
        </div>
        <p style="text-align: center; color: var(--text-muted);">
            Level Achieved: <strong style="color: var(--accent-color);"><?php echo $currentTest['level']; ?></strong>
        </p>
    </section>

    <section class="card">
        <h2>Details</h2>
        <div class="stat-row">
            <span>Date Taken:</span>
            <strong><?php echo $currentTest['date']; ?></strong>
        </div>
        <div class="stat-row">
            <span>Status:</span>
            <strong><?php echo $currentTest['status']; ?></strong>
        </div>
        <div class="stat-row">
            <span>Max Score:</span>
            <strong><?php echo $currentTest['max_score']; ?></strong>
        </div>
    </section>
</div>

<section class="card" style="margin-top: 20px;">
    <h2>Assessment Feedback</h2>

    <!-- Dynamic Content Based on Type -->
    <?php if (isset($currentTest['type']) && $currentTest['type'] === 'speaking'): ?>

        <!-- FR15, FR16: Speaking Review (Audio & Transcript) -->
        <div style="background: rgba(0,0,0,0.2); padding: 20px; border-radius: 8px; margin-bottom: 20px;">
            <h3 style="margin-bottom: 15px;">Your Recording</h3>
            <!-- FR16: Replay Recordings -->
            <audio controls style="width: 100%; margin-bottom: 15px;">
                <source src="mock_audio.mp3" type="audio/mpeg">
                Your browser does not support the audio element.
            </audio>

            <!-- FR16: ASR Transcript -->
            <h4 style="color: var(--text-muted); margin-bottom: 10px;">AI Transcript (ASR):</h4>
            <div
                style="padding: 15px; background: rgba(56, 189, 248, 0.1); border-left: 4px solid var(--primary-color); font-style: italic;">
                "<?php echo $currentTest['details']['asr_transcript'] ?? 'Transcript not available.'; ?>"
            </div>

            <div style="margin-top: 20px;">
                <h4 style="color: var(--success); margin-bottom: 10px;">AI Feedback:</h4>
                <p><?php echo $currentTest['details']['feedback'] ?? 'Processing feedback...'; ?></p>
            </div>
        </div>

    <?php elseif (isset($currentTest['type']) && $currentTest['type'] === 'writing'): ?>

        <!-- FR18, FR12: Writing Review (Essay & Feedback) -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <div>
                <h3 style="margin-bottom: 10px;">Your Essay</h3>
                <div
                    style="background: #1e293b; padding: 20px; border-radius: 8px; height: 300px; overflow-y: auto; font-family: courier, monospace; font-size: 0.9rem;">
                    <strong style="display:block; margin-bottom:10px; color:var(--accent-color);">Prompt:
                        <?php echo $currentTest['details']['prompt']; ?></strong>
                    <?php echo $currentTest['details']['essay'] ?? ''; ?>
                </div>
            </div>
            <div>
                <h3 style="margin-bottom: 10px;">AI Critique</h3>
                <div
                    style="background: rgba(168, 85, 247, 0.1); border: 1px solid var(--accent-color); padding: 20px; border-radius: 8px;">
                    <h4 style="color: var(--accent-color); margin-top: 0;">Coherence & Grammar</h4>
                    <p><?php echo $currentTest['details']['ai_corrections'] ?? ''; ?></p>

                    <h4 style="color: var(--accent-color); margin-top: 20px;">Vocabulary Range</h4>
                    <p>Good use of 'illustrates'. Try to use more varied transition words instead of 'and'.</p>

                    <div style="margin-top: 20px; padding-top: 10px; border-top: 1px solid rgba(255,255,255,0.1);">
                        <strong>Est. IELTS Score:</strong> <span class="badge badge-b2">6.5</span>
                    </div>
                </div>
            </div>
        </div>



    <?php elseif (isset($currentTest['type']) && $currentTest['type'] === 'listening'): ?>

    <?php $items = $currentTest['details']['items'] ?? []; ?>

    <div style="padding: 10px 0;">
        <h3 style="text-align:center; margin-bottom: 15px;">Listening Answers Review</h3>

        <?php if (!empty($items)): ?>
            <?php foreach ($items as $idx => $it): ?>
                <?php
                    $u = $it['user_index'] ?? null;
                    $ci = $it['correct_index'] ?? null;
                    $choices = $it['choices'] ?? [];
                    $isCorrect = ($u !== null && $ci !== null && intval($u) === intval($ci));
                ?>
                <div style="padding:12px; border:1px solid var(--border-color); border-radius:10px; margin:10px 0;">
                    <div style="font-weight:600;">
                        Q<?php echo $idx + 1; ?>: <?php echo htmlspecialchars($it['stem'] ?? ''); ?>
                    </div>

                    <div style="margin-top:6px; opacity:.85;">
                        Your answer:
                        <strong>
                            <?php echo ($u !== null && isset($choices[$u])) ? htmlspecialchars($choices[$u]) : "—"; ?>
                        </strong>
                        <span style="margin-left:10px;"><?php echo $isCorrect ? "Correct" : "Wrong"; ?></span>
                    </div>

                    <div style="margin-top:4px; opacity:.85;">
                        Correct:
                        <strong>
                            <?php echo ($ci !== null && isset($choices[$ci])) ? htmlspecialchars($choices[$ci]) : "—"; ?>
                        </strong>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="color:var(--text-muted); text-align:center;">
                This attempt doesn’t have stored answer details. (Old attempt or details were not saved.)
                Please retake the test after the fix.
            </p>
        <?php endif; ?>
    </div>




    <?php else: ?>

    <?php $items = $currentTest['details']['items'] ?? []; ?>

    <h3 style="margin-top: 10px;">Answers Review</h3>

    <?php if (!empty($items)): ?>
        <?php foreach ($items as $idx => $it): ?>
            <?php
                $u = $it['user_index'] ?? null;
                $ci = $it['correct_index'] ?? null;
                $choices = $it['choices'] ?? [];
                $isCorrect = ($u !== null && $ci !== null && intval($u) === intval($ci));
            ?>
            <div style="padding:12px; border:1px solid var(--border-color); border-radius:10px; margin:10px 0;">
                <div style="font-weight:600;">
                    Q<?php echo $idx + 1; ?>: <?php echo htmlspecialchars($it['stem'] ?? ''); ?>
                </div>

                <div style="margin-top:6px; opacity:.85;">
                    Your answer:
                    <strong>
                        <?php echo ($u !== null && isset($choices[$u])) ? htmlspecialchars($choices[$u]) : "—"; ?>
                    </strong>
                    <span style="margin-left:10px;"><?php echo $isCorrect ? "Correct" : "Wrong"; ?></span>
                </div>

                <div style="margin-top:4px; opacity:.85;">
                    Correct:
                    <strong>
                        <?php echo ($ci !== null && isset($choices[$ci])) ? htmlspecialchars($choices[$ci]) : "—"; ?>
                    </strong>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p style="color:var(--text-muted);">
            This attempt doesn’t have stored answer details. Please retake the test after the fix.
        </p>
    <?php endif; ?>

<?php endif; ?>




</section>

<?php require_once '../includes/footer.php'; ?>