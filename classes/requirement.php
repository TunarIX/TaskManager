<?php

class Requirement {

    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // Retrieve all requirements
    public function getAll() {

        $sql = "SELECT idRequirement, requirement
                FROM Requirements
                ORDER BY requirement";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}