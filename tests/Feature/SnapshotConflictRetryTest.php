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
 * 1020, or with the given driver error. The exception carries the insert's
 * SQL and bindings, as a real one does. The returned object counts the
 * inserts tried.
 *
 * @param  array<int, mixed>|null  $errorInfo
 * @return ArrayObject<string, int>
 */
function snapshot_conflict_fail_inserts(int $conflicts, ?array $errorInfo = null): ArrayObject
{
    $errorInfo = $errorInfo ?? ['HY000', 1020, "Record has changed since last read in table 'settings'"];
    $inserts = new ArrayObject(['count' => 0]);

    DB::listen(function (QueryExecuted $query) use (&$conflicts, $errorInfo, $inserts): void {
        if (stripos($query->sql, 'insert into') !== 0) {
            return;
        }

        $inserts['count']++;

        if ($conflicts > 0) {
            $conflicts--;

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
    } catch (PDOException $exception) {
        // A QueryException, or Laravel's DeadlockException from 12.29 on.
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
    $value = "Record has changed since last read in table 'settings'; try restarting transaction";

    if (snapshot_conflict_laravel_matches_the_message($value)) {
        // Laravel 12.29+ classifies concurrency errors from the message, which
        // carries the bindings, so its own transaction retry runs once more.
        // The package itself does not retry: see SnapshotConflictTest.
        settings()->setValue('note', $value);
        $this->assertSame(2, $inserts['count']);

        return;
    }

    try {
        settings()->setValue('note', $value);
        $this->fail('The error was not rethrown.');
    } catch (QueryException $exception) {
        $this->assertStringContainsString('Record has changed since last read', $exception->getMessage());
        $this->assertSame(1, $inserts['count']);
    }
});

/**
 * Whether the installed Laravel takes an error whose message carries this
 * text for a concurrency error (Laravel 12.29 and later).
 */
function snapshot_conflict_laravel_matches_the_message(string $text): bool
{
    $detector = 'Illuminate\Database\ConcurrencyErrorDetector';

    return class_exists($detector)
        && (new $detector)->causedByConcurrencyError(settings_query_exception('General error', ['HY000', 1105, 'General error'], [$text]));
}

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
