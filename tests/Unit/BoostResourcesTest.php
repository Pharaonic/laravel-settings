<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;

const SETTINGS_BOOST_ROOT = __DIR__.'/../../resources/boost';

test('the guideline exists and names the skill', function () {
    $guideline = (string) file_get_contents(SETTINGS_BOOST_ROOT.'/guidelines/core.blade.php');

    $this->assertStringContainsString('pharaonic/laravel-settings', $guideline);
    $this->assertStringContainsString('settings-development', $guideline);
    $this->assertSame(substr_count($guideline, '@verbatim'), substr_count($guideline, '@endverbatim'), 'Every code snippet is wrapped in @verbatim.');
});

test('the guideline renders through blade with its code intact', function () {
    // Boost renders guidelines through Blade, with the package's provider loaded.
    $rendered = Blade::render((string) file_get_contents(SETTINGS_BOOST_ROOT.'/guidelines/core.blade.php'));

    $this->assertStringNotContainsString('@verbatim', $rendered);
    $this->assertStringContainsString("settings('checkout')->setValue('minimum', 100);", $rendered);
    $this->assertStringContainsString('->fallbackTo($company)', $rendered);
    $this->assertStringContainsString('use Pharaonic\\Laravel\\Settings\\Enums\\SettingType;', $rendered);
    $this->assertSame(3, substr_count($rendered, '<code-snippet name='));
});

test('every skill has frontmatter matching its folder', function () {
    $skills = glob(SETTINGS_BOOST_ROOT.'/skills/*/SKILL.md') ?: [];
    $this->assertSame([realpath(SETTINGS_BOOST_ROOT).DIRECTORY_SEPARATOR.'skills'.DIRECTORY_SEPARATOR.'settings-development'.DIRECTORY_SEPARATOR.'SKILL.md'], array_map(function (string $path): string {
        return (string) realpath($path);
    }, $skills));

    foreach ($skills as $path) {
        $contents = str_replace("\r\n", "\n", (string) file_get_contents($path));
        $this->assertSame(1, preg_match('/\A---\n(.*?)\n---\n/s', $contents, $match), $path.' starts with YAML frontmatter.');

        $fields = [];

        foreach (explode("\n", $match[1]) as $line) {
            if (preg_match('/^([a-z]+):\s*(.+)$/', $line, $field) === 1) {
                $fields[$field[1]] = $field[2];
            }
        }

        $this->assertSame(basename(dirname($path)), $fields['name'] ?? null, 'The skill name is its folder name.');
        $this->assertNotSame('', trim($fields['description'] ?? ''), 'The skill has a description.');
    }
});

test('the boost resources ship in the package archive', function () {
    $attributes = (string) file_get_contents(__DIR__.'/../../.gitattributes');

    $this->assertStringNotContainsString('/resources', $attributes);
});
