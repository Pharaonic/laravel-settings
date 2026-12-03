<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Pharaonic\Laravel\Settings\Tests\TestCase;

uses(TestCase::class)->in('Feature', 'Unit');

/**
 * A QueryException as the driver raises it, on every Laravel line (Laravel 10
 * added the connection name as the first constructor argument).
 *
 * @param  array<int, mixed>  $errorInfo
 */
function settings_query_exception(string $message, array $errorInfo): QueryException
{
    $previous = new PDOException($message);
    $previous->errorInfo = $errorInfo;

    $arguments = (new ReflectionMethod(QueryException::class, '__construct'))->getNumberOfParameters() >= 4
        ? ['testing', 'select 1', [], $previous]
        : ['select 1', [], $previous];

    $exception = new QueryException(...$arguments);
    $exception->errorInfo = $errorInfo;

    return $exception;
}
