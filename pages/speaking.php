<?php
$page = 'speaking';
$path_prefix = '../';
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/mock_data.php';
require_once __DIR__ . '/../includes/ai_service.php';
require_once __DIR__ . '/../includes/header.php';

if (session_status() === PHP_SESSION_NONE) session_start();

$sessionKey = 'speaking_topic';
$topic = $_SESSION[$sessionKey] ?? null;
$profile = getUserProfile();
$cefr = $profile['current_level'] ?? 'B1';

// Generate topic if not exists
if (!$topic && isset($_GET['start'])) {
    $topic = fetchAISpeakingTopic($cefr);
    $_SESSION[$sessionKey] = $topic;
    header("Location: speaking.php");
    exit;
}
?>

<h2>Speaking Test (10s prep + 150s recording)</h2>

<?php if (!$topic): ?>
    <section class="card" style="margin-top:16px;">
        <h2>Ready to start?</h2>
        <p>You will have 10 seconds to prepare, then 150 seconds (2.5 minutes) to speak about an AI-generated topic.</p>
        <p>Current CEFR: <strong><?php echo htmlspecialchars($cefr); ?></strong></p>
        <a class="btn-primary" href="speaking.php?start=1">Start Speaking</a>
    </section>
<?php else: ?>
    <section class="card" style="margin-top:16px;">
        <h2>Speaking Topic</h2>
        <p style="white-space:pre-wrap; line-height:1.6; padding:12px; background:#f5f5f5; border-radius:8px; color:#000;">
            <?php echo htmlspecialchars($topic); ?>
        </p>
    </section>

    <button id="btnStart" class="btn-primary" style="margin-top:16px;">Begin Speaking</button>

    <div id="prep" class="card" style="margin-top:16px; display:none;">
        <h3>Preparation: <span id="prepTimer">10</span>s</h3>
        <p>Think about what you want to say. Recording will start automatically.</p>
    </div>

    <div id="record" class="card" style="margin-top:16px; display:none;">
        <h3>Recording: <span id="recTimer">150</span>s</h3>

        <div style="margin:12px 0;">
            <button id="btnStop" class="btn-primary">Submit Recording</button>
            <p id="status" style="margin-top:8px;"></p>
        </div>

        <div id="playbackSection" style="display:none; margin-top:16px;">
            <h3>Your Recording</h3>
            <audio id="playback" controls style="width:100%;"></audio>
        </div>

        <div id="resultSection" style="display:none; margin-top:16px;">
            <h3>Evaluation Results</h3>
            <div id="evaluationDisplay" style="color: var(--text);"></div>
        </div>
    </div>

<script>
let attemptId = null, mediaRecorder = null, chunks = [];
let prepLeft = 10, recLeft = 150, prepInterval = null, recInterval = null;

// SpeechRecognition (browser transcript)
let recognition = null;
let recordedTranscript = '';
let interimTranscript = '';
let shouldKeepRecognizing = false;

async function startAttempt() {
  const fd = new FormData();
  fd.append('type', 'speaking');

  const res = await fetch('api/start_attempt.php', { method: 'POST', body: fd });
  const data = await res.json();
  attemptId = data.attempt_id;
  if (!attemptId) throw new Error("attempt_id missing");
}

async function startMic() {
  const stream = await navigator.mediaDevices.getUserMedia({ audio: true });

  const options = {};
  if (MediaRecorder.isTypeSupported('audio/webm')) options.mimeType = 'audio/webm';

  mediaRecorder = new MediaRecorder(stream, options);
  chunks = [];
  mediaRecorder.ondataavailable = (e) => { if (e.data.size > 0) chunks.push(e.data); };
  mediaRecorder.start();
}

function startPrep() {
  document.getElementById('btnStart').disabled = true;
  document.getElementById('prep').style.display = 'block';
  prepLeft = 10;
  document.getElementById('prepTimer').textContent = prepLeft;

  prepInterval = setInterval(async () => {
    prepLeft--;
    document.getElementById('prepTimer').textContent = prepLeft;
    if (prepLeft <= 0) {
      clearInterval(prepInterval);
      document.getElementById('prep').style.display = 'none';
      await beginRecording();
    }
  }, 1000);
}

