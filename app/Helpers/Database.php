<?php

declare(strict_types=1);

namespace App\Helpers;

use PDO;
use RuntimeException;

final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(string $dbPath, string $migrationsPath): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $dir = dirname($dbPath);
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new RuntimeException('Unable to create database directory.');
        }

        $pdo = new PDO('sqlite:' . $dbPath, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        $pdo->exec('PRAGMA foreign_keys = ON;');
        $pdo->exec('PRAGMA journal_mode = WAL;');
        $pdo->exec('PRAGMA synchronous = NORMAL;');
        $pdo->exec('PRAGMA busy_timeout = 5000;');

        self::migrate($pdo, $migrationsPath);
        self::$pdo = $pdo;

        return self::$pdo;
    }

    private static function migrate(PDO $pdo, string $migrationsPath): void
    {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS _migrations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                filename TEXT NOT NULL UNIQUE,
                applied_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            );'
        );

        $appliedStmt = $pdo->query('SELECT filename FROM _migrations');
        $applied = array_flip($appliedStmt->fetchAll(PDO::FETCH_COLUMN));

        $files = glob($migrationsPath . DIRECTORY_SEPARATOR . '*.sql');
        if ($files === false) {
            return;
        }
        sort($files, SORT_STRING);

        foreach ($files as $file) {
            $name = basename($file);
            if (isset($applied[$name])) {
                continue;
            }
            $sql = file_get_contents($file);
            if ($sql === false) {
                throw new RuntimeException("Failed to read migration: {$name}");
            }
            $pdo->beginTransaction();
            try {
                $pdo->exec($sql);
                $insert = $pdo->prepare('INSERT INTO _migrations (filename) VALUES (:filename)');
                $insert->execute([':filename' => $name]);
                $pdo->commit();
            } catch (\Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
        }
    }
}
