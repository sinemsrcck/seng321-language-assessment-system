<?php
$page = 'reports';
$path_prefix = '../';

// Auth + mock data
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/mock_data.php';

// Header
require_once __DIR__ . '/../includes/header.php';

// Role
$role = strtolower(trim($_SESSION['user']['role'] ?? ''));

// Data
$results = function_exists('getTestResults') ? getTestResults() : [];
$profile = function_exists('getUserProfile') ? getUserProfile() : [
  'current_level' => 'N/A',
  'ielts_estimate' => 'N/A',
  'toefl_estimate' => 'N/A'
];
?>

<?php if ($role === 'learner'): ?>

<!-- ================= PERFORMANCE ANALYTICS (LEARNER ONLY) ================= -->

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <h1>Performance Analytics</h1>
    <button class="btn btn-primary" onclick="window.print()">Download Report PDF</button>
</div>

<div style="display:flex; gap:16px; align-items:center; margin-bottom:16px;">
    <div style="padding:12px; background:rgba(56,189,248,0.06); border-radius:8px;">
        <div style="font-size:0.9rem; color:var(--text-muted);">Current CEFR</div>
        <div style="font-weight:800; font-size:1.3rem;">
            <?= htmlspecialchars($profile['current_level']) ?>
        </div>
        <div style="font-size:0.8rem; color:var(--text-muted);">
            Based on your last 5 assessment results
        </div>
    </div>

    <div style="padding:12px; background:rgba(168,85,247,0.06); border-radius:8px;">
        <div style="font-size:0.9rem; color:var(--text-muted);">IELTS Estimate</div>
        <div style="font-weight:800; font-size:1.1rem;">
            <?= htmlspecialchars($profile['ielts_estimate']) ?>
        </div>
    </div>

    <div style="padding:12px; background:rgba(56,189,248,0.03); border-radius:8px;">
        <div style="font-size:0.9rem; color:var(--text-muted);">TOEFL Estimate</div>
        <div style="font-weight:800; font-size:1.1rem;">
            <?= htmlspecialchars($profile['toefl_estimate']) ?>
        </div>
    </div>
</div>

<div class="dashboard-grid">
    <section class="card grid-col-2">
        <h2>Skill Proficiency Growth</h2>
        <canvas id="mainChart" height="100"></canvas>
    </section>

    <section class="card">
        <h2>Skill Balance</h2>
        <canvas id="radarChart" height="200"></canvas>
    </section>
</div>

<?php endif; ?>

<!-- ================= PREVIOUS RESULTS (ALL ROLES) ================= -->

<section class="card" style="margin-top: 20px;">
    <h2>Previous Result</h2>
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; margin-top: 10px;">
            <thead>
                <tr style="text-align: left; border-bottom: 1px solid var(--text-muted); color: var(--text-muted);">
                    <th style="padding: 10px;">Date</th>
                    <th style="padding: 10px;">Test Name</th>
                    <th style="padding: 10px;">Score</th>
                    <th style="padding: 10px;">Level</th>
                    <th style="padding: 10px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($results as $row): ?>
                    <tr style="border-bottom: 1px solid var(--border-color);">
                        <td style="padding: 12px;">
                            <?= htmlspecialchars($row['date']) ?>
                        </td>
                        <td style="padding: 12px; font-weight: 500;">
                            <?= htmlspecialchars($row['test']) ?>
                        </td>
                        <td style="padding: 12px; color: var(--accent-color);">
                            <?= htmlspecialchars($row['score'] . '/' . $row['max_score']) ?>
                        </td>
                        <td style="padding: 12px;">
                            <span class="badge badge-b1">
                                <?= htmlspecialchars($row['level']) ?>
                            </span>
                        </td>
                        <td style="padding: 12px;">
                            <a href="review.php?id=<?= (int)$row['id'] ?>"
                               class="btn btn-sm btn-primary">
                               Review Answers
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- ================= CHART SCRIPTS (UNCHANGED) ================= -->
<script>
    // Line Chart
    const mainCtx = document.getElementById('mainChart')?.getContext('2d');
    if (mainCtx) {
        new Chart(mainCtx, {
            type: 'line',
            data: {
                labels: ['Week 1', 'Week 2', 'Week 3', 'Week 4', 'Week 5', 'Week 6'],
                datasets: [{
                    label: 'Overall Accuracy',
                    data: [55, 60, 58, 65, 70, 72],
                    borderColor: '#a855f7',
                    backgroundColor: 'rgba(168, 85, 247, 0.2)',
                    fill: true,
                    tension: 0.4
                }]
            }
        });
    }

    const radarCtx = document.getElementById('radarChart').getContext('2d');
    new Chart(radarCtx, {
        type: 'radar',
        data: {
            labels: ['Reading', 'Writing', 'Listening', 'Speaking', 'Grammar'],
            datasets: [{
                label: 'Current Skills',
                data: [80, 65, 75, 50, 85],
                fill: true,
                backgroundColor: 'rgba(56, 189, 248, 0.2)',
                borderColor: '#38bdf8',
                pointBackgroundColor: '#38bdf8'
            }]
        },
        options: {
            elements: { line: { borderWidth: 3 } },
            scales: {
                r: {
                    angleLines: { color: 'rgba(255,255,255,0.1)' },
                    grid: { color: 'rgba(255,255,255,0.1)' },
                    pointLabels: { color: '#f8fafc' },
                    ticks: { display: false }
                }
            }
        }
    });
</script>

<?php require_once '../includes/footer.php'; ?>