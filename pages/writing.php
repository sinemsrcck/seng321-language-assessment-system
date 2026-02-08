<?php
$page = 'writing';
$path_prefix = '../';
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/mock_data.php';
require_once __DIR__ . '/../includes/ai_service.php';
require_once __DIR__ . '/../includes/header.php';

$sessionKey = 'writing_prompt';
$prompt = $_SESSION[$sessionKey] ?? null;
// Reset (new prompt + clear saved flags)
if (isset($_GET['reset'])) {
    unset($_SESSION[$sessionKey]);
    unset($_SESSION['writing_saved_hash']);
    header("Location: writing.php");
    exit;
}


// Generate prompt if not exists
if (!$prompt && isset($_GET['start'])) {
    $profile = getUserProfile();
    $cefr = $profile['current_level'] ?? 'B1';
    
    // Generate writing prompt using AI
    if (AI_MODE === 'live' && !empty(GEMINI_API_KEY)) {
        $promptText = geminiCallJson("
You are an expert English teacher. Create a writing prompt for a CEFR {$cefr} level student.

REQUIREMENTS:
- The prompt should require an essay of 250-450 words.
- It should be appropriate for {$cefr} level.
- Return ONLY the prompt text, no JSON, no markdown, just the prompt question/topic.
- Make it engaging and relevant.

Example format:
'Write an essay discussing the advantages and disadvantages of remote work. Include your personal opinion and support your arguments with examples.'

Now create a similar prompt for {$cefr} level:
");
        
        if (!empty($promptText)) {
            $prompt = trim(cleanJson($promptText));
        }
    }
    
    // Fallback prompt
    if (empty($prompt)) {
        $fallbackPrompts = [
            "Write an essay discussing the advantages and disadvantages of social media. Include your personal opinion and support your arguments with examples. (250-450 words)",
            "Describe a place you would like to visit in the future. Explain why you want to go there and what you would do. (250-450 words)",
            "Some people believe that technology makes our lives easier, while others think it creates more problems. Discuss both views and give your own opinion. (250-450 words)"
        ];
        $prompt = $fallbackPrompts[array_rand($fallbackPrompts)];
    }
    
    $_SESSION[$sessionKey] = $prompt;
    header("Location: writing.php");
    exit;
}
?>

<?php if (!$prompt): ?>
    <section class="card" style="margin-top:16px;">
        <h2>Ready to start?</h2>
        <p>You will have 50 minutes to write an essay of 250-450 words based on an AI-generated prompt.</p>
        <a class="btn-primary" href="writing.php?start=1">Start Writing</a>
    </section>
<?php else: ?>
    <section class="card" style="margin-top:16px;">
        <h2>Writing Prompt</h2>
        <p style="white-space:pre-wrap; line-height:1.6; padding:12px; background:#f5f5f5; border-radius:8px; color:#000;">
            <?php echo htmlspecialchars($prompt); ?>
        </p>
    </section>

    <button id="btnStart" class="btn-primary" style="margin-top:16px;">Begin Writing</button>

    <div id="panel" style="display:none; margin-top:16px;">
        <section class="card">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; margin-bottom:12px;">
                <div><b>Time left:</b> <span id="timeLeft">50:00</span></div>
                <div><b>Words:</b> <span id="wordCount">0</span> / 250-450</div>
            </div>
            <textarea id="essay" rows="14" style="width:100%; padding:12px; font-family:inherit; font-size:14px;" placeholder="Start writing your essay here..."></textarea>
            <div style="margin-top:12px;">
                <button id="btnSubmit" class="btn-primary">Submit Essay</button>
                <p id="status" style="margin-top:8px;"></p>
            </div>
        </section>

        <section class="card writing-eval" style="margin-top:16px; display:none;" id="resultSection">

            <h3>Evaluation Results</h3>
            <div id="evaluationDisplay"></div>
        </section>
    </div>
<?php endif; ?>

<script>
  document.addEventListener('DOMContentLoaded', function() {
    const btnStart = document.getElementById('btnStart');
    const panel = document.getElementById('panel');
    const essayEl = document.getElementById('essay');
    const wordCountEl = document.getElementById('wordCount');
    const timeLeftEl = document.getElementById('timeLeft');
    const btnSubmit = document.getElementById('btnSubmit');
    const statusEl = document.getElementById('status');
    const resultSection = document.getElementById('resultSection');
    const evaluationDisplay = document.getElementById('evaluationDisplay');
    
    let timerInterval = null;
    let timeRemaining = 50 * 60; // 50 minutes in seconds
    const promptText = "<?php echo addslashes($prompt ?? ''); ?>";

    function countWords(text) {
      const trimmed = text.trim();
      if (!trimmed) return 0;
      return trimmed.split(/\s+/).length;
    }

    function formatTime(seconds) {
      const mins = Math.floor(seconds / 60);
      const secs = seconds % 60;
      return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
    }

    function startTimer() {
      if (!timeLeftEl) return;
      timeLeftEl.textContent = formatTime(timeRemaining);
      timerInterval = setInterval(() => {
        timeRemaining--;
        if (timeRemaining < 0) timeRemaining = 0;
        timeLeftEl.textContent = formatTime(timeRemaining);
        
        if (timeRemaining === 0) {
          clearInterval(timerInterval);
          alert("Time's up! Submitting your essay...");
          submitEssay(true);
        }
      }, 1000);
    }

    if (btnStart && panel) {
      btnStart.addEventListener('click', () => {
        panel.style.display = 'block';
        btnStart.style.display = 'none';
        startTimer();
        if (essayEl) essayEl.focus();
      });
    }

    if (essayEl && wordCountEl) {
      essayEl.addEventListener('input', () => {
        const wc = countWords(essayEl.value);
        wordCountEl.textContent = wc;
        if (wc < 250) {
          wordCountEl.style.color = '#d32f2f';
        } else if (wc > 450) {
          wordCountEl.style.color = '#f57c00';
        } else {
          wordCountEl.style.color = '#388e3c';
        }
      });
    }

    async function submitEssay(isAuto = false) {
      if (!essayEl) return;
      
      const text = essayEl.value.trim();
      if (text.length < 50 && !isAuto) {
        alert("Your essay is too short. Please write at least a few sentences.");
        return;
      }

      if (timerInterval) clearInterval(timerInterval);
      
      if (btnSubmit) {
        btnSubmit.disabled = true;
        btnSubmit.textContent = "Analyzing Essay...";
      }
      if (statusEl) statusEl.textContent = "Evaluating your essay...";

      try {
        const res = await fetch('api/evaluate_writing.php', {
          method: 'POST',
          body: JSON.stringify({
            topic: promptText,
            text: text
          }),
          headers: { 'Content-Type': 'application/json' }
        });

        const data = await res.json();
        if (data.error) throw new Error(data.error);

        if (data.evaluation && evaluationDisplay) {
          const eval = data.evaluation;
          function esc(str) {
  return String(str ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#039;');
}

evaluationDisplay.innerHTML = `
  <div style="padding:12px; border:1px solid var(--border-color); border-radius:10px; background:rgba(255,255,255,0.04);">
    <div style="font-weight:800; font-size:1.05rem; margin-bottom:8px;">Summary</div>
    <div><strong>CEFR Level:</strong> ${esc(eval.cefr || 'N/A')}</div>
    <div><strong>IELTS Estimate:</strong> ${esc(eval.ielts_estimate || 'N/A')}</div>
    <div><strong>TOEFL Estimate:</strong> ${esc(eval.toefl_estimate || 'N/A')}</div>
    <div><strong>Word Count:</strong> ${esc(eval.word_count || countWords(text))}</div>
  </div>

  <div style="margin-top:14px;">
    <div style="font-weight:800; margin-bottom:6px;">Diagnostic</div>
    <p style="margin:0; opacity:.95;">${esc(eval.diagnostic || 'Evaluation completed.')}</p>
  </div>

  ${Array.isArray(eval.strengths) && eval.strengths.length ? `
    <div style="margin-top:14px;">
      <div style="font-weight:800; margin-bottom:6px;">Strengths</div>
      <ul style="margin:0; padding-left:18px;">
        ${eval.strengths.map(s => `<li>${esc(s)}</li>`).join('')}
      </ul>
    </div>
  ` : ''}

  ${Array.isArray(eval.improvements) && eval.improvements.length ? `
    <div style="margin-top:14px;">
      <div style="font-weight:800; margin-bottom:6px;">Areas for Improvement</div>
      <ul style="margin:0; padding-left:18px;">
        ${eval.improvements.map(i => `<li>${esc(i)}</li>`).join('')}
      </ul>
    </div>
  ` : ''}

  ${Array.isArray(eval.next_steps) && eval.next_steps.length ? `
    <div style="margin-top:14px;">
      <div style="font-weight:800; margin-bottom:6px;">Next Steps</div>
      <ul style="margin:0; padding-left:18px;">
        ${eval.next_steps.map(n => `<li>${esc(n)}</li>`).join('')}
      </ul>
    </div>
  ` : ''}

  <div style="display:flex; gap:10px; margin-top:16px;">
    <a class="btn" href="reports.php">Go to Reports</a>
    <a class="btn" href="writing.php?reset=1">Restart</a>
  </div>
`;

          if (resultSection) {
            resultSection.style.display = 'block';
            resultSection.scrollIntoView({ behavior: 'smooth' });
          }
          if (statusEl) statusEl.textContent = "Evaluation completed and saved.";
        } else {
          if (statusEl) statusEl.textContent = "Error: " + (data.error || "Evaluation failed");
        }
      } catch (e) {
        if (statusEl) statusEl.textContent = "Error: " + (e?.message || e);
        if (btnSubmit) {
          btnSubmit.disabled = false;
          btnSubmit.textContent = "Submit Essay";
        }
      }
    }

    if (btnSubmit) {
      btnSubmit.addEventListener('click', () => submitEssay(false));
    }
  });
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>