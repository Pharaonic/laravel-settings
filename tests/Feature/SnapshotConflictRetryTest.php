<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Settings\Tests\Feature;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Pharaonic\Laravel\Settings\Models\Setting;
use Pharaonic\Laravel\Settings\Tests\TestCase;
use Pharaonic\Laravel\Settings\Tests\Unit\SnapshotConflictTest;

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
     * error 1020 (or another error when $code says so).
     */
    private function failInserts(int $conflicts, int $code = 1020): void
    {
        DB::listen(function (QueryExecuted $query) use (&$conflicts, $code): void {
            if (stripos($query->sql, 'insert into') !== 0) {
                return;
            }

            $this->inserts++;

            if ($conflicts > 0) {
                $conflicts--;

                throw SnapshotConflictTest::exception(
                    $code === 1020 ? "Record has changed since last read in table 'settings'" : 'General error',
                    ['HY000', $code, 'injected']
                );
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
        $this->failInserts(1, 1105);

        try {
            settings()->setValue('counter', 1);
            $this->fail('The error was not rethrown.');
        } catch (QueryException $exception) {
            $this->assertSame(1, $this->inserts);
        }
    }
}
