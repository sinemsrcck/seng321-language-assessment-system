<?php
session_start();
$page = 'todo';

require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user'])) {
    header("Location: ../login_part/index.php");
    exit;
}

$userId = (int)($_SESSION['user']['id'] ?? 0);

/* ======================
   HANDLE FORM SUBMITS
====================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ADD TASK
    if (isset($_POST['add'])) {
        $taskText = trim((string)($_POST['task_text'] ?? ''));
        $priority = (string)($_POST['priority'] ?? 'Medium');

        if ($taskText !== '') {
            $stmt = $pdo->prepare("
    INSERT INTO todos (user_id, title, priority)
    VALUES (?, ?, ?)
");

            // NOTE: Eğer sende priority kolonu yoksa aşağıyı bununla değiştir:
            // INSERT INTO todos (user_id, title) VALUES (?, ?)
            $stmt->execute([$userId, $taskText, $priority]);
        }
    }

    // DELETE TASK
    if (isset($_POST['delete'])) {
        $stmt = $pdo->prepare("
            DELETE FROM todos
            WHERE id = ? AND user_id = ?
        ");
        $stmt->execute([
            (int)($_POST['delete_id'] ?? 0),
            $userId
        ]);
    }

    // TOGGLE COMPLETE
    if (isset($_POST['toggle'])) {
        $stmt = $pdo->prepare("
            UPDATE todos
            SET is_done = NOT is_done
            WHERE id = ? AND user_id = ?
        ");
        $stmt->execute([
            (int)($_POST['toggle_id'] ?? 0),
            $userId
        ]);
    }

    // UPDATE TASK
    if (isset($_POST['update'])) {
        $taskText = trim((string)($_POST['task_text'] ?? ''));
        $priority = (string)($_POST['priority'] ?? 'Medium');
        $updateId = (int)($_POST['update_id'] ?? 0);

        if ($taskText !== '' && $updateId > 0) {
            $stmt = $pdo->prepare("
                UPDATE todos
                SET title = ?, priority = ?
                WHERE id = ? AND user_id = ?
            ");
            // NOTE: Eğer sende priority kolonu yoksa aşağıyı bununla değiştir:
            // UPDATE todos SET title = ? WHERE id = ? AND user_id = ?
            $stmt->execute([$taskText, $priority, $updateId, $userId]);
        }
    }

    // POST-Redirect-GET (yenileyince tekrar eklemesin)
    header("Location: todo.php");
    exit;
}

/* ======================
   FETCH TODOS FROM DB
====================== */

$stmt = $pdo->prepare("
    SELECT *
    FROM todos
    WHERE user_id = ?
    ORDER BY is_done ASC, created_at DESC
");
$stmt->execute([$userId]);
$todos = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ======================
   EDIT MODE
====================== */

$editHeader = "Add New Task";
$editTask = "";
$editPriority = "Medium";
$editId = "";

if (isset($_GET['edit'])) {
    $editHeader = "Edit Task";
    $idToEdit = (int)$_GET['edit'];

    foreach ($todos as $t) {
        if ((int)$t['id'] === $idToEdit) {
            $editTask = (string)($t['title'] ?? '');
            $editPriority = (string)($t['priority'] ?? 'Medium');
            $editId = (string)$t['id'];
            break;
        }
    }
}

$path_prefix = '../';
require_once '../includes/header.php';
?>

<div class="dashboard-grid">

    <!-- TASK FORM -->
    <section class="card">
        <h2><?= htmlspecialchars($editHeader) ?></h2>

        <form method="POST" action="todo.php">
            <input type="text" name="task_text"
                   placeholder="What do you need to study?"
                   required
                   value="<?= htmlspecialchars($editTask) ?>">

            <select name="priority">
                <option value="High" <?= ($editPriority === 'High') ? 'selected' : '' ?>>High Priority</option>
                <option value="Medium" <?= ($editPriority === 'Medium') ? 'selected' : '' ?>>Medium Priority</option>
                <option value="Low" <?= ($editPriority === 'Low') ? 'selected' : '' ?>>Low Priority</option>
            </select>

            <?php if ($editId): ?>
                <input type="hidden" name="update_id" value="<?= htmlspecialchars($editId) ?>">
                <button type="submit" name="update" class="btn btn-primary" style="width: 100%;">
                    Update Task
                </button>
                <a href="todo.php" class="btn"
                   style="width: 100%; text-align: center; margin-top: 10px; background: rgba(255,255,255,0.1);">
                    Cancel
                </a>
            <?php else: ?>
                <button type="submit" name="add" class="btn btn-primary" style="width: 100%;">
                    Add Task
                </button>
            <?php endif; ?>
        </form>
    </section>

    <!-- TASK LIST -->
    <section class="card">
        <h2>Your Responsibilities</h2>

        <div class="todo-list">
            <?php if (empty($todos)): ?>
                <p style="color: var(--text-muted); text-align: center; padding: 20px;">
                    No tasks yet. Good job!
                </p>
            <?php else: ?>
                <?php foreach ($todos as $todo): ?>
                    <?php
                        $isDone = !empty($todo['is_done']); // 0/1
                        $priority = (string)($todo['priority'] ?? 'Medium');
                        $badgeClass = ($priority === 'High') ? 'badge-a1' : (($priority === 'Low') ? 'badge-b1' : 'badge-b2');
                    ?>
                    <div class="todo-item <?= $isDone ? 'is_done' : '' ?>">
                        <div style="flex-grow: 1;">
                            <span style="display: block; font-weight: 500; font-size: 1.05rem;">
                                <?= htmlspecialchars((string)($todo['title'] ?? '')) ?>
                            </span>
                            <span class="badge <?= $badgeClass ?>"
                                  style="font-size: 0.7rem; margin-top: 5px; display: inline-block;">
                                <?= htmlspecialchars($priority) ?>
                            </span>
                        </div>

                        <div class="todo-actions">
                            <!-- TOGGLE -->
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="toggle_id" value="<?= (int)$todo['id'] ?>">
                                <button type="submit" name="toggle" class="btn-icon btn-check" title="Toggle Complete">
                                    &#10003;
                                </button>
                            </form>

                            <!-- EDIT -->
                            <a href="todo.php?edit=<?= (int)$todo['id'] ?>" class="btn-icon" title="Edit"
                               style="text-decoration: none;">
                                &#9998;
                            </a>

                            <!-- DELETE -->
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="delete_id" value="<?= (int)$todo['id'] ?>">
                                <button type="submit" name="delete" class="btn-icon btn-delete" title="Delete">
                                    &times;
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

</div>

<?php require_once '../includes/footer.php'; ?>
