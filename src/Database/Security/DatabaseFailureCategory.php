<?php

declare(strict_types=1);

namespace Careminate\Database\Security;

use PDOException;
use Throwable;

/** Fixed diagnostic categories; no SQL, bindings, DSN, driver message or trace. */
enum DatabaseFailureCategory: string
{
    case Connection = 'database_connection';
    case Constraint = 'database_constraint';
    case Transaction = 'database_transaction';
    case Other = 'database_other';
    case Unknown = 'unknown_failure';

    public static function classify(#[\SensitiveParameter] Throwable $failure): self
    {
        $current = $failure;
        for ($depth = 0; $depth < 8; $depth++) {
            if ($current instanceof PDOException) {
                $code = (string) $current->getCode();
                if (preg_match('/\A[0-9A-Z]{5}\z/', $code) !== 1) {
                    return self::Other;
                }

                return match (substr($code, 0, 2)) {
                    '08' => self::Connection,
                    '23' => self::Constraint,
                    '25', '40' => self::Transaction,
                    default => self::Other,
                };
            }
            $previous = $current->getPrevious();
            if ($previous === null) {
                break;
            }
            $current = $previous;
        }
        return self::Unknown;
    }
}
