<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Settings\Support;

use Illuminate\Database\QueryException;

/**
 * Recognizes a row refused by a unique index, on every supported driver and
 * Laravel line (UniqueConstraintViolationException only exists from 10.x).
 *
 * Only the driver's own error (SQLSTATE, driver code, driver text) is read,
 * never QueryException::getMessage(): Laravel appends the SQL and its
 * bindings there, so a stored key or value could imitate any error text.
 *
 * @internal
 */
final class UniqueViolation
{
    public static function matches(QueryException $exception): bool
    {
        [$sqlState, $driverCode, $driverMessage] = DriverErrorExtractor::extract($exception);

        // PostgreSQL: unique_violation.
        if ($sqlState === '23505') {
            return true;
        }

        if ($sqlState !== '23000') {
            return false;
        }

        // MySQL and MariaDB: ER_DUP_ENTRY, ER_DUP_ENTRY_WITH_KEY_NAME.
        // SQL Server: duplicate key in a unique index or constraint.
        if (in_array($driverCode, [1062, 1586, 2601, 2627], true)) {
            return true;
        }

        // SQLite: SQLITE_CONSTRAINT (19, or SQLITE_CONSTRAINT_UNIQUE 2067 with
        // extended codes) covers every constraint, so its own text decides.
        return in_array($driverCode, [19, 2067], true)
            && str_starts_with($driverMessage, 'UNIQUE constraint failed: ');
    }
}
