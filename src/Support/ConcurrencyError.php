<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Settings\Support;

use Illuminate\Database\QueryException;
use PDOException;

/**
 * Recognizes the errors after which a whole transaction may run again: a
 * deadlock or serialization failure, a lock wait timeout, a busy or locked
 * SQLite database, and MariaDB's snapshot conflict (1020, see
 * SnapshotConflict).
 *
 * Only the driver's error is read, never QueryException::getMessage(), which
 * carries the query's bindings: Laravel's own concurrency detection matches
 * that message, so a stored key or value could imitate a deadlock there.
 *
 * @internal
 */
final class ConcurrencyError
{
    /**
     * The query exception behind the error: the error itself, or the one
     * Laravel's DeadlockException wraps when a nested transaction fails.
     */
    public static function query(PDOException $exception): ?QueryException
    {
        if ($exception instanceof QueryException) {
            return $exception;
        }

        $previous = $exception->getPrevious();

        return $previous instanceof QueryException ? $previous : null;
    }

    public static function matches(QueryException $exception): bool
    {
        [$sqlState, $driverCode] = DriverErrorExtractor::extract($exception);

        // MySQL, MariaDB and SQL Server deadlocks; PostgreSQL serialization
        // failures (40001) and deadlocks (40P01).
        if ($sqlState === '40001' || $sqlState === '40P01') {
            return true;
        }

        if ($sqlState !== 'HY000' || $driverCode === null) {
            return false;
        }

        // MySQL and MariaDB: ER_LOCK_WAIT_TIMEOUT, ER_CHECKREAD.
        if ($driverCode === 1205 || $driverCode === 1020) {
            return true;
        }

        // SQLite: SQLITE_BUSY and SQLITE_LOCKED, with their extended codes.
        return $driverCode < 1000 && in_array($driverCode & 0xFF, [5, 6], true);
    }
}
