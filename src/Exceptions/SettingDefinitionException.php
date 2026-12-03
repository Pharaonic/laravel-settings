<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Settings\Exceptions;

use LogicException;
use Pharaonic\Laravel\Settings\Support\MessageTranslator;

/**
 * Thrown for an invalid entry in pharaonic.settings.definitions, or a stored
 * row whose type or nullability contradicts its key's definition.
 */
final class SettingDefinitionException extends LogicException
{
    public static function invalid(string $key, string $reason): self
    {
        return new self(MessageTranslator::translate('definition_invalid', ['key' => $key, 'reason' => $reason]));
    }

    public static function conflict(string $key, string $identifier, string $attribute, string $stored, string $defined): self
    {
        return new self(MessageTranslator::translate('definition_conflict', [
            'key' => $key,
            'identifier' => $identifier,
            'attribute' => MessageTranslator::attribute($attribute),
            'stored' => $stored,
            'defined' => $defined,
        ]));
    }
}
