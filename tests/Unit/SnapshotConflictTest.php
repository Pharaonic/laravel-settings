<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Settings\Tests\Unit;

use Illuminate\Database\QueryException;
use PDOException;
use Pharaonic\Laravel\Settings\Support\SnapshotConflict;
use Pharaonic\Laravel\Settings\Tests\TestCase;
use ReflectionMethod;

final class SnapshotConflictTest extends TestCase
{
    public function test_mariadb_record_changed_since_last_read_is_recognized(): void
    {
        $this->assertTrue(SnapshotConflict::matches(self::exception(
            "Record has changed since last read in table 'settings'; try restarting transaction",
            ['HY000', 1020, "Record has changed since last read in table 'settings'"]
        )));
    }

    /**
     * @dataProvider otherErrors
     *
     * @param  array<int, mixed>  $errorInfo
     */
    public function test_other_errors_are_not_snapshot_conflicts(string $message, array $errorInfo): void
    {
        $this->assertFalse(SnapshotConflict::matches(self::exception($message, $errorInfo)));
    }

    /**
     * @return array<string, array{string, array<int, mixed>}>
     */
    public static function otherErrors(): array
    {
        return [
            'mysql duplicate' => ['Duplicate entry', ['23000', 1062, 'Duplicate entry']],
            'mysql deadlock' => ['Deadlock found when trying to get lock', ['40001', 1213, 'Deadlock found']],
            'pgsql unique' => ['duplicate key value', ['23505', 7, 'duplicate key value']],
            'sqlite locked' => ['database is locked', ['HY000', 5, 'database is locked']],
        ];
    }

    /**
     * @param  array<int, mixed>  $errorInfo
     */
    public static function exception(string $message, array $errorInfo): QueryException
    {
        $previous = new PDOException($message);
        $previous->errorInfo = $errorInfo;

        // Laravel 10 added the connection name as the first argument.
        $arguments = (new ReflectionMethod(QueryException::class, '__construct'))->getNumberOfParameters() >= 4
            ? ['testing', 'select 1', [], $previous]
            : ['select 1', [], $previous];

        $exception = new QueryException(...$arguments);
        $exception->errorInfo = $errorInfo;

        return $exception;
    }
}
