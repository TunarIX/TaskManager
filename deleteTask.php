<?php

session_start();

require_once __DIR__ . '/config/connectDB.inc.php';
require_once __DIR__ . '/classes/task.php';

function escape($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$currentTask = null;

// Validate task ID
$idTask = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$idTask || $idTask < 1) {
    http_response_code(400);
    exit("Invalid task ID.");
}

try {

    $database = new Database();
    $pdo = $database->connect();

    $task = new Task($pdo);

    $currentTask = $task->getById($idTask);

    if (!$currentTask) {
        http_response_code(404);
        exit("Task not found.");
    }

    // Process deletion
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $token = $_POST['csrf_token'] ?? '';

        if (!is_string($token) ||
            !hash_equals($_SESSION['csrf_token'], $token)) {

            $error = "Invalid security token.";

        } else {

            if ($task->delete($idTask)) {

                $_SESSION['dashboard_success'] =
                    "Task deleted successfully!";

                header("Location: index.php", true, 303);
                exit;

            } else {

                $error = "Task could not be deleted.";
            }
        }
    }

} catch (PDOException $e) {

    error_log($e->getMessage());

    $error = "Database error.";
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Delete Task - Task Manager</title>

    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/pages.css">

</head>

<body>

<header>

    <h1>Task Manager</h1>

    <nav>
        <a href="index.php" class="active">Dashboard</a>
        <a href="createTask.php">Create Task</a>
        <a href="statistics.php">Statistics</a>
    </nav>

</header>

<main>

    <div class="delete-container">

        <div class="page-title">

            <h2>Delete Task</h2>

            <p>Review the task before permanently deleting it.</p>

        </div>

        <?php if ($error !== ''): ?>

            <div class="alert alert-error" role="alert">
                <?= escape($error) ?>
            </div>

        <?php endif; ?>

        <?php if ($currentTask): ?>

            <section class="panel danger-panel">

                <h2>Confirm Deletion</h2>

                <p>Are you sure you want to delete this task?</p>

                <div class="task-details">

                    <p>
                        <strong>Task ID:</strong>
                        #<?= escape($currentTask['idTask']) ?>
                    </p>

                    <p>
                        <strong>Title:</strong>
                        <?= escape($currentTask['title']) ?>
                    </p>

                    <p>
                        <strong>Description:</strong>
                        <?= escape($currentTask['description'] ?? '—') ?>
                    </p>

                    <p>
                        <strong>Due Date:</strong>
                        <?= escape($currentTask['deadline'] ?? '—') ?>
                    </p>

                </div>

                <div class="warning-box">

                    <strong>Warning: This action cannot be undone.</strong>

                    <p>
                        The task, its requirement relationships and
                        status history will be permanently deleted.
                    </p>

                </div>

                <form method="POST"
                      action="deleteTask.php?id=<?= escape($idTask) ?>">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= escape($_SESSION['csrf_token']) ?>">

                    <div class="page-actions">

                        <a href="index.php"
                           class="btn btn-secondary">
                            Cancel
                        </a>

                        <button type="submit" class="btn-danger">
                            Confirm Delete
                        </button>

                    </div>

                </form>

            </section>

        <?php else: ?>

            <a href="index.php" class="btn">
                Return to Dashboard
            </a>

        <?php endif; ?>

    </div>

</main>

<footer>

    <p>Task Manager &copy; 2026 | PHP &amp; MySQL</p>

</footer>

</body>

</html>