function startSpeechRecognition() {
  recordedTranscript = '';
  interimTranscript = '';
  shouldKeepRecognizing = false;

  const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
  if (!SpeechRecognition) return;

  recognition = new SpeechRecognition();
  recognition.lang = 'en-US';
  recognition.continuous = true;
  recognition.interimResults = true;

  shouldKeepRecognizing = true;

  recognition.onresult = (event) => {
    let interim = '';
    for (let i = event.resultIndex; i < event.results.length; i++) {
      const txt = event.results[i][0].transcript;
      if (event.results[i].isFinal) {
        recordedTranscript += txt + ' ';
      } else {
        interim += txt;
      }
    }
    interimTranscript = interim.trim();
  };

  recognition.onerror = () => { /* sessiz */ };

  recognition.onend = () => {
    if (shouldKeepRecognizing) {
      try { recognition.start(); } catch (e) {}
    }
  };

  try { recognition.start(); } catch (e) {}
}

function stopSpeechRecognition() {
  shouldKeepRecognizing = false;
  if (recognition) {
    try { recognition.stop(); } catch (e) {}
    recognition = null;
  }
}

async function beginRecording() {
  document.getElementById('record').style.display = 'block';

  try {
    await startMic();
  } catch (e) {
    alert("Microphone access denied. Please allow microphone access and try again.");
    throw e;
  }

  startSpeechRecognition();

  recLeft = 150;
  document.getElementById('recTimer').textContent = recLeft;

  recInterval = setInterval(() => {
    recLeft--;
    document.getElementById('recTimer').textContent = recLeft;
    if (recLeft <= 0) {
      clearInterval(recInterval);
      submitSpeaking(true);
    }
  }, 1000);
}

function escapeHtml(str) {
  return String(str)
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#039;');
}

function renderEvaluation(transcript, evalObj) {
  const display = document.getElementById('evaluationDisplay');

  const safeTranscript = (transcript && transcript.trim().length > 0)
    ? transcript.trim()
    : "Transcript could not be captured. (Try Chrome + allow microphone + speak clearly.)";

  const overall =
    evalObj.overall_score ??
    ((evalObj.fluency_score && evalObj.pronunciation_score && evalObj.grammar_score && evalObj.vocabulary_score)
      ? ((parseFloat(evalObj.fluency_score) + parseFloat(evalObj.pronunciation_score) + parseFloat(evalObj.grammar_score) + parseFloat(evalObj.vocabulary_score)) / 4).toFixed(1)
      : 'N/A');

  display.innerHTML = `
    <div class="card" style="margin-top:12px;">
      <h4 style="margin-bottom:8px;">Your Transcript</h4>
      <div style="padding:12px; border:1px solid var(--border-color); border-radius:10px; background:rgba(255,255,255,0.04); color: var(--text);">
        <p style="margin:0; font-style:italic; white-space:pre-wrap; color: var(--text);">"${escapeHtml(safeTranscript)}"</p>
      </div>
    </div>

    <div class="card" style="margin-top:12px;">
      <h4>Summary</h4>
      <div style="padding:12px; border:1px solid var(--border-color); border-radius:10px; background:rgba(255,255,255,0.04); color: var(--text);">
        <div><strong>CEFR Level:</strong> ${escapeHtml(evalObj.cefr || 'N/A')}</div>
        <div><strong>IELTS Estimate:</strong> ${escapeHtml(String(evalObj.ielts_estimate ?? 'N/A'))}</div>
        <div><strong>TOEFL Estimate:</strong> ${escapeHtml(String(evalObj.toefl_estimate ?? 'N/A'))}</div>
        <div><strong>Overall Score:</strong> ${escapeHtml(String(overall))}/10</div>
      </div>
    </div>

    <div class="card" style="margin-top:12px;">
      <h4>Score Breakdown</h4>
      <ul style="color: var(--text);">
        <li>Fluency: ${escapeHtml(String(evalObj.fluency_score ?? 'N/A'))}/10</li>
        <li>Pronunciation: ${escapeHtml(String(evalObj.pronunciation_score ?? 'N/A'))}/10</li>
        <li>Grammar: ${escapeHtml(String(evalObj.grammar_score ?? 'N/A'))}/10</li>
        <li>Vocabulary: ${escapeHtml(String(evalObj.vocabulary_score ?? 'N/A'))}/10</li>
      </ul>
    </div>

    <div class="card" style="margin-top:12px;">
      <h4>Diagnostic</h4>
      <p style="opacity:.95; color: var(--text);">${escapeHtml(evalObj.diagnostic || 'Evaluation completed.')}</p>
    </div>

    ${(Array.isArray(evalObj.strengths) && evalObj.strengths.length) ? `
      <div class="card" style="margin-top:12px;">
        <h4>Strengths</h4>
        <ul style="color: var(--text);">${evalObj.strengths.map(s => `<li>${escapeHtml(String(s))}</li>`).join('')}</ul>
      </div>
    ` : ''}

    ${(Array.isArray(evalObj.improvements) && evalObj.improvements.length) ? `
      <div class="card" style="margin-top:12px;">
        <h4>Areas for Improvement</h4>
        <ul style="color: var(--text);">${evalObj.improvements.map(i => `<li>${escapeHtml(String(i))}</li>`).join('')}</ul>
      </div>
    ` : ''}

    <div style="display:flex; gap:10px; margin-top:14px; flex-wrap:wrap;">
      <a class="btn" href="reports.php">Go to Reports</a>
      <a class="btn" href="speaking.php?start=1">Try Again</a>
    </div>
  `;
}


