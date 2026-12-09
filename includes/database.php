<?php

function getDatabaseConnection(): PDO
{
    $configPath = dirname(__DIR__, 6)
        . "/santas_workshop_config.php";

    if (!is_readable($configPath)) {
        throw new RuntimeException(
            "Database configuration is unavailable."
        );
    }

    $config = require $configPath;

    $host = $config["DB_HOST"];
    $database = $config["DB_NAME"];
    $username = $config["DB_USER"];
    $password = $config["DB_PASSWORD"];

    $dsn = "mysql:host=$host;dbname=$database;charset=utf8mb4";

    return new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
}