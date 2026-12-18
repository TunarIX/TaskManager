-- =============================================
-- Back-End Task Manager Project
-- SQL Queries
-- =============================================


-- Query 1: Display all tasks with full information

SELECT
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
        r.requirement ORDER BY r.requirement SEPARATOR ', '
    ) AS requirements
FROM Tasks t
JOIN Categories c ON t.idCategory = c.idCategory
JOIN Priorities p ON t.idPriority = p.idPriority
JOIN Statuses s ON t.idStatus = s.idStatus
LEFT JOIN toRequire tr ON t.idTask = tr.idTask
LEFT JOIN Requirements r ON tr.idRequirement = r.idRequirement
GROUP BY
    t.idTask,
    t.title,
    t.description,
    t.createdAt,
    t.updatedAt,
    t.deadline,
    c.category,
    p.priority,
    s.status
ORDER BY t.idTask;


-- Query 2: Number of tasks by status

SELECT
    s.status,
    COUNT(t.idTask) AS task_count
FROM Statuses s
LEFT JOIN Tasks t ON s.idStatus = t.idStatus
GROUP BY s.idStatus, s.status
ORDER BY s.idStatus;


-- Query 3: Number of tasks by priority

SELECT
    p.priority,
    COUNT(t.idTask) AS task_count
FROM Priorities p
LEFT JOIN Tasks t ON p.idPriority = t.idPriority
GROUP BY p.idPriority, p.priority
ORDER BY p.idPriority;


-- Query 4: Number of tasks by category

SELECT
    c.category,
    COUNT(t.idTask) AS task_count
FROM Categories c
LEFT JOIN Tasks t ON c.idCategory = t.idCategory
GROUP BY c.idCategory, c.category
ORDER BY task_count DESC;


-- Query 5: Display overdue tasks

SELECT
    t.idTask,
    t.title,
    t.deadline,
    p.priority,
    s.status,
    DATEDIFF(CURDATE(), t.deadline) AS days_overdue
FROM Tasks t
JOIN Priorities p ON t.idPriority = p.idPriority
JOIN Statuses s ON t.idStatus = s.idStatus
WHERE t.deadline < CURDATE()
AND s.status IN ('Pending', 'In Progress')
ORDER BY t.deadline;


-- Query 6: Display upcoming tasks (next 7 days)

SELECT
    t.idTask,
    t.title,
    t.deadline,
    p.priority,
    s.status
FROM Tasks t
JOIN Priorities p ON t.idPriority = p.idPriority
JOIN Statuses s ON t.idStatus = s.idStatus
WHERE t.deadline BETWEEN CURDATE()
AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
AND s.status IN ('Pending', 'In Progress')
ORDER BY t.deadline;


-- Query 7: Task completion rate

SELECT
    COUNT(*) AS total_tasks,
    COUNT(CASE WHEN s.status = 'Completed' THEN 1 END)
        AS completed_tasks,
    COALESCE(
        ROUND(
            100.0 *
            COUNT(CASE WHEN s.status = 'Completed' THEN 1 END)
            / NULLIF(COUNT(*), 0),
            2
        ),
        0
    ) AS completion_rate
FROM Tasks t
JOIN Statuses s ON t.idStatus = s.idStatus;


-- Query 8: Most required resources

SELECT
    r.requirement,
    COUNT(tr.idTask) AS task_count
FROM Requirements r
LEFT JOIN toRequire tr
    ON r.idRequirement = tr.idRequirement
GROUP BY r.idRequirement, r.requirement
ORDER BY task_count DESC;


-- Query 9: Display task status history

SELECT
    h.idHistory,
    h.idTask,
    t.title,
    os.status AS previousStatus,
    ns.status AS newStatus,
    h.changedAt
FROM TaskStatusHistory h
JOIN Tasks t ON h.idTask = t.idTask
LEFT JOIN Statuses os ON h.oldStatus = os.idStatus
JOIN Statuses ns ON h.newStatus = ns.idStatus
ORDER BY h.idTask, h.changedAt, h.idHistory;


-- Query 10: Number of currently completed tasks by month
-- Based on their latest completion date

SELECT
    DATE_FORMAT(h.completedAt, '%Y-%m') AS month,
    COUNT(*) AS completed_tasks
FROM Tasks t
JOIN Statuses s ON t.idStatus = s.idStatus
JOIN (
    SELECT
        h.idTask,
        MAX(h.changedAt) AS completedAt
    FROM TaskStatusHistory h
    JOIN Statuses ns ON h.newStatus = ns.idStatus
    WHERE ns.status = 'Completed'
    GROUP BY h.idTask
) h ON t.idTask = h.idTask
WHERE s.status = 'Completed'
GROUP BY DATE_FORMAT(h.completedAt, '%Y-%m')
ORDER BY month;