<?php

require_once __DIR__ . '/config/connectDB.inc.php';
require_once __DIR__ . '/classes/report.php';

try {

    $database = new Database();
    $pdo = $database->connect();

    $report = new Report($pdo);

    // Retrieve statistics from MySQL
    $statusData = $report->getTasksByStatus();
    $priorityData = $report->getTasksByPriority();
    $categoryData = $report->getTasksByCategory();
    $requirementData = $report->getRequirementStatistics();
    $monthlyData = $report->getMonthlyCompletedTasks();

} catch (PDOException $e) {

    error_log($e->getMessage());

    http_response_code(500);
    exit("Database error.");
}

// Escape HTML output
function escape($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Prepare chart datasets
function prepareChartData($data) {

    return [
        'labels' => array_column($data, 'label'),

        'values' => array_map(
            'intval',
            array_column($data, 'total')
        )
    ];
}

// Calculate overall statistics
$totalTasks = 0;
$completedTasks = 0;

foreach ($statusData as $item) {

    $totalTasks += (int) $item['total'];

    if ($item['label'] === 'Completed') {

        $completedTasks = (int) $item['total'];
    }
}

$completionRate = $totalTasks > 0
    ? round(($completedTasks / $totalTasks) * 100, 2)
    : 0;

// Prepare chart datasets
$chartData = [

    'status' => prepareChartData($statusData),

    'priority' => prepareChartData($priorityData),

    'category' => prepareChartData($categoryData),

    'requirements' => prepareChartData($requirementData),

    'monthly' => prepareChartData($monthlyData)
];

// Chart configurations
$chartSections = [

    [
        'id' => 'statusChart',
        'title' => 'Tasks by Status',
        'description' => 'Distribution of tasks across all statuses.',
        'data' => $statusData
    ],

    [
        'id' => 'priorityChart',
        'title' => 'Tasks by Priority',
        'description' => 'Distribution of tasks by importance.',
        'data' => $priorityData
    ],

    [
        'id' => 'categoryChart',
        'title' => 'Tasks by Category',
        'description' => 'Number of tasks in each category.',
        'data' => $categoryData
    ],

    [
        'id' => 'requirementChart',
        'title' => 'Most Required Resources',
        'description' => 'Resources associated with the most tasks.',
        'data' => $requirementData
    ],

    [
        'id' => 'monthlyChart',
        'title' => 'Monthly Completed Tasks',
        'description' =>
            'Currently completed tasks grouped by their latest completion month.',
        'data' => $monthlyData
    ]
];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Statistics - Task Manager</title>

    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/pages.css">

</head>

<body>

<header>

    <h1>Task Manager</h1>

    <nav>
        <a href="index.php">Dashboard</a>
        <a href="createTask.php">Create Task</a>
        <a href="statistics.php" class="active">Statistics</a>
    </nav>

</header>

<main>

    <div class="page-title">

        <h2>Statistics &amp; Analytics</h2>

        <p>
            Analyze task distribution, resource usage
            and completion performance.
        </p>

    </div>

    <!-- Summary cards -->

    <section class="stats-grid" aria-label="Statistics summary">

        <div class="stat-card">

            <h3>Total Tasks</h3>

            <div class="number">
                <?= $totalTasks ?>
            </div>

        </div>

        <div class="stat-card completed">

            <h3>Completed Tasks</h3>

            <div class="number text-success">
                <?= $completedTasks ?>
            </div>

        </div>

        <div class="stat-card">

            <h3>Remaining Tasks (Not Completed)</h3>

            <div class="number">
                <?= $totalTasks - $completedTasks ?>
            </div>

        </div>

        <div class="stat-card completed">

            <h3>Completion Rate</h3>

            <div class="number text-success">
                <?= $completionRate ?>%
            </div>

        </div>

    </section>

    <!-- Completion progress -->

    <section class="panel">

        <div class="completion-header">

            <h2>Overall Completion Progress</h2>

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

    <p id="chartError" class="alert alert-error"
       role="alert" hidden>

        Charts could not be loaded.
        Numerical data is still available below each chart.

    </p>

    <!-- Charts -->

    <div class="charts-grid">

        <?php foreach ($chartSections as $section): ?>

            <section class="panel chart-container
                <?= $section['id'] === 'monthlyChart'
                    ? 'chart-wide' : '' ?>">

                <h3><?= escape($section['title']) ?></h3>

                <p class="muted">
                    <?= escape($section['description']) ?>
                </p>

                <div class="chart-wrapper">

                    <canvas id="<?= escape($section['id']) ?>"
                            role="img"
                            aria-label="<?= escape($section['title']) ?>">

                    </canvas>

                </div>

                <details>

                    <summary>View numerical data</summary>

                    <?php if (empty($section['data'])): ?>

                        <p class="empty-state">
                            No data available.
                        </p>

                    <?php else: ?>

                        <div class="table-wrapper">

                            <table>

                                <thead>

                                    <tr>
                                        <th>Label</th>
                                        <th>Number of Tasks</th>
                                    </tr>

                                </thead>

                                <tbody>

                                <?php foreach ($section['data'] as $row): ?>

                                    <tr>

                                        <td>
                                            <?= escape($row['label']) ?>
                                        </td>

                                        <td>
                                            <?= (int) $row['total'] ?>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                    <?php endif; ?>

                </details>

            </section>

        <?php endforeach; ?>

    </div>

    <div class="page-actions">

        <a href="index.php"
           class="btn btn-secondary">
            Return to Dashboard
        </a>

        <a href="export.php"
           class="btn btn-success">
            Export CSV
        </a>

    </div>

</main>

<footer>

    <p>Task Manager &copy; 2026 | PHP &amp; MySQL</p>

</footer>

<!-- PHP-generated chart datasets -->

<script type="application/json" id="chartData">
<?= json_encode(
    $chartData,
    JSON_HEX_TAG |
    JSON_HEX_AMP |
    JSON_HEX_APOS |
    JSON_HEX_QUOT |
    JSON_INVALID_UTF8_SUBSTITUTE
) ?>
</script>

<!-- Chart.js library -->

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.8/dist/chart.umd.min.js"></script>

<script src="js/charts.js"></script>

</body>

</html>