<?php

declare(strict_types=1);

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Pharaonic\Laravel\Settings\Models\Setting;

/*
 * MariaDB 11.6+ answers a locking read of a row another writer committed
 * after this transaction's first read with error 1020. The concurrency tests
 * produce it on a real MariaDB; these tests inject it, and deadlocks, on
 * every engine.
 */

/**
 * Make the next $conflicts inserts into the settings table fail with error
 * 1020, or with the given driver error. The exception carries the insert's
 * SQL and bindings, as a real one does. The returned object counts the
 * inserts tried.
 *
 * @param  array<int, mixed>|null  $errorInfo
 * @return ArrayObject<string, int>
 */
function snapshot_conflict_fail_inserts(int $conflicts, ?array $errorInfo = null): ArrayObject
{
    return snapshot_conflict_fail_inserts_with(array_fill(0, $conflicts, $errorInfo ?? ['HY000', 1020, "Record has changed since last read in table 'settings'"]));
}

/**
 * Make the next inserts fail with these driver errors, one each. The
 * returned object counts the inserts tried.
 *
 * @param  list<array<int, mixed>>  $errors
 * @return ArrayObject<string, int>
 */
function snapshot_conflict_fail_inserts_with(array $errors): ArrayObject
{
    $inserts = new ArrayObject(['count' => 0]);

    DB::listen(function (QueryExecuted $query) use (&$errors, $inserts): void {
        if (stripos($query->sql, 'insert into') !== 0) {
            return;
        }

        $inserts['count']++;

        $errorInfo = array_shift($errors);

        if ($errorInfo !== null) {
            throw settings_query_exception(
                is_string($errorInfo[2]) ? $errorInfo[2] : 'injected',
                $errorInfo,
                $query->bindings,
                $query->sql,
                $query->connectionName
            );
        }
    });

    return $inserts;
}

dataset('snapshot_conflict_concurrencyErrors', function () {
    return [
        'mysql deadlock' => [['40001', 1213, 'Deadlock found when trying to get lock; try restarting transaction']],
        'mysql lock wait timeout' => [['HY000', 1205, 'Lock wait timeout exceeded; try restarting transaction']],
        'pgsql deadlock' => [['40P01', 7, 'deadlock detected']],
        'sqlite busy' => [['HY000', 5, 'database is locked']],
    ];
});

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

test('it gives up after five attempts', function () {
    $inserts = snapshot_conflict_fail_inserts(5);

    try {
        settings()->setValue('counter', 1);
        $this->fail('The conflict was not rethrown.');
    } catch (PDOException $exception) {
        // A QueryException, or Laravel's DeadlockException from 12.29 on.
        $this->assertSame(5, $inserts['count']);
    }

    $this->assertSame(0, Setting::query()->count());
});

test('the fifth attempt can succeed', function () {
    $inserts = snapshot_conflict_fail_inserts(4);

    settings()->setValue('counter', 1);

    $this->assertSame(5, $inserts['count']);
    $this->assertSame(1, settings()->getValue('counter'));
});

test('a write retries a concurrency error in a fresh transaction', function (array $errorInfo) {
    $inserts = snapshot_conflict_fail_inserts(1, $errorInfo);

    settings()->setValue('counter', 1);

    $this->assertSame(2, $inserts['count']);
    $this->assertSame(1, settings()->getValue('counter'));
    $this->assertSame(1, Setting::query()->count());
})->with('snapshot_conflict_concurrencyErrors');

test('deadlocks and snapshot conflicts share one budget', function () {
    $deadlock = ['40001', 1213, 'Deadlock found when trying to get lock; try restarting transaction'];
    $conflict = ['HY000', 1020, "Record has changed since last read in table 'settings'"];
    $inserts = snapshot_conflict_fail_inserts_with([$deadlock, $conflict, $deadlock, $conflict, $deadlock]);

    try {
        settings()->setValue('counter', 1);
        $this->fail('The error was not rethrown.');
    } catch (PDOException $exception) {
        $this->assertSame(5, $inserts['count']);
    }

    $this->assertSame(0, Setting::query()->count());
});

test('a retry waits a short pause first', function () {
    snapshot_conflict_fail_inserts(1);

    $start = microtime(true);
    settings()->setValue('counter', 1);

    $this->assertGreaterThanOrEqual(0.005, microtime(true) - $start);
});

test('a deadlock inside the callers transaction is rethrown', function () {
    $inserts = snapshot_conflict_fail_inserts(1, ['40001', 1213, 'Deadlock found when trying to get lock; try restarting transaction']);

    try {
        DB::transaction(function (): void {
            settings()->setValue('counter', 1);
        });
        $this->fail('The deadlock was not rethrown.');
    } catch (PDOException $exception) {
        $this->assertSame(1, $inserts['count']);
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
    } catch (PDOException $exception) {
        // Only the caller can restart its own transaction. A QueryException,
        // or Laravel's DeadlockException from 12.29 on.
        $this->assertSame(1, $inserts['count']);
    }

    $this->assertSame(0, Setting::query()->count());
});

test('other errors are not retried', function () {
    $inserts = snapshot_conflict_fail_inserts(1, ['HY000', 1105, 'General error']);

    try {
        settings()->setValue('counter', 1);
        $this->fail('The error was not rethrown.');
    } catch (QueryException $exception) {
        $this->assertSame(1, $inserts['count']);
    }
});

test('a value imitating a snapshot conflict is not retried', function () {
    $inserts = snapshot_conflict_fail_inserts(1, ['HY000', 1105, 'General error']);

    try {
        settings()->setValue('note', "Record has changed since last read in table 'settings'; try restarting transaction");
        $this->fail('The error was not rethrown.');
    } catch (PDOException $exception) {
        // A QueryException, or Laravel's DeadlockException: from 12.29 Laravel
        // takes the text for a concurrency error inside the insert's savepoint.
        // The package passes it no attempts and does not retry it either.
        $this->assertStringContainsString('Record has changed since last read', $exception->getMessage());
        $this->assertSame(1, $inserts['count']);
    }
});

test('a value imitating a deadlock is not retried', function () {
    $inserts = snapshot_conflict_fail_inserts(1, ['HY000', 1105, 'General error']);

    try {
        settings()->setValue('note', 'Deadlock found when trying to get lock; try restarting transaction');
        $this->fail('The error was not rethrown.');
    } catch (PDOException $exception) {
        $this->assertStringContainsString('Deadlock found when trying to get lock', $exception->getMessage());
        $this->assertSame(1, $inserts['count']);
    }
});

test('a key imitating a unique violation is not taken for one', function () {
    $inserts = snapshot_conflict_fail_inserts(1, ['23000', 19, 'NOT NULL constraint failed: settings.value']);

    try {
        settings()->setValue('UNIQUE constraint failed: settings.identifier, settings.key', 'x');
        $this->fail('The error was not rethrown.');
    } catch (QueryException $exception) {
        $this->assertStringContainsString('UNIQUE constraint failed: settings.identifier', $exception->getMessage());
        $this->assertSame(1, $inserts['count']);
    }

    $this->assertSame(0, Setting::query()->count());
});

test('keys and values carrying error texts are stored as they are', function () {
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
});
