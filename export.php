<?php

require_once __DIR__ . '/config/connectDB.inc.php';
require_once __DIR__ . '/classes/task.php';

try {

    $database = new Database();
    $pdo = $database->connect();

    $task = new Task($pdo);

    // Retrieve all tasks
    $tasks = $task->getAll();

} catch (PDOException $e) {

    error_log($e->getMessage());

    http_response_code(500);
    exit("Unable to export tasks.");
}

// Protect spreadsheet applications from CSV formula injection
function safeCSV($value) {

    $value = (string) $value;

    if (preg_match('/^[\s\p{C}]*[=+\-@]/u', $value) ||
        preg_match('/^[\t\r\n]/', $value)) {
        return "'" . $value;
    }

    return $value;
}

// Generate filename
$filename = "tasks_" . date("Y-m-d") . ".csv";

// Set download headers
header("Content-Type: text/csv; charset=UTF-8");

header(
    'Content-Disposition: attachment; filename="' .
    $filename . '"'
);

header("Cache-Control: no-store");

// Open output stream
$output = fopen("php://output", "w");

// UTF-8 BOM for Excel compatibility
fwrite($output, "\xEF\xBB\xBF");

// CSV column headers
fputcsv($output, [
    "Task ID",
    "Title",
    "Description",
    "Category",
    "Priority",
    "Status",
    "Due Date",
    "Requirements",
    "Created At",
    "Updated At"
], ",", '"', '');

// Write task information
foreach ($tasks as $item) {

    fputcsv($output, [

        $item['idTask'],

        safeCSV($item['title']),

        safeCSV($item['description'] ?? ''),

        safeCSV($item['category']),

        safeCSV($item['priority']),

        safeCSV($item['status']),

        $item['deadline'] ?? '',

        safeCSV($item['requirements'] ?? ''),

        $item['createdAt'],

        $item['updatedAt']

    ], ",", '"', '');
}

// Close output stream
fclose($output);

exit;