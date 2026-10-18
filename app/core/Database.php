<?php
// FILE: /app/core/Database.php

class Database
{
    private static $instance = null;
    private $connection;
    private $transactionDepth = 0;

    private function __construct()
    {
        $config = require BASE_PATH . '/config/database.php';
        $dsn = 'mysql:host=' . $config['host'] . ';port=' . $config['port'] . ';dbname=' . $config['database'] . ';charset=' . $config['charset'];

        $this->connection = new PDO($dsn, $config['username'], $config['password'], array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ));
        // Every DATETIME is stored in UTC.
        $this->connection->exec("SET time_zone = '+00:00'");
    }

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection()
    {
        return $this->connection;
    }

    // Nesting-aware: only the outermost begin/commit touches the real transaction,
    // so model methods can open their own transaction inside a caller's.
    public function beginTransaction()
    {
        if ($this->transactionDepth === 0) {
            $this->connection->beginTransaction();
        }
        $this->transactionDepth++;
    }

    public function commit()
    {
        if ($this->transactionDepth === 0) {
            return;
        }
        $this->transactionDepth--;
        if ($this->transactionDepth === 0) {
            $this->connection->commit();
        }
    }

    public function rollback()
    {
        if ($this->transactionDepth === 0) {
            return;
        }
        $this->transactionDepth = 0;
        if ($this->connection->inTransaction()) {
            $this->connection->rollBack();
        }
    }

    public function inTransaction()
    {
        return $this->transactionDepth > 0;
    }

    public function transaction($callback)
    {
        $this->beginTransaction();
        try {
            $result = call_user_func($callback, $this);
            $this->commit();
            return $result;
        } catch (Exception $e) {
            $this->rollback();
            throw $e;
        }
    }

    public function lastInsertId()
    {
        return $this->connection->lastInsertId();
    }

    private function __clone()
    {
    }
}
