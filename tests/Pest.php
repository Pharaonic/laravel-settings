<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Pharaonic\Laravel\Settings\Tests\TestCase;

uses(TestCase::class)->in('Feature', 'Unit');

/**
 * A QueryException as the driver raises it, on every Laravel line (Laravel 10
 * added the connection name as the first constructor argument). Like a real
 * one, its message carries the SQL and the bindings.
 *
 * @param  array<int, mixed>  $errorInfo
 * @param  array<int, mixed>  $bindings
 */
function settings_query_exception(string $message, array $errorInfo, array $bindings = [], string $sql = 'select ?', string $connection = 'testing'): QueryException
{
    $previous = new PDOException($message);
    $previous->errorInfo = $errorInfo;

    $arguments = (new ReflectionMethod(QueryException::class, '__construct'))->getNumberOfParameters() >= 4
        ? [$connection, $sql, $bindings, $previous]
        : [$sql, $bindings, $previous];

    $exception = new QueryException(...$arguments);
    $exception->errorInfo = $errorInfo;

    return $exception;
}
