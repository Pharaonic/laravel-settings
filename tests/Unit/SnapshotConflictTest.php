<?php

declare(strict_types=1);

use Pharaonic\Laravel\Settings\Support\SnapshotConflict;

dataset('snapshot_conflict_otherErrors', function () {
    return [
        'mysql duplicate' => ['Duplicate entry', ['23000', 1062, 'Duplicate entry']],
        'mysql deadlock' => ['Deadlock found when trying to get lock', ['40001', 1213, 'Deadlock found']],
        'pgsql unique' => ['duplicate key value', ['23505', 7, 'duplicate key value']],
        'sqlite locked' => ['database is locked', ['HY000', 5, 'database is locked']],
        'driver text without the driver code' => ['Record has changed since last read', ['HY000', 1105, "Record has changed since last read in table 'settings'"]],
    ];
});

test('mariadb record changed since last read is recognized', function () {
    $this->assertTrue(SnapshotConflict::matches(settings_query_exception(
        "Record has changed since last read in table 'settings'; try restarting transaction",
        ['HY000', 1020, "Record has changed since last read in table 'settings'"]
    )));
});

test('other errors are not snapshot conflicts', function (string $message, array $errorInfo) {
    $this->assertFalse(SnapshotConflict::matches(settings_query_exception($message, $errorInfo)));
})->with('snapshot_conflict_otherErrors');

test('bindings that imitate a snapshot conflict are ignored', function () {
    $binding = "Record has changed since last read in table 'settings'; try restarting transaction";
    $exception = settings_query_exception('General error', ['HY000', 1105, 'General error'], [$binding]);

    $this->assertStringContainsString($binding, $exception->getMessage());
    $this->assertFalse(SnapshotConflict::matches($exception));
});
