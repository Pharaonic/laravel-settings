<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Settings\Tests\Feature;

use Illuminate\Container\Container;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Artisan;
use Pharaonic\Laravel\Settings\Exceptions\SettingTypeMismatchException;
use Pharaonic\Laravel\Settings\Support\MessageTranslator;
use Pharaonic\Laravel\Settings\Tests\TestCase;

final class LocalizationTest extends TestCase
{
    private function mismatch(string $key = 'theme'): string
    {
        settings()->setValue($key, 'dark');

        try {
            settings()->setValue($key, 5);
        } catch (SettingTypeMismatchException $exception) {
            return $exception->getMessage();
        }

        $this->fail('No SettingTypeMismatchException was thrown.');
    }

    public function test_messages_are_english_by_default(): void
    {
        $this->assertSame(
            'The setting [theme] of the [__global__] scope is of type [string] and cannot store a value of type [int] under the [strict] casting policy.',
            $this->mismatch()
        );
    }

    public function test_messages_follow_the_current_locale(): void
    {
        App::setLocale('ar');

        $this->assertSame(
            'الإعداد [theme] في النطاق [__global__] من النوع [string] ولا يمكنه تخزين قيمة من النوع [int] وفق سياسة التحويل [strict].',
            $this->mismatch()
        );
    }

    public function test_the_locale_is_read_for_every_message(): void
    {
        App::setLocale('ar');
        $arabic = MessageTranslator::translate('retype_unstored');
        App::setLocale('en');

        $this->assertSame('لا يمكن تغيير نوع إعداد إلا إذا كان مخزّنًا.', $arabic);
        $this->assertSame('Only a stored setting can be retyped.', MessageTranslator::translate('retype_unstored'));
    }

    public function test_the_application_can_override_a_message(): void
    {
        $this->app['translator']->addLines(['messages.type_mismatch' => 'Wrong type for :key.'], 'en', 'settings');

        $this->assertSame('Wrong type for theme.', $this->mismatch());
    }

    public function test_placeholders_inside_values_are_left_alone(): void
    {
        $this->assertStringContainsString('[a:type:identifier]', $this->mismatch('a:type:identifier'));
    }

    public function test_attribute_names_and_flags_are_translated(): void
    {
        settings()->setValue('theme', 'dark');
        App::setLocale('ar');

        try {
            settings()->setValue('theme', 'light', 'integer');
            $this->fail('No SettingTypeMismatchException was thrown.');
        } catch (SettingTypeMismatchException $exception) {
            $this->assertStringContainsString('له النوع [string]', $exception->getMessage());
        }
    }

    public function test_artisan_output_follows_the_locale(): void
    {
        App::setLocale('ar');

        Artisan::call('settings:migrate-legacy');

        $this->assertStringContainsString('الجدول [settings] يستخدم بالفعل مخطط pharaonic/laravel-settings 2', Artisan::output());
    }

    public function test_english_is_used_without_the_package_translations(): void
    {
        $base = Container::getInstance();
        Container::setInstance(new Container);

        try {
            $this->assertSame('The setting key [x] must be 1 to 191 characters without empty dot segments.', MessageTranslator::translate('invalid_key', ['key' => 'x', 'max' => 191]));
        } finally {
            Container::setInstance($base);
        }
    }

    public function test_english_and_arabic_have_the_same_keys_and_placeholders(): void
    {
        $english = self::flatten(require __DIR__.'/../../resources/lang/en/messages.php');
        $arabic = self::flatten(require __DIR__.'/../../resources/lang/ar/messages.php');

        $this->assertSame(array_keys($english), array_keys($arabic));

        foreach ($english as $key => $line) {
            $this->assertSame(self::placeholders($line), self::placeholders($arabic[$key]), $key);
        }
    }

    /**
     * @param  array<string, mixed>  $lines
     * @return array<string, string>
     */
    private static function flatten(array $lines, string $prefix = ''): array
    {
        $flat = [];

        foreach ($lines as $key => $line) {
            if (is_array($line)) {
                $flat += self::flatten($line, $prefix.$key.'.');
            } else {
                $flat[$prefix.$key] = (string) $line;
            }
        }

        return $flat;
    }

    /**
     * @return list<string>
     */
    private static function placeholders(string $line): array
    {
        preg_match_all('/:[a-z]+/', $line, $matches);
        $names = array_values(array_unique($matches[0]));
        sort($names);

        return $names;
    }
}
