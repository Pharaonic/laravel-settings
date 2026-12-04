---
name: settings-development
description: Store and read typed application settings with pharaonic/laravel-settings - global, named and per-model scopes, explicit fallback chains, definitions with defaults and validation, retyping, caching and the 1.x migration command. Use when code reads or writes settings, adds HasSettings to a model, or edits config/pharaonic/settings.php.
---

# Laravel Settings development

`pharaonic/laravel-settings` stores settings in one table through the Eloquent model `Pharaonic\Laravel\Settings\Models\Setting`. Every row has a scope (`identifier`), an exact `key`, a `type`, a `nullable` flag and a JSON `value`.

## Setup

```bash
composer require pharaonic/laravel-settings
php artisan migrate                                     # creates the settings table
php artisan vendor:publish --tag=settings-config        # config/pharaonic/settings.php
php artisan vendor:publish --tag=settings-translations  # optional: English and Arabic messages
```

An application upgrading from the 1.x table converts it with `php artisan settings:migrate-legacy` (a dry run until `--apply`), not with `migrate`.

## Scopes

| Scope | Call | Stored identifier |
| --- | --- | --- |
| Global | `settings()`, `settings(null)`, `Setting::for()` | `__global__` (`Setting::GLOBAL`) |
| Named | `settings('checkout')` | `checkout` |
| Model | `settings($company)` or `$company->settings()` | `{morph class}:{key}` |

- A model must be saved and have a string or integer key, else `InvalidIdentifierException`. Changing a morph map alias changes the identifier, so the stored settings are no longer found.
- An identifier is not a permission: never build one from request input without an authorization check.

## Value methods (SettingBuilder)

All need a plain `for()` scope (optionally `fallbackTo()` and `orderBy()`); anything else throws `UnscopedSettingQueryException`.

```php
settings()->getValue('key', $default);    // first scope of the chain storing it; else default (closure is called), else definition default, else null
settings()->getOwnValue('key');           // the for() scope only
settings()->hasValue('key');              // stored somewhere in the chain; defaults do not count
settings()->hasOwnValue('key');
settings()->allValues();                  // flat, sorted by key, earliest scope wins
settings()->allOwnValues();
settings()->explainValue('key');          // key, found, value, source, inherited, is_default, type, nullable
settings()->setValue('key', $value, $type = null, $nullable = null); // returns the saved Setting
settings()->setMany(['a' => 1, 'b' => 2]); // one transaction; integer keys are refused
settings()->forgetValue('key');           // true when a row was deleted
settings()->retypeValue('key', SettingType::INTEGER, $nullable = null);
settings($branch)->fallbackTo($company)->fallbackToGlobal()->getValue('theme', 'light');
settings()->getIdentifier();              // the for() identifier
settings()->getFallbackChain();           // identifiers in read order
```

`HasSettings` (`Pharaonic\Laravel\Settings\Concerns\HasSettings`) adds `settings()`, `getSetting()`, `setSetting()`, `hasSetting()`, `forgetSetting()` and `allSettings()` to a model. `settings()` is not a relation: `with('settings')`, `whereHas('settings')` and `$model->settings` throw. Deleting a model keeps its settings unless `models.purge_on_force_delete` is `true` (permanent deletes only; mass deletes fire no events).

## Types

- `SettingType` cases: `STRING`, `INTEGER`, `FLOAT`, `BOOLEAN`, `ARRAY`. Every method that takes a type also accepts its value (`'integer'`). `$setting->type` is the case, or `null` for an untyped first `null`.
- A new setting takes its type from the `$type` argument, then its definition, then its first value. Later writes must match: `'21'` into an integer setting throws `SettingTypeMismatchException` under the default `strict` policy. The `safe` policy (`types.casting`, or `casting` in a definition) converts only unambiguous cases such as `"20"` to `20`.
- A setting created with a non-null value is not nullable; pass `nullable: true` to allow `null`. A stored `null` is a value: it stops a fallback chain and wins over defaults.
- Objects, closures, resources, `INF`, `NAN` and invalid UTF-8 throw `UnsupportedSettingValueException`. JSON objects come back as arrays.
- Keys and identifiers are 1 to 191 characters; dotted keys are exact strings, never nested arrays.

## Definitions

```php
// config/pharaonic/settings.php
'definitions' => [
    'checkout.minimum_order' => [
        'type' => 'float',          // required
        'nullable' => false,
        'default' => 0.0,           // returned when no scope stores the key, never written
        'casting' => 'safe',        // strict or safe
        'rules' => ['min:0'],       // Laravel validation rules
    ],
],
```

Use literal dotted keys and no closures or objects (`config:cache`). Rule failures throw `ValidationException` under the `value` key. A stored row that contradicts its definition throws `SettingDefinitionException`; fix it with `retypeValue()`. `encrypted` and unknown options are refused.

## Eloquent

`Setting::for($scope)->where('type', 'integer')->get()` and the rest of Eloquent work unchanged. A native `save()` or `Setting::create()` follows the same type, definition and cache rules as `setValue()`; a model made through a scoped builder belongs to that scope. Query-builder updates, `DB::table()` and raw SQL bypass all of it.

## Caching and transactions

- `cache.enabled`, `cache.store`, `cache.ttl` (seconds, `null` until the next write). Each scope is cached separately and forgotten after a write to it commits; inside a transaction reads go to the database.
- Inside your own `DB::transaction()`, settings writes commit or roll back with it only when the settings use the same connection (`connection` config).
- A value write that opens its own transaction retries deadlocks, lock timeouts and MariaDB's error 1020 up to five times. Inside your transaction the error reaches you: retry your transaction yourself.

## Pitfalls

- Do not call `settings()->where(...)->getValue()`: value methods refuse extra constraints.
- Do not expect automatic parent or global fallback; add `fallbackTo()` / `fallbackToGlobal()`.
- Do not pass `'21'` for an integer setting under the strict policy, and do not change a type with `setValue()`.
- The helper `settings()` is only defined when no other `settings()` function exists; `Setting::for()` always works.

## Testing

- Run the package migration (`RefreshDatabase` or `migrate`) so the settings table exists.
- Assert values through the package: `$this->assertSame(100, settings('checkout')->getValue('minimum'))`.
- Set `SETTINGS_CACHE=false`, or use the `array` cache store, to keep tests independent of a shared cache.
