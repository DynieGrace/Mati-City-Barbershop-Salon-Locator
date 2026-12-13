<?php
declare(strict_types=1);

/**
 * Return the shared PDO connection. On first run the schema and demo seed
 * data are created automatically so the app is immediately usable.
 *
 * The actual connection object is owned by the App\Database singleton.
 */
function db(): PDO
{
    return \App\Database::connection();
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
