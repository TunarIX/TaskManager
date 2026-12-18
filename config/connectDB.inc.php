<?php

class Database {

    private $pdo = null;

    public function connect() {

        if ($this->pdo === null) {

            $configFile = dirname(__DIR__, 2) .
                          '/taskmanager-local-private/db.php';

            if (!is_readable($configFile)) {
                throw new PDOException("Database configuration unavailable.");
            }

            $config = require $configFile;

            $dsn = "mysql:host=" . $config['host'] .
                   ";dbname=" . $config['dbname'] .
                   ";charset=utf8mb4";

            $this->pdo = new PDO(
                $dsn,
                $config['username'],
                $config['password']
            );

            $this->pdo->setAttribute(
                PDO::ATTR_ERRMODE,
                PDO::ERRMODE_EXCEPTION
            );

            $this->pdo->setAttribute(
                PDO::ATTR_DEFAULT_FETCH_MODE,
                PDO::FETCH_ASSOC
            );

            $this->pdo->setAttribute(
                PDO::ATTR_EMULATE_PREPARES,
                false
            );
        }

        return $this->pdo;
    }
}
