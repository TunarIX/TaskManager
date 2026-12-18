<?php

class Category {

    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // Retrieve all categories
    public function getAll() {

        $sql = "SELECT idCategory, category
                FROM Categories
                ORDER BY category";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}