<?php

namespace Tests\Support;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;

trait AssertsQueryBudget
{
    /**
     * Execute a callback (such as an HTTP request in a Feature test) while
     * counting every SQL query dispatched through Laravel's database layer.
     *
     * @template TResult
     *
     * @param  callable(): TResult  $callback
     * @return TResult
     */
    protected function assertMaxQueries(int $maxQueries, callable $callback, string $message = ''): mixed
    {
        $measured = $this->measureQueries($callback);

        $diagnostic = sprintf(
            "%sExpected at most %d SQL queries, but %d were executed:\n%s",
            $message !== '' ? $message.' ' : '',
            $maxQueries,
            $measured['count'],
            implode("\n", array_map(
                static fn (string $sql, int $index): string => sprintf('  #%d %s', $index + 1, $sql),
                $measured['queries'],
                array_keys($measured['queries'])
            ))
        );

        $this->assertLessThanOrEqual($maxQueries, $measured['count'], $diagnostic);

        return $measured['result'];
    }

    /**
     * @template TResult
     *
     * @param  callable(): TResult  $callback
     * @return array{result: TResult, count: int, queries: list<string>}
     */
    protected function measureQueries(callable $callback): array
    {
        $queries = [];
        $active = true;

        DB::listen(static function (QueryExecuted $query) use (&$queries, &$active): void {
            if ($active) {
                $queries[] = $query->sql;
            }
        });

        try {
            $result = $callback();
        } finally {
            $active = false;
        }

        return [
            'result' => $result,
            'count' => count($queries),
            'queries' => $queries,
        ];
    }
}
