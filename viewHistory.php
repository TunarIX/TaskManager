<?php

require_once __DIR__ . '/config/connectDB.inc.php';
require_once __DIR__ . '/classes/task.php';
require_once __DIR__ . '/classes/taskStatusHistory.php';

// Escape HTML output
function escape($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Generate CSS class names
function cssName($value) {
    return strtolower(str_replace(' ', '-', $value));
}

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
    $history = new TaskStatusHistory($pdo);

    $currentTask = $task->getById($idTask);

    if (!$currentTask) {
        http_response_code(404);
        exit("Task not found.");
    }

    $records = $history->getByTaskId($idTask);

} catch (PDOException $e) {

    error_log($e->getMessage());

    http_response_code(500);
    exit("Database error.");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Task History - Task Manager</title>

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

    <div class="detail-container">

        <div class="page-title">

            <h2>Task Status History</h2>

            <p>Track the complete status history of your task.</p>

        </div>

        <section class="panel">

            <h2><?= escape($currentTask['title']) ?></h2>

            <div class="task-details">

                <p>
                    <strong>Task ID:</strong>
                    #<?= escape($currentTask['idTask']) ?>
                </p>

                <p>
                    <strong>Created At:</strong>
                    <?= escape($currentTask['createdAt']) ?>
                </p>

                <p>
                    <strong>Last Updated:</strong>
                    <?= escape($currentTask['updatedAt']) ?>
                </p>

                <p>
                    <strong>Total History Records:</strong>
                    <?= count($records) ?>
                </p>

            </div>

        </section>

        <section class="panel">

            <h2>Status Changes</h2>

            <p class="muted">
                Most recent changes are displayed first.
            </p>

            <?php if (empty($records)): ?>

                <p class="empty-state">
                    No status history available.
                </p>

            <?php else: ?>

                <div class="table-wrapper">

                    <table>

                        <thead>

                            <tr>
                                <th>Previous Status</th>
                                <th>New Status</th>
                                <th>Date &amp; Time</th>
                            </tr>

                        </thead>

                        <tbody>

                        <?php foreach ($records as $item): ?>

                            <tr>

                                <td>

                                    <?php if ($item['previousStatus'] === null): ?>

                                        <span class="badge status-created">
                                            Task Created
                                        </span>

                                    <?php else: ?>

                                        <span class="badge status-<?= escape(cssName($item['previousStatus'])) ?>">

                                            <?= escape($item['previousStatus']) ?>

                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <span class="badge status-<?= escape(cssName($item['newStatus'])) ?>">

                                        <?= escape($item['newStatus']) ?>

                                    </span>

                                </td>

                                <td class="date-cell">

                                    <?= escape($item['changedAt']) ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

            <div class="page-actions">

                <a href="index.php"
                   class="btn btn-secondary">
                    Return to Dashboard
                </a>

                <a href="editTask.php?id=<?= escape($idTask) ?>"
                   class="btn">
                    Edit Task
                </a>

            </div>

        </section>

    </div>

</main>

<footer>

    <p>Task Manager &copy; 2026 | PHP &amp; MySQL</p>

</footer>

</body>

</html>