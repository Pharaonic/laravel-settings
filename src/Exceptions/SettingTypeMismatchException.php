<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Settings\Exceptions;

use InvalidArgumentException;
use Pharaonic\Laravel\Settings\Support\MessageTranslator;

/**
 * Thrown when a value does not match a setting's type or nullability, or a
 * write tries to change them without retypeValue(). The message names the
 * key, the scope and the types, never the value itself.
 */
final class SettingTypeMismatchException extends InvalidArgumentException
{
    public static function value(string $key, string $identifier, string $type, string $given, string $policy): self
    {
        return new self(MessageTranslator::translate('type_mismatch', [
            'key' => $key,
            'identifier' => $identifier,
            'type' => $type,
            'given' => $given,
            'policy' => $policy,
        ]));
    }

    public static function null(string $key, string $identifier): self
    {
        return new self(MessageTranslator::translate('not_nullable', ['key' => $key, 'identifier' => $identifier]));
    }

    public static function immutable(string $key, string $identifier, string $attribute, string $stored, string $given): self
    {
        return new self(MessageTranslator::translate('metadata_immutable', [
            'key' => $key,
            'identifier' => $identifier,
            'attribute' => MessageTranslator::attribute($attribute),
            'stored' => $stored,
            'given' => $given,
        ]));
    }
}
