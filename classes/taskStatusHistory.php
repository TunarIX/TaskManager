<?php

class TaskStatusHistory {

    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // Retrieve status history for a specific task
    public function getByTaskId($idTask) {

        $sql = "SELECT
                    h.idHistory,
                    h.idTask,
                    t.title,
                    os.status AS previousStatus,
                    ns.status AS newStatus,
                    h.changedAt
                FROM TaskStatusHistory h
                JOIN Tasks t ON h.idTask = t.idTask
                LEFT JOIN Statuses os
                    ON h.oldStatus = os.idStatus
                JOIN Statuses ns
                    ON h.newStatus = ns.idStatus
                WHERE h.idTask = :idTask
                ORDER BY h.changedAt DESC,
                         h.idHistory DESC";

        $stmt = $this->pdo->prepare($sql);

        $stmt->bindValue(
            ':idTask',
            $idTask,
            PDO::PARAM_INT
        );

        $stmt->execute();

        return $stmt->fetchAll();
    }

    // Insert a new status history record
    public function add($idTask, $oldStatus, $newStatus) {

        $sql = "INSERT INTO TaskStatusHistory
                    (idTask, oldStatus, newStatus)
                VALUES
                    (:idTask, :oldStatus, :newStatus)";

        $stmt = $this->pdo->prepare($sql);

        $stmt->bindValue(
            ':idTask',
            $idTask,
            PDO::PARAM_INT
        );

        $stmt->bindValue(
            ':oldStatus',
            $oldStatus,
            $oldStatus === null ? PDO::PARAM_NULL : PDO::PARAM_INT
        );

        $stmt->bindValue(
            ':newStatus',
            $newStatus,
            PDO::PARAM_INT
        );

        return $stmt->execute();
    }
}