<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Settings\Tests\Feature;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use PDOException;
use Pharaonic\Laravel\Settings\Models\Setting;
use Pharaonic\Laravel\Settings\Tests\TestCase;
use ReflectionMethod;

/**
 * MariaDB 11.6+ answers a locking read of a row another writer committed
 * after this transaction's first read with error 1020. ConcurrencyTest
 * produces it on a real MariaDB; these tests inject it, and deadlocks, on
 * every engine.
 */
final class SnapshotConflictRetryTest extends TestCase
{
    private int $inserts = 0;

    /**
     * Make the next $conflicts inserts into the settings table fail with
     * error 1020, or with the given driver error. The exception carries the
     * insert's SQL and bindings, as a real one does.
     *
     * @param  array<int, mixed>|null  $errorInfo
     */
    private function failInserts(int $conflicts, ?array $errorInfo = null): void
    {
        $this->failInsertsWith(array_fill(0, $conflicts, $errorInfo ?? ['HY000', 1020, "Record has changed since last read in table 'settings'"]));
    }

    /**
     * Make the next inserts fail with these driver errors, one each.
     *
     * @param  list<array<int, mixed>>  $errors
     */
    private function failInsertsWith(array $errors): void
    {
        DB::listen(function (QueryExecuted $query) use (&$errors): void {
            if (stripos($query->sql, 'insert into') !== 0) {
                return;
            }

            $this->inserts++;

            $errorInfo = array_shift($errors);

            if ($errorInfo !== null) {
                $previous = new PDOException(is_string($errorInfo[2]) ? $errorInfo[2] : 'injected');
                $previous->errorInfo = $errorInfo;

                // Laravel 10 added the connection name as the first argument.
                $arguments = (new ReflectionMethod(QueryException::class, '__construct'))->getNumberOfParameters() >= 4
                    ? [$query->connectionName, $query->sql, $query->bindings, $previous]
                    : [$query->sql, $query->bindings, $previous];

                $exception = new QueryException(...$arguments);
                $exception->errorInfo = $errorInfo;

                throw $exception;
            }
        });
    }

    public function test_a_write_retries_a_snapshot_conflict_in_a_fresh_transaction(): void
    {
        $this->failInserts(1);

        $setting = settings()->setValue('counter', 1);

        $this->assertSame(2, $this->inserts);
        $this->assertTrue($setting->exists);
        $this->assertSame(1, settings()->getValue('counter'));
        $this->assertSame(1, Setting::query()->count());
    }

    public function test_set_many_retries_as_a_whole(): void
    {
        $this->failInserts(1);

        settings()->setMany(['a' => 1, 'b' => 2]);

        $this->assertSame(['a' => 1, 'b' => 2], settings()->allValues());
        $this->assertSame(2, Setting::query()->count());
    }

    public function test_it_gives_up_after_five_attempts(): void
    {
        $this->failInserts(5);

        try {
            settings()->setValue('counter', 1);
            $this->fail('The conflict was not rethrown.');
        } catch (QueryException $exception) {
            $this->assertSame(5, $this->inserts);
        }

        $this->assertSame(0, Setting::query()->count());
    }

    public function test_the_fifth_attempt_can_succeed(): void
    {
        $this->failInserts(4);

        settings()->setValue('counter', 1);

        $this->assertSame(5, $this->inserts);
        $this->assertSame(1, settings()->getValue('counter'));
    }

    /**
     * @dataProvider concurrencyErrors
     *
     * @param  array<int, mixed>  $errorInfo
     */
    public function test_a_write_retries_a_concurrency_error_in_a_fresh_transaction(array $errorInfo): void
    {
        $this->failInserts(1, $errorInfo);

        settings()->setValue('counter', 1);

        $this->assertSame(2, $this->inserts);
        $this->assertSame(1, settings()->getValue('counter'));
        $this->assertSame(1, Setting::query()->count());
    }

    /**
     * @return array<string, array{array<int, mixed>}>
     */
    public static function concurrencyErrors(): array
    {
        return [
            'mysql deadlock' => [['40001', 1213, 'Deadlock found when trying to get lock; try restarting transaction']],
            'mysql lock wait timeout' => [['HY000', 1205, 'Lock wait timeout exceeded; try restarting transaction']],
            'pgsql deadlock' => [['40P01', 7, 'deadlock detected']],
            'sqlite busy' => [['HY000', 5, 'database is locked']],
        ];
    }

