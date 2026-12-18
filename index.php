<?php

session_start();

require_once __DIR__ . '/config/connectDB.inc.php';
require_once __DIR__ . '/classes/task.php';
require_once __DIR__ . '/classes/category.php';
require_once __DIR__ . '/classes/priority.php';
require_once __DIR__ . '/classes/status.php';
require_once __DIR__ . '/classes/report.php';

// Escape HTML output
function escape($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Retrieve GET parameters
function getValue($name, $default = '') {
    $value = $_GET[$name] ?? $default;

    return is_string($value) ? trim($value) : $default;
}

// Generate CSS class names
function cssName($value) {
    return strtolower(str_replace(' ', '-', $value));
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = $_SESSION['dashboard_error'] ?? '';
$success = $_SESSION['dashboard_success'] ?? '';

unset($_SESSION['dashboard_error']);
unset($_SESSION['dashboard_success']);

try {

    $database = new Database();
    $pdo = $database->connect();

    $task = new Task($pdo);
    $category = new Category($pdo);
    $priority = new Priority($pdo);
    $status = new Status($pdo);
    $report = new Report($pdo);

    $categories = $category->getAll();
    $priorities = $priority->getAll();
    $statuses = $status->getAll();

} catch (PDOException $e) {

    error_log($e->getMessage());
    http_response_code(500);
    exit("Database error.");
}

// Retrieve filters
$filters = [
    'search' => getValue('search'),
    'category' => getValue('category'),
    'priority' => getValue('priority'),
    'status' => getValue('status'),
    'sort' => getValue('sort', 'default')
];

$validCategories = array_map(
    'strval',
    array_column($categories, 'idCategory')
);

$validPriorities = array_map(
    'strval',
    array_column($priorities, 'idPriority')
);

$validStatuses = array_map(
    'strval',
    array_column($statuses, 'idStatus')
);

$sortOptions = [
    'default' => 'Default',
    'newest' => 'Newest First',
    'oldest' => 'Oldest First',
    'deadline' => 'Nearest Deadline',
    'priority' => 'Highest Priority',
    'title' => 'Title (A-Z)'
];

// Validate filters
if (!in_array($filters['category'], $validCategories, true)) {
    $filters['category'] = '';
}

if (!in_array($filters['priority'], $validPriorities, true)) {
    $filters['priority'] = '';
}

if (!in_array($filters['status'], $validStatuses, true)) {
    $filters['status'] = '';
}

if (!array_key_exists($filters['sort'], $sortOptions)) {
    $filters['sort'] = 'default';
}

// Preserve filters
$dashboardURL = 'index.php?' . http_build_query($filters);

// Process direct status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    $idTask = filter_input(
        INPUT_POST,
        'idTask',
        FILTER_VALIDATE_INT
    );

    $idStatus = filter_input(
        INPUT_POST,
        'idStatus',
        FILTER_VALIDATE_INT
    );

    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {

        $_SESSION['dashboard_error'] =
            "Invalid security token.";

    } elseif (!$idTask || $idTask < 1) {

        $_SESSION['dashboard_error'] =
            "Invalid task ID.";

    } elseif (!in_array(
        (string) $idStatus,
        $validStatuses,
        true
    )) {

        $_SESSION['dashboard_error'] =
            "Invalid status.";

    } else {

        try {

            $updated = $status->updateTaskStatus(
                $idTask,
                $idStatus
            );

            $_SESSION['dashboard_success'] = $updated
                ? "Task status updated successfully!"
                : "Task status is already up to date.";

        } catch (InvalidArgumentException $e) {

            $_SESSION['dashboard_error'] = $e->getMessage();

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $_SESSION['dashboard_error'] =
                "Unable to update task status.";
        }
    }

    header("Location: " . $dashboardURL, true, 303);
    exit;
}

// Retrieve dashboard data
try {

    $tasks = $task->getAll($filters);
    $statistics = $task->getStatusCounts();

    $overdueTasks = $report->getOverdueTasks();
    $upcomingTasks = $report->getUpcomingTasks();

} catch (PDOException $e) {

    error_log($e->getMessage());
    http_response_code(500);
    exit("Database error.");
}

// Calculate overall statistics
$totalTasks = 0;
$statusCounts = [];

foreach ($statistics as $item) {

    $statusCounts[$item['status']] =
        (int) $item['task_count'];

    $totalTasks += (int) $item['task_count'];
}

$completedTasks = $statusCounts['Completed'] ?? 0;

$completionRate = $totalTasks > 0
    ? round(($completedTasks / $totalTasks) * 100, 2)
    : 0;

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Dashboard - Task Manager</title>

    <link rel="stylesheet" href="css/style.css">

</head>

<body>

<header>

    <h1>Task Manager</h1>

    <nav>

        <a href="index.php" class="active">
            Dashboard
        </a>

        <a href="createTask.php">
            Create Task
        </a>

        <a href="statistics.php">
            Statistics
        </a>

    </nav>

