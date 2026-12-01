<?php
declare(strict_types=1);

// One shared PDO connection for the whole request.
final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            $db  = config('db');
            $dsn = 'mysql:host=' . $db['host'] . ';dbname=' . $db['name'] . ';charset=' . $db['charset'];
            try {
                self::$pdo = new PDO($dsn, $db['user'], $db['pass'], [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // errors become exceptions we can catch
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // rows come back as arrays
                    PDO::ATTR_EMULATE_PREPARES   => false,                  // real prepared statements
                ]);
                self::$pdo->exec("SET time_zone = '+02:00'");               // same clock as PHP (Rwanda, UTC+2)
            } catch (PDOException $e) {
                // Log the technical detail, show the user nothing sensitive.
                error_log('Database connection failed: ' . $e->getMessage());
                throw new RuntimeException('The service is temporarily unavailable.');
            }
        }
        return self::$pdo;
    }
}