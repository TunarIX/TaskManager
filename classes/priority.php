<?php

class Priority {

    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // Retrieve all priorities
    public function getAll() {

        $sql = "SELECT idPriority, priority
                FROM Priorities
                ORDER BY idPriority";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}