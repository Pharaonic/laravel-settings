<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Pharaonic\Laravel\Settings\Support\UniqueViolation;

/**
 * @param  array<int, mixed>  $errorInfo
 * @param  array<int, mixed>  $bindings
 */
function unique_violation_exception(string $message, array $errorInfo, array $bindings = []): QueryException
{
    $previous = new PDOException($message);
    $previous->errorInfo = $errorInfo;

    // Laravel 10 added the connection name as the first argument.
    $arguments = (new ReflectionMethod(QueryException::class, '__construct'))->getNumberOfParameters() >= 4
        ? ['testing', 'insert into settings values (?)', $bindings, $previous]
        : ['insert into settings values (?)', $bindings, $previous];

    $exception = new QueryException(...$arguments);
    $exception->errorInfo = $errorInfo;

    return $exception;
}

dataset('unique_violation_uniqueViolations', function () {
    return [
        'pgsql' => ['duplicate key', ['23505', 7, 'duplicate key value violates unique constraint']],
        'mysql' => ['Duplicate entry', ['23000', 1062, 'Duplicate entry']],
        'sqlsrv' => ['Cannot insert duplicate key', ['23000', 2627, 'Violation of UNIQUE KEY constraint']],
        'sqlite' => ['UNIQUE constraint failed: settings.identifier, settings.key', ['23000', 19, 'UNIQUE constraint failed: settings.identifier, settings.key']],
        'sqlite extended' => ['UNIQUE constraint failed: settings.identifier, settings.key', ['23000', 2067, 'UNIQUE constraint failed: settings.identifier, settings.key']],
        'mariadb with key name' => ['Duplicate entry', ['23000', 1586, 'Duplicate entry']],
    ];
});

dataset('unique_violation_otherErrors', function () {
    return [
        'not null' => ['NOT NULL constraint failed: settings.key', ['23000', 19, 'NOT NULL constraint failed']],
        'mysql foreign key' => ['Cannot add or update a child row', ['23000', 1452, 'foreign key']],
        'pgsql not null' => ['null value', ['23502', 7, 'null value in column']],
        'sqlite text without the driver code' => ['UNIQUE constraint failed: settings.key', ['HY000', 1, 'UNIQUE constraint failed: settings.key']],
    ];
});

dataset('unique_violation_imitatingBindings', function () {
    return [
        'sqlite text' => ['UNIQUE constraint failed: settings.identifier, settings.key', ['23000', 19, 'NOT NULL constraint failed: settings.value']],
        'mysql text' => ['Duplicate entry \'x\' for key \'settings_identifier_key_unique\'', ['23000', 1048, "Column 'value' cannot be null"]],
        'pgsql text' => ['duplicate key value violates unique constraint "settings_identifier_key_unique"', ['23502', 7, 'null value in column "value"']],
    ];
});

test('unique violations are recognized on every driver', function (string $message, array $errorInfo) {
    $this->assertTrue(UniqueViolation::matches(unique_violation_exception($message, $errorInfo)));
})->with('unique_violation_uniqueViolations');

test('other integrity errors are not unique violations', function (string $message, array $errorInfo) {
    $this->assertFalse(UniqueViolation::matches(unique_violation_exception($message, $errorInfo)));
})->with('unique_violation_otherErrors');

// Laravel appends the bindings to QueryException::getMessage(), so a key or
// value can carry any error text; only the driver's error counts.
test('bindings that imitate a unique violation are ignored', function (string $binding, array $errorInfo) {
    $exception = unique_violation_exception('NOT NULL constraint failed', $errorInfo, [$binding]);

    $this->assertStringContainsString($binding, $exception->getMessage());
    $this->assertFalse(UniqueViolation::matches($exception));
})->with('unique_violation_imitatingBindings');
