<?php

function getDatabaseConnection(): PDO
{
    $config = [
        "DB_HOST" => getenv("DB_HOST") ?: null,
        "DB_NAME" => getenv("DB_NAME") ?: null,
        "DB_USER" => getenv("DB_USER") ?: null,
        "DB_PASSWORD" => getenv("DB_PASSWORD") ?: null
    ];

    $configPath = dirname(__DIR__, 6)
        . "/santas_workshop_config.php";

    if (is_readable($configPath)) {
        $fileConfig = require $configPath;
        if (is_array($fileConfig)) {
            foreach ($config as $key => $value) {
                if ($value === null &&
                    isset($fileConfig[$key])) {
                    $config[$key] = $fileConfig[$key];
                }
            }
        }
    }

    foreach ($config as $key => $value) {
        if (!is_string($value) || $value === '') {
            throw new RuntimeException(
                "Database configuration is unavailable."
            );
        }
    }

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