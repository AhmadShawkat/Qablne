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
        $statement = $this->newDatabase($schemaSql)->query($query);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Introspect a question's schema for display: every user table with its
     * columns (name + declared type) and a capped preview of the seeded rows.
     *
     * Uses the same throwaway in-memory SQLite as grading and involves no
     * student input. Returns an empty list when there is no schema.
     *
     * @return array<int, array<string, mixed>> one entry per table, in CREATE order
     */
    public function describeSchema(?string $schemaSql, int $rowLimit): array
    {
        if (! filled($schemaSql)) {
            return [];
        }

        $pdo = $this->newDatabase($schemaSql);

        $tables = $pdo->query(
            "SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY rowid"
        )->fetchAll(PDO::FETCH_COLUMN);

        return array_map(
            fn (string $table): array => $this->describeTable($pdo, $table, $rowLimit),
            $tables
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function describeTable(PDO $pdo, string $table, int $rowLimit): array
    {
        $quoted = $this->quoteIdentifier($table);

        $columns = array_map(
            fn (array $column): array => [
                'name' => (string) $column['name'],
                'type' => (string) $column['type'],
            ],
            $pdo->query('PRAGMA table_info('.$quoted.')')->fetchAll(PDO::FETCH_ASSOC)
        );

        $rowCount = (int) $pdo->query('SELECT COUNT(*) FROM '.$quoted)->fetchColumn();

        $rows = $pdo
            ->query('SELECT * FROM '.$quoted.' LIMIT '.max(0, $rowLimit))
            ->fetchAll(PDO::FETCH_ASSOC);

        return [
            'name' => $table,
            'columns' => $columns,
            'rows' => $rows,
            'row_count' => $rowCount,
            'preview_count' => count($rows),
        ];
    }

    private function newDatabase(?string $schemaSql): PDO
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        if (filled($schemaSql)) {
            // exec runs the multi-statement CREATE TABLE + seed INSERT script.
            $pdo->exec($schemaSql);
        }

        return $pdo;
    }

    private function quoteIdentifier(string $identifier): string
    {
        return '"'.str_replace('"', '""', $identifier).'"';
    }
}
