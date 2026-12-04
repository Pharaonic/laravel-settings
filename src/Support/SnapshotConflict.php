<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Settings\Support;

use Illuminate\Database\QueryException;

/**
 * Recognizes MariaDB's ER_CHECKREAD (1020, "Record has changed since last
 * read"). With innodb_snapshot_isolation, the default from MariaDB 11.6, a
 * locking read of a row another transaction changed after this transaction's
 * first read fails with it. The SQLSTATE is HY000; only Laravel 12.29 and
 * later count it as a concurrency error, matched on the exception message.
 * ConcurrencyError recognizes it too, so a value write retries it like a
 * deadlock, and that retry locks rows before reading them.
 *
 * Only the driver code is read, never QueryException::getMessage(), which
 * carries the query's bindings.
 *
 * @internal
 */
final class SnapshotConflict
{
    public static function matches(QueryException $exception): bool
    {
        [$sqlState, $driverCode] = DriverErrorExtractor::extract($exception);

        return $sqlState === 'HY000' && $driverCode === 1020;
    }
}
