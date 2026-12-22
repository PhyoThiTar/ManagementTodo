<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/../config/database.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function redirectTo(string $url = 'index.php'): never
{
    header('Location: ' . $url);
    exit;
}

function requirePostAndCsrf(string $token): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        exit('Invalid request.');
    }
}

$message = $_SESSION['message'] ?? null;
$error = $_SESSION['error'] ?? null;
unset($_SESSION['message'], $_SESSION['error']);
$editTodo = null;

try {
    $pdo = getDatabaseConnection();
    $action = $_GET['action'] ?? '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        requirePostAndCsrf((string) ($_POST['csrf_token'] ?? ''));
        $postAction = (string) ($_POST['action'] ?? '');

        if ($postAction === 'create') {
            $title = trim((string) ($_POST['title'] ?? ''));
            $description = trim((string) ($_POST['description'] ?? ''));
            if ($title === '') {
                throw new InvalidArgumentException('A task title is required.');
            }
            $stmt = $pdo->prepare('INSERT INTO todos (title, description) VALUES (:title, :description)');
            $stmt->execute(['title' => $title, 'description' => $description !== '' ? $description : null]);
            $_SESSION['message'] = 'Task added successfully.';
            redirectTo();
        }

        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id) {
            throw new InvalidArgumentException('Invalid task ID.');
        }

        if ($postAction === 'update') {
            $title = trim((string) ($_POST['title'] ?? ''));
            $description = trim((string) ($_POST['description'] ?? ''));
            if ($title === '') {
                throw new InvalidArgumentException('A task title is required.');
            }
            $stmt = $pdo->prepare('UPDATE todos SET title = :title, description = :description WHERE id = :id');
            $stmt->execute(['title' => $title, 'description' => $description !== '' ? $description : null, 'id' => $id]);
            $_SESSION['message'] = 'Task updated successfully.';
            redirectTo();
        }

        if ($postAction === 'toggle') {
            $stmt = $pdo->prepare('UPDATE todos SET is_completed = NOT is_completed WHERE id = :id');
            $stmt->execute(['id' => $id]);
            $_SESSION['message'] = 'Task status updated.';
            redirectTo();
        }

        if ($postAction === 'delete') {
            $stmt = $pdo->prepare('DELETE FROM todos WHERE id = :id');
            $stmt->execute(['id' => $id]);
            $_SESSION['message'] = 'Task deleted.';
            redirectTo();
        }
    }

    if ($action === 'edit') {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id) {
            throw new InvalidArgumentException('Invalid task ID.');
        }
        $stmt = $pdo->prepare('SELECT id, title, description FROM todos WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $editTodo = $stmt->fetch();
        if (!$editTodo) {
            throw new InvalidArgumentException('Task not found.');
        }
    }

    $filter = $_GET['filter'] ?? 'all';
    $where = '';
    if ($filter === 'active') {
        $where = 'WHERE is_completed = 0';
    } elseif ($filter === 'completed') {
        $where = 'WHERE is_completed = 1';
    } else {
        $filter = 'all';
    }
    $todos = $pdo->query("SELECT id, title, description, is_completed, created_at FROM todos $where ORDER BY is_completed ASC, created_at DESC")->fetchAll();
} catch (Throwable $exception) {
    if ($exception instanceof PDOException && str_contains($exception->getMessage(), 'Unknown database')) {
        $error = 'Database not found. Import sql/schema.sql before using the app.';
    } elseif (!$error) {
        $error = $exception->getMessage();
    }
    $todos = $todos ?? [];
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ToDo App</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="site-header">
    <div class="container">
        <h1>ToDo App</h1>
        <p>Keep your tasks organized with a simple, focused workflow.</p>
    </div>
</header>
<main class="container">
    <?php if ($message): ?><div class="alert"><?= e($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

    <section class="panel">
        <h2><?= $editTodo ? 'Edit task' : 'Add a task' ?></h2>
        <form method="post" action="index.php" class="form-grid">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="<?= $editTodo ? 'update' : 'create' ?>">
            <?php if ($editTodo): ?><input type="hidden" name="id" value="<?= (int) $editTodo['id'] ?>"><?php endif; ?>
            <div>
                <label for="title">Title</label>
                <input id="title" name="title" type="text" maxlength="255" required value="<?= e((string) ($editTodo['title'] ?? '')) ?>" placeholder="What needs to be done?">
            </div>
            <div>
                <label for="description">Description <span style="font-weight:normal;color:#647089;">(optional)</span></label>
                <textarea id="description" name="description" placeholder="Add useful details..."><?= e((string) ($editTodo['description'] ?? '')) ?></textarea>
            </div>
            <div class="actions">
                <button type="submit" class="button-primary"><?= $editTodo ? 'Save changes' : 'Add task' ?></button>
                <?php if ($editTodo): ?><a class="button button-secondary" href="index.php">Cancel</a><?php endif; ?>
            </div>
        </form>
    </section>

    <section>
        <div class="filters" style="margin-bottom:1rem;">
            <strong>Tasks</strong>
            <a class="button <?= $filter === 'all' ? 'button-primary' : 'button-secondary' ?>" href="?filter=all">All</a>
            <a class="button <?= $filter === 'active' ? 'button-primary' : 'button-secondary' ?>" href="?filter=active">Active</a>
            <a class="button <?= $filter === 'completed' ? 'button-primary' : 'button-secondary' ?>" href="?filter=completed">Completed</a>
        </div>
        <div class="todo-list">
            <?php if (!$todos): ?><div class="panel empty">No tasks found. Add your first task above.</div><?php endif; ?>
            <?php foreach ($todos as $todo): ?>
                <article class="todo-item <?= $todo['is_completed'] ? 'completed' : '' ?>">
                    <div class="todo-content">
                        <h3><?= e($todo['title']) ?></h3>
                        <?php if ($todo['description']): ?><p><?= e($todo['description']) ?></p><?php endif; ?>
                        <div class="todo-meta">Created <?= e(date('M j, Y g:i A', strtotime($todo['created_at']))) ?></div>
                    </div>
                    <div class="todo-actions">
                        <form method="post" action="index.php">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="id" value="<?= (int) $todo['id'] ?>">
                            <button type="submit" class="<?= $todo['is_completed'] ? 'button-secondary' : 'button-success' ?>"><?= $todo['is_completed'] ? 'Mark active' : 'Complete' ?></button>
                        </form>
                        <a class="button button-secondary" href="?action=edit&amp;id=<?= (int) $todo['id'] ?>">Edit</a>
                        <form method="post" action="index.php" onsubmit="return confirm('Delete this task?');">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $todo['id'] ?>">
                            <button type="submit" class="button-danger">Delete</button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
</main>
<footer class="site-footer"><div class="container">PHP + MySQL ToDo App</div></footer>
</body>
</html>
