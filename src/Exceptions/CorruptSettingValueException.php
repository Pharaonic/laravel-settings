<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Settings\Exceptions;

use Pharaonic\Laravel\Settings\Support\MessageTranslator;
use UnexpectedValueException;

/**
 * Thrown when a stored value is not the JSON the package writes, for example
 * after a direct database edit. The message never contains the stored text.
 */
final class CorruptSettingValueException extends UnexpectedValueException
{
    public function __construct(string $key, string $identifier)
    {
        parent::__construct(MessageTranslator::translate('corrupt_value', ['key' => $key, 'identifier' => $identifier]));
    }
}
