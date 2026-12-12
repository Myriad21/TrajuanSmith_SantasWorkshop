<?php

class DatabaseUnavailableException extends RuntimeException
{
}

function getDatabaseConnection(): PDO
{
    // Read environment variables when available

    $config = [
        "DB_HOST" => getenv("DB_HOST") ?: null,
        "DB_NAME" => getenv("DB_NAME") ?: null,
        "DB_USER" => getenv("DB_USER") ?: null,
        "DB_PASSWORD" => getenv("DB_PASSWORD") ?: null
    ];

    // Locate the private CODD configuration

    $configPath = dirname(__DIR__, 6)
        . DIRECTORY_SEPARATOR
        . "santas_workshop_config.php";

    if (is_readable($configPath)) {

        $fileConfig = require $configPath;


        if (is_array($fileConfig)) {

            foreach ($config as $key => $value) {

                if ($value === null) {

                    $config[$key] =
                        $fileConfig[$key] ?? null;
                }
            }
        }
    }

    // Support constant-based configuration

    foreach ($config as $key => $value) {

        if ($value === null && defined($key)) {

            $config[$key] = constant($key);
        }
    }

    // Verify required configuration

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

    $port = getenv("DB_PORT") ?: "3306";

    $dsn = "mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4";

    try {

        return new PDO($dsn, $username, $password, [

            PDO::ATTR_ERRMODE =>
                PDO::ERRMODE_EXCEPTION,

            PDO::ATTR_DEFAULT_FETCH_MODE =>
                PDO::FETCH_ASSOC,

            PDO::ATTR_EMULATE_PREPARES =>
                false
        ]);

    } catch (PDOException $error) {

        throw new DatabaseUnavailableException(
            "Database connection is unavailable.",
            0,
            $error
        );
    }
}