<?php

namespace App\Services;

use PDO;

class SqlExecutionService
{
    /**
     * Run a student's SQL query against a throwaway in-memory SQLite database
     * seeded with the question's schema, returning the result rows.
     *
     * The database is created fresh per call and discarded, so a query can only
     * affect its own ephemeral copy. A PDOException (e.g. a syntax error in the
     * student's query) propagates to the caller, which maps it to a runtime
     * error verdict.
     *
     * @return array<int, array<string, mixed>> result rows as associative arrays
     */
    public function run(?string $schemaSql, string $query): array
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        if (filled($schemaSql)) {
            // exec runs the multi-statement CREATE TABLE + seed INSERT script.
            $pdo->exec($schemaSql);
        }

        $statement = $pdo->query($query);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}
