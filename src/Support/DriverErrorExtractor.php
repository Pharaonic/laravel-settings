<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Settings\Support;

use Illuminate\Database\QueryException;
use PDOException;

/**
 * Reads the driver's own error from a QueryException. Errors are classified
 * from this, never from QueryException::getMessage(): Laravel appends the SQL
 * and its bindings there, so a stored key or value could imitate any error.
 *
 * @internal
 */
final class DriverErrorExtractor
{
    /**
     * The SQLSTATE, driver code and driver text of the exception.
     *
     * @return array{0: string, 1: int|null, 2: string}
     */
    public static function extract(QueryException $exception): array
    {
        $errorInfo = is_array($exception->errorInfo) ? $exception->errorInfo : [];
        $sqlState = isset($errorInfo[0]) && is_string($errorInfo[0]) ? $errorInfo[0] : (string) $exception->getCode();
        $driverCode = isset($errorInfo[1]) && is_numeric($errorInfo[1]) ? (int) $errorInfo[1] : null;

        if (isset($errorInfo[2]) && is_string($errorInfo[2])) {
            return [$sqlState, $driverCode, $errorInfo[2]];
        }

        // No errorInfo: the driver's message without PDO's "SQLSTATE[...]: ...: code " prefix.
        $previous = $exception->getPrevious();
        $message = $previous instanceof PDOException ? $previous->getMessage() : '';

        return [$sqlState, $driverCode, (string) preg_replace('/\ASQLSTATE\[\w+\]: [^:]*: (?:\d+ )?/', '', $message)];
    }
}
