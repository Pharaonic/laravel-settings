<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Settings\Exceptions;

use InvalidArgumentException;
use Pharaonic\Laravel\Settings\Support\MessageTranslator;

/**
 * Thrown when a value cannot be stored. The message names the key, the scope
 * and the type, never the value itself.
 */
final class UnsupportedSettingValueException extends InvalidArgumentException
{
    public function __construct(string $key, string $identifier, string $type)
    {
        parent::__construct(MessageTranslator::translate('unsupported_value', [
            'key' => $key,
            'identifier' => $identifier,
            'type' => $type,
        ]));
    }
}
