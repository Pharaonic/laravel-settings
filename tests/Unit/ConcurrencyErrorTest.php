<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Settings\Tests\Unit;

use Exception;
use PDOException;
use Pharaonic\Laravel\Settings\Support\ConcurrencyError;
use Pharaonic\Laravel\Settings\Tests\TestCase;

final class ConcurrencyErrorTest extends TestCase
{
    /**
     * @dataProvider concurrencyErrors
     *
     * @param  array<int, mixed>  $errorInfo
     */
    public function test_concurrency_errors_are_recognized_on_every_driver(string $message, array $errorInfo): void
    {
        $this->assertTrue(ConcurrencyError::matches(SnapshotConflictTest::exception($message, $errorInfo)));
    }

    /**
     * @return array<string, array{string, array<int, mixed>}>
     */
    public static function concurrencyErrors(): array
    {
        return [
            'mysql deadlock' => ['Deadlock found when trying to get lock', ['40001', 1213, 'Deadlock found when trying to get lock; try restarting transaction']],
            'mysql lock wait timeout' => ['Lock wait timeout exceeded', ['HY000', 1205, 'Lock wait timeout exceeded; try restarting transaction']],
            'mariadb snapshot conflict' => ['Record has changed since last read', ['HY000', 1020, "Record has changed since last read in table 'settings'"]],
            'pgsql deadlock' => ['deadlock detected', ['40P01', 7, 'deadlock detected']],
            'pgsql serialization failure' => ['could not serialize access', ['40001', 7, 'could not serialize access due to concurrent update']],
            'sqlsrv deadlock victim' => ['chosen as the deadlock victim', ['40001', 1205, 'Transaction was deadlocked and has been chosen as the deadlock victim']],
            'sqlite busy' => ['database is locked', ['HY000', 5, 'database is locked']],
            'sqlite busy snapshot' => ['database is locked', ['HY000', 517, 'database is locked']],
            'sqlite table locked' => ['database table is locked', ['HY000', 6, 'database table is locked']],
        ];
    }

    /**
     * @dataProvider otherErrors
     *
     * @param  array<int, mixed>  $errorInfo
     */
    public function test_other_errors_are_not_concurrency_errors(string $message, array $errorInfo): void
    {
        $this->assertFalse(ConcurrencyError::matches(SnapshotConflictTest::exception($message, $errorInfo)));
    }

    /**
     * @return array<string, array{string, array<int, mixed>}>
     */
    public static function otherErrors(): array
    {
        return [
            'mysql duplicate' => ['Duplicate entry', ['23000', 1062, 'Duplicate entry']],
            'pgsql unique' => ['duplicate key value', ['23505', 7, 'duplicate key value']],
            'sqlite constraint' => ['NOT NULL constraint failed', ['23000', 19, 'NOT NULL constraint failed: settings.value']],
            'mysql general error' => ['General error', ['HY000', 1105, 'General error']],
            'mysql code whose low byte is a sqlite busy code' => ['Unknown error', ['HY000', 1285, 'Unknown error']],
            'driver text without the driver code' => ['Deadlock found when trying to get lock', ['HY000', null, 'Deadlock found when trying to get lock']],
        ];
    }

    public function test_bindings_that_imitate_a_deadlock_are_ignored(): void
    {
        $binding = 'Deadlock found when trying to get lock; try restarting transaction';
        $exception = SnapshotConflictTest::exception('General error', ['HY000', 1105, 'General error'], [$binding]);

        $this->assertStringContainsString($binding, $exception->getMessage());
        $this->assertFalse(ConcurrencyError::matches($exception));
    }

    public function test_it_finds_the_query_exception_behind_the_error(): void
    {
        $query = SnapshotConflictTest::exception('Deadlock found', ['40001', 1213, 'Deadlock found']);

        // Laravel's DeadlockException is a PDOException wrapping the query's.
        $this->assertSame($query, ConcurrencyError::query($query));
        $this->assertSame($query, ConcurrencyError::query(new PDOException('Deadlock found', 0, $query)));
        $this->assertNull(ConcurrencyError::query(new PDOException('Deadlock found', 0, new Exception('other'))));
        $this->assertNull(ConcurrencyError::query(new PDOException('Deadlock found')));
    }
}
