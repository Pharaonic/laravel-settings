<?php

declare(strict_types=1);

use Pharaonic\Laravel\Settings\Support\ConcurrencyError;

dataset('concurrency_error_concurrencyErrors', function () {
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
});

dataset('concurrency_error_otherErrors', function () {
    return [
        'mysql duplicate' => ['Duplicate entry', ['23000', 1062, 'Duplicate entry']],
        'pgsql unique' => ['duplicate key value', ['23505', 7, 'duplicate key value']],
        'sqlite constraint' => ['NOT NULL constraint failed', ['23000', 19, 'NOT NULL constraint failed: settings.value']],
        'mysql general error' => ['General error', ['HY000', 1105, 'General error']],
        'mysql code whose low byte is a sqlite busy code' => ['Unknown error', ['HY000', 1285, 'Unknown error']],
        'driver text without the driver code' => ['Deadlock found when trying to get lock', ['HY000', null, 'Deadlock found when trying to get lock']],
    ];
});

test('concurrency errors are recognized on every driver', function (string $message, array $errorInfo) {
    $this->assertTrue(ConcurrencyError::matches(settings_query_exception($message, $errorInfo)));
})->with('concurrency_error_concurrencyErrors');

test('other errors are not concurrency errors', function (string $message, array $errorInfo) {
    $this->assertFalse(ConcurrencyError::matches(settings_query_exception($message, $errorInfo)));
})->with('concurrency_error_otherErrors');

test('bindings that imitate a deadlock are ignored', function () {
    $binding = 'Deadlock found when trying to get lock; try restarting transaction';
    $exception = settings_query_exception('General error', ['HY000', 1105, 'General error'], [$binding]);

    $this->assertStringContainsString($binding, $exception->getMessage());
    $this->assertFalse(ConcurrencyError::matches($exception));
});

test('it finds the query exception behind the error', function () {
    $query = settings_query_exception('Deadlock found', ['40001', 1213, 'Deadlock found']);

    // Laravel's DeadlockException is a PDOException wrapping the query's.
    $this->assertSame($query, ConcurrencyError::query($query));
    $this->assertSame($query, ConcurrencyError::query(new PDOException('Deadlock found', 0, $query)));
    $this->assertNull(ConcurrencyError::query(new PDOException('Deadlock found', 0, new Exception('other'))));
    $this->assertNull(ConcurrencyError::query(new PDOException('Deadlock found')));
});
