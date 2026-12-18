<?php

class Report {

    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // Retrieve overdue tasks
    public function getOverdueTasks() {

        $sql = "SELECT
                    t.idTask,
                    t.title,
                    t.deadline,
                    p.priority,
                    s.status,
                    DATEDIFF(CURDATE(), t.deadline) AS daysOverdue
                FROM Tasks t
                JOIN Priorities p
                    ON t.idPriority = p.idPriority
                JOIN Statuses s
                    ON t.idStatus = s.idStatus
                WHERE t.deadline < CURDATE()
                AND s.status IN ('Pending', 'In Progress')
                ORDER BY t.deadline ASC";

        return $this->executeQuery($sql);
    }

    // Retrieve upcoming tasks
    public function getUpcomingTasks() {

        $sql = "SELECT
                    t.idTask,
                    t.title,
                    t.deadline,
                    p.priority,
                    s.status,
                    DATEDIFF(t.deadline, CURDATE()) AS daysRemaining
                FROM Tasks t
                JOIN Priorities p
                    ON t.idPriority = p.idPriority
                JOIN Statuses s
                    ON t.idStatus = s.idStatus
                WHERE t.deadline BETWEEN CURDATE()
                AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                AND s.status IN ('Pending', 'In Progress')
                ORDER BY t.deadline ASC";

        return $this->executeQuery($sql);
    }

    // Number of tasks by status
    public function getTasksByStatus() {

        $sql = "SELECT
                    s.status AS label,
                    COUNT(t.idTask) AS total
                FROM Statuses s
                LEFT JOIN Tasks t
                    ON s.idStatus = t.idStatus
                GROUP BY s.idStatus, s.status
                ORDER BY s.idStatus";

        return $this->executeQuery($sql);
    }

    // Number of tasks by priority
    public function getTasksByPriority() {

        $sql = "SELECT
                    p.priority AS label,
                    COUNT(t.idTask) AS total
                FROM Priorities p
                LEFT JOIN Tasks t
                    ON p.idPriority = t.idPriority
                GROUP BY p.idPriority, p.priority
                ORDER BY p.idPriority";

        return $this->executeQuery($sql);
    }

    // Number of tasks by category
    public function getTasksByCategory() {

        $sql = "SELECT
                    c.category AS label,
                    COUNT(t.idTask) AS total
                FROM Categories c
                LEFT JOIN Tasks t
                    ON c.idCategory = t.idCategory
                GROUP BY c.idCategory, c.category
                ORDER BY total DESC, c.category ASC";

        return $this->executeQuery($sql);
    }

    // Most required resources
    public function getRequirementStatistics() {

        $sql = "SELECT
                    r.requirement AS label,
                    COUNT(tr.idTask) AS total
                FROM Requirements r
                LEFT JOIN toRequire tr
                    ON r.idRequirement = tr.idRequirement
                GROUP BY r.idRequirement, r.requirement
                ORDER BY total DESC, r.requirement ASC";

        return $this->executeQuery($sql);
    }

    // Currently completed tasks by latest completion month
    public function getMonthlyCompletedTasks() {

        $sql = "SELECT
                    DATE_FORMAT(h.completedAt, '%Y-%m') AS label,
                    COUNT(*) AS total
                FROM Tasks t
                JOIN Statuses s
                    ON t.idStatus = s.idStatus
                JOIN (
                    SELECT
                        h.idTask,
                        MAX(h.changedAt) AS completedAt
                    FROM TaskStatusHistory h
                    JOIN Statuses ns
                        ON h.newStatus = ns.idStatus
                    WHERE ns.status = 'Completed'
                    GROUP BY h.idTask
                ) h ON t.idTask = h.idTask
                WHERE s.status = 'Completed'
                GROUP BY DATE_FORMAT(h.completedAt, '%Y-%m')
                ORDER BY label";

        return $this->executeQuery($sql);
    }

    // Execute a database query
    private function executeQuery($sql) {

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}