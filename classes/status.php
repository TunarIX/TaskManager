<?php

require_once __DIR__ . '/taskStatusHistory.php';

class Status {

    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // Retrieve all statuses
    public function getAll() {

        $sql = "SELECT idStatus, status
                FROM Statuses
                ORDER BY idStatus";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    // Update task status directly
    public function updateTaskStatus($idTask, $newStatus) {

        $this->pdo->beginTransaction();

        try {

            // Retrieve current status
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

            // Skip update if status has not changed
            if ((int) $oldStatus === (int) $newStatus) {

                $this->pdo->commit();

                return false;
            }

            // Update task status
            $sql = "UPDATE Tasks
                    SET idStatus = :idStatus,
                        updatedAt = CURRENT_TIMESTAMP
                    WHERE idTask = :idTask";

            $stmt = $this->pdo->prepare($sql);

            $stmt->execute([
                ':idStatus' => $newStatus,
                ':idTask' => $idTask
            ]);

            // Record status change
            $history = new TaskStatusHistory($this->pdo);

            $history->add(
                $idTask,
                $oldStatus,
                $newStatus
            );

            $this->pdo->commit();

            return true;

        } catch (Throwable $e) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }
}