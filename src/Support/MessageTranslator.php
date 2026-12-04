<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Settings\Support;

use Illuminate\Container\Container;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Support\Arr;

/**
 * Translates the package's messages (namespace "settings", file "messages")
 * in the current locale at the moment they are needed, so nothing
 * locale-specific outlives the call. Without a translator that knows the
 * namespace, the English file is used. Placeholders are replaced in one
 * pass, so a key or scope that contains ":name" is never rewritten.
 *
 * @internal
 */
final class MessageTranslator
{
    /**
     * @param  array<string, string|int>  $replace
     */
    public static function translate(string $key, array $replace = []): string
    {
        $line = self::line($key);
        $pairs = [];

        foreach ($replace as $name => $value) {
            $pairs[':'.$name] = (string) $value;
        }

        return strtr($line, $pairs);
    }

    /**
     * "nullable" or "not nullable", translated.
     */
    public static function nullability(bool $nullable): string
    {
        return self::translate($nullable ? 'nullable' : 'not_nullable_flag');
    }

    /**
     * The translated name of a row attribute ("type" or "nullability").
     */
    public static function attribute(string $attribute): string
    {
        return in_array($attribute, ['type', 'nullability'], true)
            ? self::translate('attribute_'.$attribute)
            : $attribute;
    }

    private static function line(string $key): string
    {
        $id = 'settings::messages.'.$key;
        $container = Container::getInstance();

        if ($container->bound('translator')) {
            $translator = $container->make('translator');

            if ($translator instanceof Translator) {
                $line = $translator->get($id);

                if (is_string($line) && $line !== $id) {
                    return $line;
                }
            }
        }

        $lines = require __DIR__.'/../../resources/lang/en/messages.php';
        $line = is_array($lines) ? Arr::get($lines, $key) : null;

        return is_string($line) ? $line : $key;
    }
}
