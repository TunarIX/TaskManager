<?php

require_once __DIR__ . '/taskStatusHistory.php';

class Task {

    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // Retrieve tasks with optional filters and sorting
    public function getAll($filters = []) {

        $sql = "SELECT
                    t.idTask,
                    t.title,
                    t.description,
                    t.createdAt,
                    t.updatedAt,
                    t.deadline,
                    c.category,
                    p.priority,
                    s.status,
                    GROUP_CONCAT(
                        r.requirement
                        ORDER BY r.requirement
                        SEPARATOR ', '
                    ) AS requirements
                FROM Tasks t
                JOIN Categories c ON t.idCategory = c.idCategory
                JOIN Priorities p ON t.idPriority = p.idPriority
                JOIN Statuses s ON t.idStatus = s.idStatus
                LEFT JOIN toRequire tr ON t.idTask = tr.idTask
                LEFT JOIN Requirements r
                    ON tr.idRequirement = r.idRequirement
                WHERE 1 = 1";

        $params = [];

        // Search by title or description
        if (!empty($filters['search'])) {

            $sql .= " AND (
                        t.title LIKE :searchTitle
                        OR t.description LIKE :searchDescription
                      )";

            $params[':searchTitle'] =
                '%' . $filters['search'] . '%';

            $params[':searchDescription'] =
                '%' . $filters['search'] . '%';
        }

        // Filter by category
        if (!empty($filters['category'])) {

            $sql .= " AND t.idCategory = :category";

            $params[':category'] = $filters['category'];
        }

        // Filter by priority
        if (!empty($filters['priority'])) {

            $sql .= " AND t.idPriority = :priority";

            $params[':priority'] = $filters['priority'];
        }

        // Filter by status
        if (!empty($filters['status'])) {

            $sql .= " AND t.idStatus = :status";

            $params[':status'] = $filters['status'];
        }

        $sql .= " GROUP BY
                    t.idTask,
                    t.title,
                    t.description,
                    t.createdAt,
                    t.updatedAt,
                    t.deadline,
                    c.category,
                    p.priority,
                    s.status";

        // Authorized sorting options
        $sortOptions = [
            'default' => 't.idTask ASC',
            'newest' => 't.createdAt DESC, t.idTask DESC',
            'oldest' => 't.createdAt ASC, t.idTask ASC',
            'deadline' => 't.deadline IS NULL, t.deadline ASC, t.idTask ASC',
            'priority' => 't.idPriority DESC, t.idTask ASC',
            'title' => 't.title ASC, t.idTask ASC'
        ];

        $sort = $filters['sort'] ?? 'default';

        $sql .= " ORDER BY " .
            ($sortOptions[$sort] ?? $sortOptions['default']);

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    // Retrieve task counts by status
    public function getStatusCounts() {

        $sql = "SELECT
                    s.status,
                    COUNT(t.idTask) AS task_count
                FROM Statuses s
                LEFT JOIN Tasks t ON s.idStatus = t.idStatus
                GROUP BY s.idStatus, s.status
                ORDER BY s.idStatus";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    // Retrieve a specific task
    public function getById($idTask) {

        $sql = "SELECT * FROM Tasks
                WHERE idTask = :idTask";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':idTask', $idTask, PDO::PARAM_INT);
        $stmt->execute();

        $task = $stmt->fetch();

        if (!$task) {
            return false;
        }

        $sql = "SELECT idRequirement
                FROM toRequire
                WHERE idTask = :idTask";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':idTask', $idTask, PDO::PARAM_INT);
        $stmt->execute();

        $task['requirementIds'] =
            $stmt->fetchAll(PDO::FETCH_COLUMN);

        return $task;
    }

    // Create a new task
    public function create(
        $title,
        $description,
        $deadline,
        $idCategory,
        $idPriority,
        $idStatus = 1,
        $requirementIds = []
    ) {

        $title = trim($title);

        if ($title === '' || mb_strlen($title) > 100) {
            throw new InvalidArgumentException("Invalid task title.");
        }

        $this->pdo->beginTransaction();

        try {

            $sql = "INSERT INTO Tasks
                        (title, description, deadline,
                         idCategory, idPriority, idStatus)
                    VALUES
                        (:title, :description, :deadline,
                         :idCategory, :idPriority, :idStatus)";

            $stmt = $this->pdo->prepare($sql);

            $stmt->execute([
                ':title' => $title,
                ':description' => $description,
                ':deadline' => $deadline ?: null,
                ':idCategory' => $idCategory,
                ':idPriority' => $idPriority,
                ':idStatus' => $idStatus
            ]);

            $idTask = (int) $this->pdo->lastInsertId();

            $this->insertRequirements(
                $idTask,
                $requirementIds
            );

            $history = new TaskStatusHistory($this->pdo);
            $history->add($idTask, null, $idStatus);

            $this->pdo->commit();

            return $idTask;

        } catch (Throwable $e) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }

    // Update an existing task
    public function update(
        $idTask,
        $title,
        $description,
        $deadline,
        $idCategory,
        $idPriority,
        $idStatus,
        $requirementIds = []
    ) {

        $title = trim($title);

        if ($title === '' || mb_strlen($title) > 100) {
            throw new InvalidArgumentException("Invalid task title.");
        }

        $this->pdo->beginTransaction();

        try {

            $sql = "SELECT idStatus
                    FROM Tasks
                    WHERE idTask = :idTask
                    FOR UPDATE";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':idTask' => $idTask]);

            $oldStatus = $stmt->fetchColumn();

            if ($oldStatus === false) {
                throw new InvalidArgumentException("Task not found.");
            }

            $sql = "UPDATE Tasks
                    SET title = :title,
                        description = :description,
                        deadline = :deadline,
                        idCategory = :idCategory,
                        idPriority = :idPriority,
                        idStatus = :idStatus,
                        updatedAt = CURRENT_TIMESTAMP
                    WHERE idTask = :idTask";

            $stmt = $this->pdo->prepare($sql);

            $stmt->execute([
                ':idTask' => $idTask,
                ':title' => $title,
                ':description' => $description,
                ':deadline' => $deadline ?: null,
                ':idCategory' => $idCategory,
                ':idPriority' => $idPriority,
                ':idStatus' => $idStatus
            ]);

            $sql = "DELETE FROM toRequire
                    WHERE idTask = :idTask";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':idTask' => $idTask]);

            $this->insertRequirements(
                $idTask,
                $requirementIds
            );

            // Record history only if status changed
            if ((int) $oldStatus !== (int) $idStatus) {

                $history = new TaskStatusHistory($this->pdo);

                $history->add(
                    $idTask,
                    $oldStatus,
                    $idStatus
                );
            }

            $this->pdo->commit();

            return true;

        } catch (Throwable $e) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }

    // Delete a task
    public function delete($idTask) {

        $sql = "DELETE FROM Tasks
                WHERE idTask = :idTask";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':idTask', $idTask, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    // Insert task-requirement relationships
    private function insertRequirements(
        $idTask,
        $requirementIds
    ) {

        $sql = "INSERT INTO toRequire
                    (idTask, idRequirement)
                VALUES
                    (:idTask, :idRequirement)";

        $stmt = $this->pdo->prepare($sql);

        foreach (array_unique($requirementIds) as $idRequirement) {

            $stmt->execute([
                ':idTask' => $idTask,
                ':idRequirement' => $idRequirement
            ]);
        }
    }
}