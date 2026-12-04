<?php

declare(strict_types=1);

use Illuminate\Container\Container;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Artisan;
use Pharaonic\Laravel\Settings\Exceptions\SettingTypeMismatchException;
use Pharaonic\Laravel\Settings\Support\MessageTranslator;

function localization_mismatch(string $key = 'theme'): string
{
    settings()->setValue($key, 'dark');

    try {
        settings()->setValue($key, 5);
    } catch (SettingTypeMismatchException $exception) {
        return $exception->getMessage();
    }

    throw new RuntimeException('No SettingTypeMismatchException was thrown.');
}

/**
 * @param  array<string, mixed>  $lines
 * @return array<string, string>
 */
function localization_flatten(array $lines, string $prefix = ''): array
{
    $flat = [];

    foreach ($lines as $key => $line) {
        if (is_array($line)) {
            $flat += localization_flatten($line, $prefix.$key.'.');
        } else {
            $flat[$prefix.$key] = (string) $line;
        }
    }

    return $flat;
}

/**
 * @return list<string>
 */
function localization_placeholders(string $line): array
{
    preg_match_all('/:[a-z]+/', $line, $matches);
    $names = array_values(array_unique($matches[0]));
    sort($names);

    return $names;
}

test('messages are english by default', function () {
    $this->assertSame(
        'The setting [theme] of the [__global__] scope is of type [string] and cannot store a value of type [int] under the [strict] casting policy.',
        localization_mismatch()
    );
});

test('messages follow the current locale', function () {
    App::setLocale('ar');

    $this->assertSame(
        'الإعداد [theme] في النطاق [__global__] من النوع [string] ولا يمكنه تخزين قيمة من النوع [int] وفق سياسة التحويل [strict].',
        localization_mismatch()
    );
});

test('the locale is read for every message', function () {
    App::setLocale('ar');
    $arabic = MessageTranslator::translate('retype_unstored');
    App::setLocale('en');

    $this->assertSame('لا يمكن تغيير نوع إعداد إلا إذا كان مخزّنًا.', $arabic);
    $this->assertSame('Only a stored setting can be retyped.', MessageTranslator::translate('retype_unstored'));
});

test('the application can override a message', function () {
    $this->app['translator']->addLines(['messages.type_mismatch' => 'Wrong type for :key.'], 'en', 'settings');

    $this->assertSame('Wrong type for theme.', localization_mismatch());
});

test('placeholders inside values are left alone', function () {
    $this->assertStringContainsString('[a:type:identifier]', localization_mismatch('a:type:identifier'));
});

test('attribute names and flags are translated', function () {
    settings()->setValue('theme', 'dark');
    App::setLocale('ar');

    try {
        settings()->setValue('theme', 'light', 'integer');
        $this->fail('No SettingTypeMismatchException was thrown.');
    } catch (SettingTypeMismatchException $exception) {
        $this->assertStringContainsString('له النوع [string]', $exception->getMessage());
    }
});

test('artisan output follows the locale', function () {
    App::setLocale('ar');

    Artisan::call('settings:migrate-legacy');

    $this->assertStringContainsString('الجدول [settings] يستخدم بالفعل مخطط pharaonic/laravel-settings 2', Artisan::output());
});

test('english is used without the package translations', function () {
    $base = Container::getInstance();
    Container::setInstance(new Container);

    try {
        $this->assertSame('The setting key [x] must be 1 to 191 characters without empty dot segments.', MessageTranslator::translate('invalid_key', ['key' => 'x', 'max' => 191]));
    } finally {
        Container::setInstance($base);
    }
});

test('english and arabic have the same keys and placeholders', function () {
    $english = localization_flatten(require __DIR__.'/../../resources/lang/en/messages.php');
    $arabic = localization_flatten(require __DIR__.'/../../resources/lang/ar/messages.php');

    $this->assertSame(array_keys($english), array_keys($arabic));

    foreach ($english as $key => $line) {
        $this->assertSame(localization_placeholders($line), localization_placeholders($arabic[$key]), $key);
    }
});
