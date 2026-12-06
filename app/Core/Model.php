<?php

declare(strict_types=1);

namespace App\Core;

use PDOStatement;

/**
 * Base class of every model. Models only talk to the database: no business
 * rules, no HTML. Every query uses ? placeholders.
 */
abstract class Model
{
    protected function one(string $sql, array $params = []): ?array
    {
        $row = Database::run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    protected function all(string $sql, array $params = []): array
    {
        return Database::run($sql, $params)->fetchAll();
    }

    protected function value(string $sql, array $params = []): mixed
    {
        $value = Database::run($sql, $params)->fetchColumn();
        return $value === false ? null : $value;
    }

    protected function run(string $sql, array $params = []): PDOStatement
    {
        return Database::run($sql, $params);
    }

    /** Runs an INSERT and returns the new AUTO_INCREMENT id. */
    protected function insert(string $sql, array $params): int
    {
        Database::run($sql, $params);
        return Database::lastId();
    }

    /** Runs an UPDATE/DELETE and returns how many rows changed. */
    protected function affect(string $sql, array $params): int
    {
        return Database::run($sql, $params)->rowCount();
    }
}
