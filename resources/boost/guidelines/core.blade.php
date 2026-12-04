## Laravel Settings (pharaonic/laravel-settings)

Typed, scoped application settings stored through the Eloquent model `Pharaonic\Laravel\Settings\Models\Setting`: the global scope, named scopes such as `checkout`, and any saved model. The `settings-development` skill holds the full API, definitions, caching and the legacy command; it is a Boost 2 addition, and Boost 1, the release for Laravel 10, installs this guideline only.

### Conventions

- Get a scope with the `settings($scope)` helper or `Setting::for($scope)`: no argument (or `null`) is the global scope, a string is a named scope, a saved model is that model's scope. Models get `settings()`, `getSetting()`, `setSetting()` and friends from the `Pharaonic\Laravel\Settings\Concerns\HasSettings` trait; `settings()` is a method, not a relation.
- A setting keeps the type of its first value (`Pharaonic\Laravel\Settings\Enums\SettingType`). A write of another type throws `SettingTypeMismatchException`; change the type on purpose with `retypeValue()`.
- Reads only see their own scope. Add fallbacks explicitly with `fallbackTo()` and `fallbackToGlobal()`; a stored `null` stops the chain.
- Writes go to the database right away; never wait for `save()`. Value methods refuse `where()`, `limit()` and other constraints (`UnscopedSettingQueryException`).
- Fix the type, default and validation rules of important keys under `definitions` in `config/pharaonic/settings.php`, as literal keys and without closures (`config:cache`).
- Query-builder updates and raw SQL bypass types, definitions and the cache; write through the package.

### Main features

@verbatim
<code-snippet name="Write and read typed settings in each scope" lang="php">
settings()->setValue('site.name', 'Pharaonic');          // global, string
settings('checkout')->setValue('minimum', 100);          // named scope, integer
$company->setSetting('timezone', 'Africa/Cairo');        // model scope (HasSettings)

settings()->getValue('site.name');                       // 'Pharaonic'
settings('checkout')->getValue('maximum', 500);          // 500: not stored
settings()->setMany(['a' => 1, 'b' => true]);            // one transaction
settings()->forgetValue('site.name');                    // true when a row was deleted
</code-snippet>
@endverbatim

@verbatim
<code-snippet name="Explicit fallback chain" lang="php">
$theme = settings($branch)
    ->fallbackTo($company)
    ->fallbackToGlobal()
    ->getValue('theme', 'light');                        // branch, company, global, default
</code-snippet>
@endverbatim

@verbatim
<code-snippet name="Change a stored type" lang="php">
use Pharaonic\Laravel\Settings\Enums\SettingType;

settings()->retypeValue('limit', SettingType::INTEGER);  // converts "20" to 20, or throws
</code-snippet>
@endverbatim
