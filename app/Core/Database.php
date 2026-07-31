<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $configuration = config('database');

        if (! is_array($configuration)) {
            throw new RuntimeException('Database configuration could not be loaded.');
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $configuration['host'],
            $configuration['port'],
            $configuration['database'],
            $configuration['charset']
        );

        try {
            self::$connection = new PDO(
                $dsn,
                (string) $configuration['username'],
                (string) $configuration['password'],
                $configuration['options']
            );
        } catch (PDOException $exception) {
            throw new RuntimeException(
                'Database connection failed. Check the values in your .env file.',
                previous: $exception
            );
        }

        return self::$connection;
    }
}