async function submitSpeaking(isAuto = false) {
  const btn = document.getElementById('btnStop');
  btn.disabled = true;

  document.getElementById('status').textContent = isAuto ? "Auto-submitting..." : "Submitting...";
  if (recInterval) clearInterval(recInterval);

  mediaRecorder.onstop = async () => {
    // recognition final'larının düşmesi için küçük bekleme
    stopSpeechRecognition();
    await new Promise(r => setTimeout(r, 350));

    try {
      const blob = new Blob(chunks, { type: 'audio/webm' });

      // 1) Upload audio once (attempt_id ile)
      const fd = new FormData();
      fd.append('attempt_id', attemptId);
      fd.append('audio', blob, 'speaking.webm');

      const up = await fetch('api/upload_speaking_audio.php', { method: 'POST', body: fd });
      const upData = await up.json();

      if (upData.ok && upData.public_url) {
        document.getElementById('playback').src = upData.public_url;
        document.getElementById('playbackSection').style.display = 'block';
      }

      // 2) Submit attempt
      const fd2 = new FormData();
      fd2.append('attempt_id', attemptId);
      fd2.append('assignment_id', "<?= (int)($_GET['assignment_id'] ?? 0) ?>");
      await fetch('api/submit_attempt.php', { method: 'POST', body: fd2 });

      // 3) Transcript (browser)
      document.getElementById('status').textContent = "Generating transcript (browser)...";
      let transcript = (recordedTranscript || '').trim();
      if (!transcript && interimTranscript) transcript = interimTranscript.trim();

      // 4) Evaluate using AI
      document.getElementById('status').textContent = "Evaluating...";
      const ev = await fetch('api/evaluate_speaking.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          attempt_id: attemptId,
          topic: "<?php echo addslashes($topic); ?>",
          transcript: transcript
        })
      });

      const evData = await ev.json();

      if (evData.ok && evData.evaluation) {
        renderEvaluation(transcript, evData.evaluation);
        document.getElementById('resultSection').style.display = 'block';
        document.getElementById('status').textContent = "Evaluation completed and saved.";
      } else {
        document.getElementById('status').textContent = "Error: " + (evData.error || "Evaluation failed");
      }

    } catch (e) {
      document.getElementById('status').textContent = "Error: " + (e?.message || e);
    }
  };

  mediaRecorder.stop();
}

document.getElementById('btnStart')?.addEventListener('click', async () => {
  try {
    await startAttempt();
    startPrep();
  } catch (e) {
    alert("Start failed: " + (e?.message || e));
  }
});

document.getElementById('btnStop')?.addEventListener('click', () => submitSpeaking(false));
</script>

<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
