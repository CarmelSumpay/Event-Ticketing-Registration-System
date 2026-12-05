<?php

declare(strict_types=1);

class Database
{
    private string $host;
    private string $dbName;
    private string $username;
    private string $password;
    private int $port;
    private ?mysqli $conn = null;

    public function __construct(
        string $host = 'localhost',
        string $dbName = 'gatepass_db',
        string $username = 'root',
        string $password = 'root',
        int $port = 8889
    ) {
        $this->host = $host;
        $this->dbName = $dbName;
        $this->username = $username;
        $this->password = $password;
        $this->port = $port;

        try {
            $connection = new mysqli(
                $this->host,
                $this->username,
                $this->password,
                $this->dbName,
                $this->port
            );

            if ($connection->connect_errno !== 0 || !$connection->set_charset('utf8mb4')) {
                throw new RuntimeException('Database connection failed.');
            }
        } catch (mysqli_sql_exception) {
            throw new RuntimeException('Database connection failed.');
        }

        $this->conn = $connection;
    }

    public function getConnection(): mysqli
    {
        if ($this->conn === null) {
            throw new RuntimeException('Database connection is unavailable.');
        }

        return $this->conn;
    }

    public function executePrepared(string $sql, string $types = '', array $params = []): mysqli_stmt
    {
        if (strlen($types) !== count($params)) {
            throw new InvalidArgumentException('Parameter types must match the number of parameters.');
        }

        $statement = $this->getConnection()->prepare($sql);
        if ($statement === false) {
            throw new RuntimeException('Unable to prepare database statement.');
        }

        if ($params !== []) {
            $boundParams = array_values($params);
            $bindArguments = [$types];
            foreach ($boundParams as &$param) {
                $bindArguments[] = &$param;
            }
            unset($param);

            $statement->bind_param(...$bindArguments);
        }

        $statement->execute();

        return $statement;
    }
}