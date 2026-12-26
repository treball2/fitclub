<?php
class Database
{
    private static ?PDO $conn = null;

    public function getConnection(): PDO
    {
        if (self::$conn !== null) {
            return self::$conn;
        }

        $configPath = __DIR__ . '/config.php';
        if (!file_exists($configPath)) {
            throw new RuntimeException('Falta el fitxer de configuració config.php');
        }

        $config = require $configPath;
        if (!is_array($config)) {
            throw new RuntimeException('El fitxer config.php no té un format vàlid');
        }

        $host = (string)($config['db_host'] ?? '');
        $dbName = (string)($config['db_name'] ?? '');
        $username = (string)($config['db_user'] ?? '');
        $password = (string)($config['db_pass'] ?? '');

        $dsn = "mysql:host={$host};dbname={$dbName};charset=utf8mb4";

        self::$conn = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        return self::$conn;
    }
}