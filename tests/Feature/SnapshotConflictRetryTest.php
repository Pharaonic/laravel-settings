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
 * produces it on a real MariaDB; these tests inject it on every engine.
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
        $errorInfo = $errorInfo ?? ['HY000', 1020, "Record has changed since last read in table 'settings'"];

        DB::listen(function (QueryExecuted $query) use (&$conflicts, $errorInfo): void {
            if (stripos($query->sql, 'insert into') !== 0) {
                return;
            }

            $this->inserts++;

            if ($conflicts > 0) {
                $conflicts--;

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

    public function test_it_gives_up_after_three_attempts(): void
    {
        $this->failInserts(3);

        try {
            settings()->setValue('counter', 1);
            $this->fail('The conflict was not rethrown.');
        } catch (QueryException $exception) {
            $this->assertSame(3, $this->inserts);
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
