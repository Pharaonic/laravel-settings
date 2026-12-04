<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Settings\Support;

use Illuminate\Support\Facades\Config;
use Pharaonic\Laravel\Settings\Enums\CastingPolicy;
use Pharaonic\Laravel\Settings\Enums\SettingType;
use Pharaonic\Laravel\Settings\Exceptions\SettingDefinitionException;
use Pharaonic\Laravel\Settings\Exceptions\SettingTypeMismatchException;

/**
 * One entry of pharaonic.settings.definitions: the type, nullability,
 * default, casting policy and validation rules of a key in every scope.
 *
 * @internal
 */
final class Definition
{
    /**
     * @param  array<array-key, mixed>|string  $rules
     */
    private function __construct(
        public string $key,
        public SettingType $type,
        public bool $nullable,
        public bool $hasDefault,
        public mixed $default,
        public ?CastingPolicy $casting,
        public array|string $rules,
    ) {}

    /**
     * The definition of the key, or null when it has none.
     *
     * @throws SettingDefinitionException
     */
    public static function find(string $key): ?self
    {
        $definitions = Config::get('pharaonic.settings.definitions');

        if (! is_array($definitions) || ! array_key_exists($key, $definitions)) {
            return null;
        }

        $definition = $definitions[$key];

        if (! is_array($definition)) {
            throw SettingDefinitionException::invalid($key, MessageTranslator::translate('definition_not_array'));
        }

        $type = $definition['type'] ?? null;
        $type = $type instanceof SettingType ? $type : (is_string($type) ? SettingType::tryFrom($type) : null);

        if ($type === null) {
            throw SettingDefinitionException::invalid($key, MessageTranslator::translate('definition_type', ['types' => implode(', ', array_column(SettingType::cases(), 'value'))]));
        }

        $nullable = $definition['nullable'] ?? false;

        if (! is_bool($nullable)) {
            throw SettingDefinitionException::invalid($key, MessageTranslator::translate('definition_nullable'));
        }

        $casting = $definition['casting'] ?? null;

        if ($casting !== null) {
            $casting = $casting instanceof CastingPolicy ? $casting : (is_string($casting) ? CastingPolicy::tryFrom($casting) : null);

            if ($casting === null) {
                throw SettingDefinitionException::invalid($key, MessageTranslator::translate('definition_casting'));
            }
        }

        $rules = $definition['rules'] ?? [];

        if (! is_array($rules) && ! is_string($rules)) {
            throw SettingDefinitionException::invalid($key, MessageTranslator::translate('definition_rules'));
        }

        // Fail closed: storing the value as plaintext would break the promise.
        if (($definition['encrypted'] ?? false) !== false) {
            throw SettingDefinitionException::invalid($key, MessageTranslator::translate('definition_encrypted'));
        }

        $unknown = array_diff(array_keys($definition), ['type', 'nullable', 'default', 'casting', 'rules', 'encrypted']);

        if ($unknown !== []) {
            throw SettingDefinitionException::invalid($key, MessageTranslator::translate('definition_unknown_option', ['options' => implode(', ', $unknown)]));
        }

        $hasDefault = array_key_exists('default', $definition);
        $default = $definition['default'] ?? null;

        if ($hasDefault) {
            if ($default === null && ! $nullable) {
                throw SettingDefinitionException::invalid($key, MessageTranslator::translate('definition_null_default'));
            }

            if ($default !== null) {
                try {
                    $default = TypeNormalizer::normalize($default, $type, CastingPolicy::STRICT, $key, 'definition');
                } catch (SettingTypeMismatchException) {
                    throw SettingDefinitionException::invalid($key, MessageTranslator::translate('definition_default_type', ['type' => $type->value]));
                }
            }
        }

        return new self($key, $type, $nullable, $hasDefault, $default, $casting, $rules);
    }

    /**
     * The casting policy of a key: its definition's, then the configured one.
     */
    public static function policy(?self $definition): CastingPolicy
    {
        if ($definition !== null && $definition->casting !== null) {
            return $definition->casting;
        }

        $policy = Config::get('pharaonic.settings.types.casting', 'strict');
        $policy = $policy instanceof CastingPolicy ? $policy : (is_string($policy) ? CastingPolicy::tryFrom($policy) : null);

        if ($policy === null) {
            throw new SettingDefinitionException(MessageTranslator::translate('casting_option'));
        }

        return $policy;
    }
}
