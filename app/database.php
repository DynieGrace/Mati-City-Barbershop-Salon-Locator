<?php
declare(strict_types=1);

/**
 * Return the shared PDO connection. On first run the schema and demo seed
 * data are created automatically so the app is immediately usable.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $path = config('db_path');
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }

    $isNew = !is_file($path) || filesize($path) === 0;

    try {
        $pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA busy_timeout = 5000');

        if ($isNew) {
            install_database($pdo, true);
        }
    } catch (Throwable $e) {
        error_log('Database connection failed: ' . $e->getMessage());
        http_response_code(500);
        exit('A database error occurred. Please try again later.');
    }

    return $pdo;
}

/**
 * Create all tables from schema.sql, optionally loading demo data.
 */
function install_database(PDO $pdo, bool $withSeed = true): void
{
    $schema = file_get_contents(BASE_PATH . '/database/schema.sql');
    if ($schema === false) {
        throw new RuntimeException('Unable to read database schema.');
    }

    $pdo->exec($schema);

    if ($withSeed) {
        require_once BASE_PATH . '/database/seed.php';
        seed_database($pdo);
    }
}