</header>

<main>

    <div class="page-title">

        <h2>Overview</h2>

        <p>Manage your tasks, deadlines and productivity.</p>

    </div>

    <?php if ($error !== ''): ?>

        <div class="alert alert-error" role="alert">
            <?= escape($error) ?>
        </div>

    <?php endif; ?>

    <?php if ($success !== ''): ?>

        <div class="alert alert-success" role="status">
            <?= escape($success) ?>
        </div>

    <?php endif; ?>


    <!-- Statistics cards -->

    <section class="stats-grid" aria-label="Task summary">

        <div class="stat-card">

            <h3>Total Tasks</h3>

            <div class="number">
                <?= $totalTasks ?>
            </div>

        </div>

        <?php foreach ($statusCounts as $name => $count): ?>

            <div class="stat-card <?= escape(cssName($name)) ?>">

                <h3><?= escape($name) ?></h3>

                <div class="number">
                    <?= $count ?>
                </div>

            </div>

        <?php endforeach; ?>

        <div class="stat-card overdue">

            <h3>Overdue</h3>

            <div class="number text-danger">
                <?= count($overdueTasks) ?>
            </div>

        </div>

        <div class="stat-card upcoming">

            <h3>Upcoming</h3>

            <div class="number">
                <?= count($upcomingTasks) ?>
            </div>

        </div>

    </section>


    <!-- Completion rate -->

    <section class="panel">

        <div class="completion-header">

            <h2>Task Completion Rate</h2>

            <span class="completion-value">
                <?= $completionRate ?>%
            </span>

        </div>

        <progress value="<?= $completionRate ?>"
                  max="100"
                  aria-label="Task completion rate">
        </progress>

        <p class="muted">
            <?= $completedTasks ?> of <?= $totalTasks ?>
            tasks completed.
        </p>

    </section>


    <!-- Deadline reports -->

    <div class="deadline-reports">

        <section class="panel">

            <h2 class="text-danger">
                Overdue Tasks (<?= count($overdueTasks) ?>)
            </h2>

            <p class="muted">
                Active tasks with expired deadlines.
            </p>

            <?php if (empty($overdueTasks)): ?>

                <p class="empty-state">No overdue tasks.</p>

            <?php else: ?>

                <div class="table-wrapper">

                    <table>

                        <thead>
                            <tr>
                                <th>Task</th>
                                <th>Deadline</th>
                                <th>Priority</th>
                                <th>Overdue</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php foreach ($overdueTasks as $item): ?>

                            <tr>

                                <td><?= escape($item['title']) ?></td>

                                <td class="date-cell">
                                    <?= escape($item['deadline']) ?>
                                </td>

                                <td>

                                    <span class="badge priority-<?= escape(cssName($item['priority'])) ?>">

                                        <?= escape($item['priority']) ?>

                                    </span>

                                </td>

                                <td class="text-danger">

                                    <?= escape($item['daysOverdue']) ?> d

                                </td>

                                <td>

                                    <a href="editTask.php?id=<?= escape($item['idTask']) ?>">
                                        Edit
                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </section>


        <!-- Upcoming tasks -->

        <section class="panel">

            <h2 class="text-success">
                Upcoming Tasks (<?= count($upcomingTasks) ?>)
            </h2>

            <p class="muted">
                Due today or within the next 7 days.
            </p>

            <?php if (empty($upcomingTasks)): ?>

                <p class="empty-state">No upcoming tasks.</p>

            <?php else: ?>

                <div class="table-wrapper">

                    <table>

                        <thead>
                            <tr>
                                <th>Task</th>
                                <th>Deadline</th>
                                <th>Priority</th>
                                <th>Remaining</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php foreach ($upcomingTasks as $item): ?>

                            <tr>

                                <td><?= escape($item['title']) ?></td>

                                <td class="date-cell">
                                    <?= escape($item['deadline']) ?>
                                </td>

                                <td>

                                    <span class="badge priority-<?= escape(cssName($item['priority'])) ?>">

                                        <?= escape($item['priority']) ?>

                                    </span>

                                </td>

                                <td class="text-success">

                                    <?= (int) $item['daysRemaining'] === 0
                                        ? 'Today'
                                        : escape($item['daysRemaining']) . ' d' ?>

                                </td>

                                <td>

                                    <a href="editTask.php?id=<?= escape($item['idTask']) ?>">
                                        Edit
                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </section>

    </div>


    <!-- Search and filters -->

    <section class="panel">

        <h2>Search and Filters</h2>

        <form method="GET"
              action="index.php"
              class="filters">

            <div>

                <label for="search">Search</label>

                <input type="search"
                       id="search"
                       name="search"
                       placeholder="Search tasks..."
                       value="<?= escape($filters['search']) ?>">

            </div>

            <div>

                <label for="category">Category</label>

                <select id="category" name="category">

                    <option value="">All Categories</option>

                    <?php foreach ($categories as $item): ?>

                        <option value="<?= escape($item['idCategory']) ?>"
                            <?= $filters['category'] ===
                                (string) $item['idCategory']
                                ? 'selected' : '' ?>>

                            <?= escape($item['category']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div>

                <label for="priority">Priority</label>

                <select id="priority" name="priority">

                    <option value="">All Priorities</option>

                    <?php foreach ($priorities as $item): ?>

                        <option value="<?= escape($item['idPriority']) ?>"
                            <?= $filters['priority'] ===
                                (string) $item['idPriority']
                                ? 'selected' : '' ?>>

                            <?= escape($item['priority']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div>

                <label for="status">Status</label>

                <select id="status" name="status">

                    <option value="">All Statuses</option>

                    <?php foreach ($statuses as $item): ?>

                        <option value="<?= escape($item['idStatus']) ?>"
                            <?= $filters['status'] ===
                                (string) $item['idStatus']
                                ? 'selected' : '' ?>>

                            <?= escape($item['status']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div>

                <label for="sort">Sort By</label>

                <select id="sort" name="sort">

                    <?php foreach ($sortOptions as $value => $label): ?>

                        <option value="<?= escape($value) ?>"
                            <?= $filters['sort'] === $value
                                ? 'selected' : '' ?>>

                            <?= escape($label) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="button-group">

                <button type="submit">Apply</button>

                <a href="index.php"
                   class="btn btn-secondary">
                    Reset
                </a>

            </div>

        </form>

    </section>


    <!-- All tasks -->

    <section class="panel">

        <div class="panel-header">

            <h2>All Tasks</h2>

            <div class="button-group">

                <a href="export.php"
                   class="btn btn-success">
                    Export CSV
                </a>

                <a href="createTask.php"
                   class="btn">
                    + New Task
                </a>

            </div>

        </div>

        <p class="muted">

            Showing <?= count($tasks) ?>
            of <?= $totalTasks ?> tasks.

        </p>

        <?php if (empty($tasks)): ?>

            <p class="empty-state">
                No tasks match your search or filters.
            </p>

        <?php else: ?>

            <div class="table-wrapper">

                <table class="task-table">

                    <thead>

                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Description</th>
                            <th>Category</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Due Date</th>
                            <th>Requirements</th>
                            <th>Created At</th>
                            <th>Updated At</th>
                            <th>Actions</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach ($tasks as $item): ?>

                        <tr>

                            <td>
                                <?= escape($item['idTask']) ?>
                            </td>

                            <td class="task-title">
                                <?= escape($item['title']) ?>
                            </td>

                            <td class="description">
                                <?= escape($item['description'] ?? '') ?>
                            </td>

                            <td>
                                <?= escape($item['category']) ?>
                            </td>

                            <td>

                                <span class="badge priority-<?= escape(cssName($item['priority'])) ?>">

                                    <?= escape($item['priority']) ?>

                                </span>

                            </td>

                            <td>

                                <form method="POST"
                                      action="<?= escape($dashboardURL) ?>"
                                      class="status-form">

                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?= escape($_SESSION['csrf_token']) ?>">

                                    <input type="hidden"
                                           name="idTask"
                                           value="<?= escape($item['idTask']) ?>">

                                    <select name="idStatus"
                                            class="status-<?= escape(cssName($item['status'])) ?>"
                                            aria-label="Status of task <?= escape($item['idTask']) ?>"
                                            required>

                                        <?php foreach ($statuses as $s): ?>

                                            <option value="<?= escape($s['idStatus']) ?>"
                                                <?= $item['status'] === $s['status']
                                                    ? 'selected' : '' ?>>

                                                <?= escape($s['status']) ?>

                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                    <button type="submit"
                                            class="btn-small">

                                        Update

                                    </button>

                                </form>

                            </td>

                            <td class="date-cell">
                                <?= escape($item['deadline'] ?? '—') ?>
                            </td>

                            <td class="requirements-cell">
                                <?= escape($item['requirements'] ?? '—') ?>
                            </td>

                            <td>
                                <?= escape($item['createdAt']) ?>
                            </td>

                            <td>
                                <?= escape($item['updatedAt']) ?>
                            </td>

                            <td>

                                <div class="actions">

                                    <a href="editTask.php?id=<?= escape($item['idTask']) ?>">
                                        Edit
                                    </a>

                                    <a href="viewHistory.php?id=<?= escape($item['idTask']) ?>">
                                        History
                                    </a>

                                    <a href="deleteTask.php?id=<?= escape($item['idTask']) ?>"
                                       class="delete-link">
                                        Delete
                                    </a>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </section>

</main>

<footer>

    <p>Task Manager &copy; 2026 | PHP &amp; MySQL</p>

</footer>

</body>

</html>