<?php

// Prevent direct access to this file
if (!isset($mode) || !in_array($mode, ['create', 'edit'], true)) {
    http_response_code(403);
    exit("Access denied.");
}

session_start();

require_once __DIR__ . '/../config/connectDB.inc.php';
require_once __DIR__ . '/../classes/task.php';
require_once __DIR__ . '/../classes/category.php';
require_once __DIR__ . '/../classes/priority.php';
require_once __DIR__ . '/../classes/status.php';
require_once __DIR__ . '/../classes/requirement.php';

// Escape HTML output
function escape($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Retrieve POST values safely
function postValue($name, $default = '') {
    $value = $_POST[$name] ?? $default;

    return is_string($value) ? trim($value) : $default;
}

// Determine form mode
$isEdit = $mode === 'edit';

$idTask = null;

if ($isEdit) {

    $idTask = filter_input(
        INPUT_GET,
        'id',
        FILTER_VALIDATE_INT
    );

    if (!$idTask || $idTask < 1) {
        http_response_code(400);
        exit("Invalid task ID.");
    }
}

try {

    $database = new Database();
    $pdo = $database->connect();

    $task = new Task($pdo);
    $category = new Category($pdo);
    $priority = new Priority($pdo);
    $status = new Status($pdo);
    $requirement = new Requirement($pdo);

    $categories = $category->getAll();
    $priorities = $priority->getAll();
    $statuses = $status->getAll();
    $requirements = $requirement->getAll();

    if ($isEdit) {

        $currentTask = $task->getById($idTask);

        if (!$currentTask) {
            http_response_code(404);
            exit("Task not found.");
        }
    }

} catch (PDOException $e) {

    error_log($e->getMessage());
    http_response_code(500);
    exit("Database error.");
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Page settings
$pageTitle = $isEdit ? 'Edit Task' : 'Create Task';

$buttonText = $isEdit ? 'Save Changes' : 'Create Task';

$formAction = $isEdit
    ? 'editTask.php?id=' . $idTask
    : 'createTask.php';

$flashKey = $isEdit
    ? 'edit_success_' . $idTask
    : 'success';

$error = '';
$success = $_SESSION[$flashKey] ?? '';

unset($_SESSION[$flashKey]);

// Initial form values
$title = '';
$description = '';
$deadline = '';
$idCategory = '';
$idPriority = '';
$idStatus = '1';
$requirementIds = [];

// Populate existing values in edit mode
if ($isEdit) {

    $title = $currentTask['title'];
    $description = $currentTask['description'] ?? '';
    $deadline = $currentTask['deadline'] ?? '';

    $idCategory = (string) $currentTask['idCategory'];
    $idPriority = (string) $currentTask['idPriority'];
    $idStatus = (string) $currentTask['idStatus'];

    $requirementIds = array_map(
        'strval',
        $currentTask['requirementIds']
    );
}

// Process submitted form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = postValue('title');
    $description = postValue('description');
    $deadline = postValue('deadline');

    $idCategory = postValue('idCategory');
    $idPriority = postValue('idPriority');
    $idStatus = postValue('idStatus');

    $requirementIds = $_POST['requirements'] ?? [];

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

    $validRequirements = array_map(
        'strval',
        array_column($requirements, 'idRequirement')
    );

    // Validate deadline
    $validDate = true;

    if ($deadline !== '') {

        $validDate = false;

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $deadline)) {

            [$year, $month, $day] = array_map(
                'intval',
                explode('-', $deadline)
            );

            $validDate = $year >= 1000 &&
                         checkdate($month, $day, $year);
        }
    }

    // Server-side validation
    if (!hash_equals(
        $_SESSION['csrf_token'],
        postValue('csrf_token')
    )) {

        $error = "Invalid security token.";

    } elseif ($title === '' || mb_strlen($title) > 100) {

        $error = "Task title must contain 1 to 100 characters.";

    } elseif (!in_array($idCategory, $validCategories, true)) {

        $error = "Please select a valid category.";

    } elseif (!in_array($idPriority, $validPriorities, true)) {

        $error = "Please select a valid priority.";

    } elseif (!in_array($idStatus, $validStatuses, true)) {

        $error = "Please select a valid status.";

    } elseif (!$validDate) {

        $error = "Please enter a valid deadline.";

    } elseif (!is_array($requirementIds)) {

        $error = "Invalid requirements.";
        $requirementIds = [];

    } else {

        foreach ($requirementIds as $idRequirement) {

            if (!in_array(
                $idRequirement,
                $validRequirements,
                true
            )) {

                $error = "Invalid requirement selected.";
                break;
            }
        }
    }

    // Create or update task
    if ($error === '') {

        try {

            if ($isEdit) {

                $task->update(
                    $idTask,
                    $title,
                    $description,
                    $deadline,
                    (int) $idCategory,
                    (int) $idPriority,
                    (int) $idStatus,
                    $requirementIds
                );

                $_SESSION[$flashKey] =
                    "Task updated successfully!";

            } else {

                $newId = $task->create(
                    $title,
                    $description,
                    $deadline,
                    (int) $idCategory,
                    (int) $idPriority,
                    (int) $idStatus,
                    $requirementIds
                );

                $_SESSION[$flashKey] =
                    "Task created successfully! Task ID: " .
                    $newId;
            }

            header("Location: " . $formAction, true, 303);
            exit;

        } catch (InvalidArgumentException $e) {

            $error = $e->getMessage();

        } catch (PDOException $e) {

            error_log($e->getMessage());
            $error = "Unable to save task.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title><?= escape($pageTitle) ?> - Task Manager</title>

    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/forms.css">

</head>

<body>

<header>

    <h1>Task Manager</h1>

    <nav>

        <a href="index.php"
           class="<?= $isEdit ? 'active' : '' ?>">
            Dashboard
        </a>

        <a href="createTask.php"
           class="<?= !$isEdit ? 'active' : '' ?>">
            Create Task
        </a>

        <a href="statistics.php">
            Statistics
        </a>

    </nav>

</header>

<main>

    <div class="form-container">

        <div class="page-title">

            <h2>
                <?= escape($pageTitle) ?>

                <?php if ($isEdit): ?>
                    #<?= escape($idTask) ?>
                <?php endif; ?>
            </h2>

            <p>
                <?= $isEdit
                    ? 'Update your task information and requirements.'
                    : 'Organize your work by creating a new task.' ?>
            </p>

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

        <section class="panel">

            <h2>Task Information</h2>

            <form method="POST"
                  action="<?= escape($formAction) ?>"
                  class="task-form">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= escape($_SESSION['csrf_token']) ?>">

                <div class="form-grid">

                    <div class="form-group full-width">

                        <label for="title">
                            Task Title
                            <span class="required">*</span>
                        </label>

                        <input type="text"
                               id="title"
                               name="title"
                               maxlength="100"
                               placeholder="Enter task title..."
                               value="<?= escape($title) ?>"
                               required>

                        <p class="field-hint">
                            Maximum 100 characters.
                        </p>

                    </div>

                    <div class="form-group full-width">

                        <label for="description">
                            Description
                        </label>

                        <textarea id="description"
                                  name="description"
                                  placeholder="Describe your task..."><?= escape($description) ?></textarea>

                    </div>

                    <div class="form-group">

                        <label for="idCategory">
                            Category
                            <span class="required">*</span>
                        </label>

                        <select id="idCategory"
                                name="idCategory"
                                required>

                            <option value="">
                                Select category
                            </option>

                            <?php foreach ($categories as $item): ?>

                                <option value="<?= escape($item['idCategory']) ?>"
                                    <?= $idCategory === (string) $item['idCategory']
                                        ? 'selected' : '' ?>>

                                    <?= escape($item['category']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="form-group">

                        <label for="idPriority">
                            Priority
                            <span class="required">*</span>
                        </label>

                        <select id="idPriority"
                                name="idPriority"
                                required>

                            <option value="">
                                Select priority
                            </option>

                            <?php foreach ($priorities as $item): ?>

                                <option value="<?= escape($item['idPriority']) ?>"
                                    <?= $idPriority === (string) $item['idPriority']
                                        ? 'selected' : '' ?>>

                                    <?= escape($item['priority']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="form-group">

                        <label for="idStatus">
                            Status
                            <span class="required">*</span>
                        </label>

                        <select id="idStatus"
                                name="idStatus"
                                required>

                            <?php foreach ($statuses as $item): ?>

                                <option value="<?= escape($item['idStatus']) ?>"
                                    <?= $idStatus === (string) $item['idStatus']
                                        ? 'selected' : '' ?>>

                                    <?= escape($item['status']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="form-group">

                        <label for="deadline">
                            Due Date
                        </label>

                        <input type="date"
                               id="deadline"
                               name="deadline"
                               value="<?= escape($deadline) ?>">

                    </div>

                </div>

                <fieldset>

                    <legend>Requirements</legend>

                    <p class="muted">
                        Select the resources needed for this task.
                    </p>

                    <div class="requirements-grid">

                        <?php foreach ($requirements as $item): ?>

                            <label class="requirement-option">

                                <input type="checkbox"
                                       name="requirements[]"
                                       value="<?= escape($item['idRequirement']) ?>"
                                    <?= is_array($requirementIds) &&
                                        in_array(
                                            (string) $item['idRequirement'],
                                            $requirementIds,
                                            true
                                        ) ? 'checked' : '' ?>>

                                <?= escape($item['requirement']) ?>

                            </label>

                        <?php endforeach; ?>

                    </div>

                </fieldset>

                <p class="field-hint">
                    Fields marked with * are required.
                </p>

                <div class="form-actions">

                    <a href="index.php"
                       class="btn btn-secondary">
                        Cancel
                    </a>

                    <button type="submit">
                        <?= escape($buttonText) ?>
                    </button>

                </div>

            </form>

        </section>

    </div>

</main>

<footer>

    <p>Task Manager &copy; 2026 | PHP &amp; MySQL</p>

</footer>

</body>

</html>