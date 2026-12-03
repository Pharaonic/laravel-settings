<?php

declare(strict_types=1);

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Pharaonic\Laravel\Settings\Models\Setting;

/*
 * MariaDB 11.6+ answers a locking read of a row another writer committed
 * after this transaction's first read with error 1020. The concurrency tests
 * produce it on a real MariaDB; these tests inject it on every engine.
 */

/**
 * Make the next $conflicts inserts into the settings table fail with error
 * 1020 (or another error when $code says so). The returned object counts the
 * inserts tried.
 */
function snapshot_conflict_fail_inserts(int $conflicts, int $code = 1020): ArrayObject
{
    $inserts = new ArrayObject(['count' => 0]);

    DB::listen(function (QueryExecuted $query) use (&$conflicts, $code, $inserts): void {
        if (stripos($query->sql, 'insert into') !== 0) {
            return;
        }

        $inserts['count']++;

        if ($conflicts > 0) {
            $conflicts--;

            throw settings_query_exception(
                $code === 1020 ? "Record has changed since last read in table 'settings'" : 'General error',
                ['HY000', $code, 'injected']
            );
        }
    });

    return $inserts;
}

test('a write retries a snapshot conflict in a fresh transaction', function () {
    $inserts = snapshot_conflict_fail_inserts(1);

    $setting = settings()->setValue('counter', 1);

    $this->assertSame(2, $inserts['count']);
    $this->assertTrue($setting->exists);
    $this->assertSame(1, settings()->getValue('counter'));
    $this->assertSame(1, Setting::query()->count());
});

test('set many retries as a whole', function () {
    snapshot_conflict_fail_inserts(1);

    settings()->setMany(['a' => 1, 'b' => 2]);

    $this->assertSame(['a' => 1, 'b' => 2], settings()->allValues());
    $this->assertSame(2, Setting::query()->count());
});

test('it gives up after three attempts', function () {
    $inserts = snapshot_conflict_fail_inserts(3);

    try {
        settings()->setValue('counter', 1);
        $this->fail('The conflict was not rethrown.');
    } catch (QueryException $exception) {
        $this->assertSame(3, $inserts['count']);
    }

    $this->assertSame(0, Setting::query()->count());
});

test('a conflict inside the callers transaction is rethrown', function () {
    $inserts = snapshot_conflict_fail_inserts(1);

    try {
        DB::transaction(function (): void {
            settings()->setValue('counter', 1);
        });
        $this->fail('The conflict was not rethrown.');
    } catch (QueryException $exception) {
        // Only the caller can restart its own transaction.
        $this->assertSame(1, $inserts['count']);
    }

    $this->assertSame(0, Setting::query()->count());
});

test('other errors are not retried', function () {
    $inserts = snapshot_conflict_fail_inserts(1, 1105);

    try {
        settings()->setValue('counter', 1);
        $this->fail('The error was not rethrown.');
    } catch (QueryException $exception) {
        $this->assertSame(1, $inserts['count']);
    }
});
