<?php
declare(strict_types=1);

function db(): PDO
{
    static $db = null;
    if ($db === null) {
        $db = new PDO('sqlite:' . DATA_DIR . '/toolbox.sqlite', options: [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $db->exec('PRAGMA busy_timeout = 5000');
        $db->exec('PRAGMA foreign_keys = ON');
        if (!schema_exists($db)) {
            create_schema($db);
        }
    }
    return $db;
}

function schema_exists(PDO $db): bool
{
    return (int) $db->query('PRAGMA user_version')->fetchColumn() > 0;
}

function create_schema(PDO $db): void
{
    $db->exec('BEGIN IMMEDIATE');
    // Ein paralleler Aufruf kann das Schema inzwischen angelegt haben.
    if (!schema_exists($db)) {
        $db->exec(file_get_contents(__DIR__ . '/schema.sql'));
        $db->exec('PRAGMA user_version = 1');
    }
    $db->exec('COMMIT');
}

function run(string $sql, array $params = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($params);
    return $statement;
}

function transaction(callable $work): mixed
{
    db()->beginTransaction();
    try {
        $result = $work();
        db()->commit();
        return $result;
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }
}