    public function test_deadlocks_and_snapshot_conflicts_share_one_budget(): void
    {
        $deadlock = ['40001', 1213, 'Deadlock found when trying to get lock; try restarting transaction'];
        $conflict = ['HY000', 1020, "Record has changed since last read in table 'settings'"];
        $this->failInsertsWith([$deadlock, $conflict, $deadlock, $conflict, $deadlock]);

        try {
            settings()->setValue('counter', 1);
            $this->fail('The error was not rethrown.');
        } catch (QueryException $exception) {
            $this->assertSame(5, $this->inserts);
        }

        $this->assertSame(0, Setting::query()->count());
    }

    public function test_a_retry_waits_a_short_pause_first(): void
    {
        $this->failInserts(1);

        $start = microtime(true);
        settings()->setValue('counter', 1);

        $this->assertGreaterThanOrEqual(0.005, microtime(true) - $start);
    }

    public function test_a_deadlock_inside_the_callers_transaction_is_rethrown(): void
    {
        $this->failInserts(1, ['40001', 1213, 'Deadlock found when trying to get lock; try restarting transaction']);

        try {
            DB::transaction(function (): void {
                settings()->setValue('counter', 1);
            });
            $this->fail('The deadlock was not rethrown.');
        } catch (QueryException $exception) {
            $this->assertSame(1, $this->inserts);
        }

        $this->assertSame(0, Setting::query()->count());
    }

    public function test_a_conflict_inside_the_callers_transaction_is_rethrown(): void
    {
        $this->failInserts(1);

        try {
            DB::transaction(function (): void {
                settings()->setValue('counter', 1);
            });
            $this->fail('The conflict was not rethrown.');
        } catch (QueryException $exception) {
            // Only the caller can restart its own transaction.
            $this->assertSame(1, $this->inserts);
        }

        $this->assertSame(0, Setting::query()->count());
    }

    public function test_other_errors_are_not_retried(): void
    {
        $this->failInserts(1, ['HY000', 1105, 'General error']);

        try {
            settings()->setValue('counter', 1);
            $this->fail('The error was not rethrown.');
        } catch (QueryException $exception) {
            $this->assertSame(1, $this->inserts);
        }
    }

    public function test_a_value_imitating_a_snapshot_conflict_is_not_retried(): void
    {
        $this->failInserts(1, ['HY000', 1105, 'General error']);

        try {
            settings()->setValue('note', "Record has changed since last read in table 'settings'; try restarting transaction");
            $this->fail('The error was not rethrown.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('Record has changed since last read', $exception->getMessage());
            $this->assertSame(1, $this->inserts);
        }
    }

    public function test_a_value_imitating_a_deadlock_is_not_retried(): void
    {
        $this->failInserts(1, ['HY000', 1105, 'General error']);

        try {
            settings()->setValue('note', 'Deadlock found when trying to get lock; try restarting transaction');
            $this->fail('The error was not rethrown.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('Deadlock found when trying to get lock', $exception->getMessage());
            $this->assertSame(1, $this->inserts);
        }
    }

    public function test_a_key_imitating_a_unique_violation_is_not_taken_for_one(): void
    {
        $this->failInserts(1, ['23000', 19, 'NOT NULL constraint failed: settings.value']);

        try {
            settings()->setValue('UNIQUE constraint failed: settings.identifier, settings.key', 'x');
            $this->fail('The error was not rethrown.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('UNIQUE constraint failed: settings.identifier', $exception->getMessage());
            $this->assertSame(1, $this->inserts);
        }

        $this->assertSame(0, Setting::query()->count());
    }

    public function test_keys_and_values_carrying_error_texts_are_stored_as_they_are(): void
    {
        $texts = [
            'UNIQUE constraint failed: settings.identifier, settings.key',
            "Duplicate entry 'x' for key 'settings_identifier_key_unique'",
            "Record has changed since last read in table 'settings'",
        ];

        foreach ($texts as $text) {
            settings()->setValue($text, $text);
            settings()->setValue($text, $text.'!');
            $this->assertSame($text.'!', settings()->getValue($text));
        }

        $this->assertSame(3, Setting::query()->count());
    }
}
