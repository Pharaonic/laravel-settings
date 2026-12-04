<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Pharaonic\Laravel\Settings\Builders\SettingBuilder;
use Pharaonic\Laravel\Settings\SettingsServiceProvider;

/**
 * The paths published under the tag, with one directory separator: on
 * Windows a path built by the framework may mix / and \.
 *
 * @return list<string>
 */
function service_provider_published(string $tag): array
{
    return array_map('service_provider_path', array_values(ServiceProvider::pathsToPublish(SettingsServiceProvider::class, $tag)));
}

function service_provider_path(string $path): string
{
    return str_replace('\\', '/', $path);
}

dataset('service_provider_configTags', function () {
    return [['pharaonic'], ['laravel-settings'], ['pharaonic-config'], ['settings-config']];
});

dataset('service_provider_migrationTags', function () {
    return [['pharaonic'], ['laravel-settings'], ['pharaonic-migrations'], ['settings-migrations']];
});

dataset('service_provider_translationTags', function () {
    return [['pharaonic'], ['laravel-settings'], ['pharaonic-translations'], ['settings-translations']];
});

test('it merges the configuration under pharaonic settings', function () {
    $this->assertSame('settings', config('pharaonic.settings.table'));
    $this->assertNull(config('pharaonic.settings.connection'));
    $this->assertSame('strict', config('pharaonic.settings.types.casting'));
    $this->assertTrue(config('pharaonic.settings.cache.enabled'));
    $this->assertNull(config('pharaonic.settings.cache.ttl'));
    $this->assertFalse(config('pharaonic.settings.models.purge_on_force_delete'));
    $this->assertSame([], config('pharaonic.settings.definitions'));
});

test('it loads the migration without publishing it', function () {
    $this->assertTrue(Schema::hasTable('settings'));
    $this->assertEqualsCanonicalizing(
        ['id', 'identifier', 'key', 'type', 'nullable', 'value', 'created_at', 'updated_at'],
        Schema::getColumnListing('settings')
    );
});

test('it publishes the configuration under its tags', function (string $tag) {
    $this->assertContains(service_provider_path(config_path('pharaonic/settings.php')), service_provider_published($tag));
})->with('service_provider_configTags');

test('it publishes the migration under its tags', function (string $tag) {
    $this->assertContains(service_provider_path(database_path('migrations')), service_provider_published($tag));
})->with('service_provider_migrationTags');

test('it publishes the translations under its tags', function (string $tag) {
    $this->assertContains(service_provider_path(resource_path('lang/vendor/settings')), service_provider_published($tag));
})->with('service_provider_translationTags');

test('it loads the translations under the settings namespace', function () {
    $this->assertSame('Only a stored setting can be retyped.', trans('settings::messages.retype_unstored'));
    $this->assertSame('لا يمكن تغيير نوع إعداد إلا إذا كان مخزّنًا.', trans('settings::messages.retype_unstored', [], 'ar'));
});

test('it registers the legacy migration command', function () {
    $this->assertArrayHasKey('settings:migrate-legacy', Artisan::all());
});

test('it defines the settings helper', function () {
    $this->assertTrue(function_exists('settings'));
    $this->assertInstanceOf(SettingBuilder::class, settings());
});
