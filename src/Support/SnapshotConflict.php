<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Settings\Support;

use Illuminate\Database\QueryException;

/**
 * Recognizes MariaDB's ER_CHECKREAD (1020, "Record has changed since last
 * read"). With innodb_snapshot_isolation, the default from MariaDB 11.6, a
 * locking read of a row another transaction changed after this transaction's
 * first read fails with it. The SQLSTATE is HY000, so Laravel does not treat
 * it as a concurrency error and never retries the transaction itself.
 *
 * @internal
 */
final class SnapshotConflict
{
    public static function matches(QueryException $exception): bool
    {
        $errorInfo = is_array($exception->errorInfo) ? $exception->errorInfo : [];

        return ($errorInfo[1] ?? null) === 1020
            || str_contains($exception->getMessage(), 'Record has changed since last read');
    }
}
