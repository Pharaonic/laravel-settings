## Eloquent Model

`Pharaonic\Laravel\Settings\Models\Setting` is a regular Eloquent model, and `Setting::query()` returns its `SettingBuilder`. Nothing Eloquent offers is changed: `get()`, `first()` and the rest return `Setting` models.

```php
use Pharaonic\Laravel\Settings\Models\Setting;

Setting::for()->get();                                  // the global rows
Setting::for('checkout')->where('type', 'integer')->get();
Setting::for($company)->orderBy('key')->pluck('key');
Setting::query()->where('identifier', Setting::GLOBAL)->count();
```

| Column | Description |
| --- | --- |
| `identifier` | The scope, never `NULL`; `__global__` for the global scope. |
| `key` | The exact key. Unique with `identifier`. |
| `type` | `string`, `integer`, `float`, `boolean`, `array`, or `NULL` for an untyped first `null`. |
| `nullable` | Whether the setting accepts `null`. |
| `value` | The JSON of the value. |

`$setting->value` returns the typed value; `$setting->getAttributes()['value']` is the stored JSON.

### Value Methods Need a Plain Scope

The value methods only run on a plain `for()` scope, optionally with `fallbackTo()` and `orderBy()`. Anything else throws `UnscopedSettingQueryException`, because the value methods would otherwise ignore it:

```php
Setting::query()->getValue('x');                       // no for(): refused
Setting::for()->where('type', 'string')->getValue('x'); // extra where(): refused
Setting::for()->where('type', 'string')->get();        // fine: plain Eloquent
```

The same goes for `limit()`, `select()`, joins, `distinct()`, eager loading, global scopes, and a query on another connection (`Setting::on(...)`).

### Saving the Model Directly

A native save follows the same rules as `setValue()`: the value is checked (or safely cast) against the type, definitions and rules apply, and the scope's cache is forgotten after the commit.

```php
$setting = Setting::for()->where('key', 'site.count')->firstOrFail();
$setting->value = 4;
$setting->save();

Setting::create(['identifier' => 'checkout', 'key' => 'minimum', 'value' => 100]);
```

### Creating Through a Scope

A model made by a scoped builder belongs to that scope. `make()`, `create()`, `firstOrNew()`, `firstOrCreate()`, `updateOrCreate()` and `forceCreate()` all store in the `for()` scope, and an `identifier` attribute that names another scope throws `InvalidIdentifierException`, even when it is set later on the model before `save()`:

```php
$company->settings()->create(['key' => 'theme', 'value' => 'dark']);  // the company scope
settings('checkout')->firstOrCreate(['key' => 'minimum'], ['value' => 100]);

settings('tenant-a')->create(['identifier' => 'tenant-b', 'key' => 'x', 'value' => 1]); // throws
```

The type and nullability of a stored row can only change through `$setting->retype($type, $nullable)` (what `retypeValue()` calls), and its identifier and key cannot change at all.

:::warning Query-builder writes bypass the package
`Setting::query()->update([...])`, `DB::table('settings')`, and raw SQL skip the type checks, definitions and cache invalidation. Scopes cached before such a write keep their old rows until the next package write to the scope, or until `cache.ttl` expires.
:::

:::info Concurrency
Writes run in a transaction under a row lock. A new key is inserted inside a savepoint; when another request inserts the same key first, the unique `(identifier, key)` index refuses the second row, and the write validates against the row that won. So two requests can never leave two rows, or flip a type. A plain `$setting->save()` validates against the state it loaded, without a lock; use `setValue()` when requests may race.

On MariaDB 11.6 and later, where `innodb_snapshot_isolation` is on by default, the losing write fails with error 1020 ("Record has changed since last read"), and the package retries it in a fresh transaction. A deadlock, a lock wait timeout or a busy SQLite database is retried the same way. A value write runs at most five times, with a short random pause before each retry. Inside your own `DB::transaction()` the package cannot restart your transaction, so the exception reaches you: a `QueryException`, or from Laravel 12.29 on Laravel's `DeadlockException`. Laravel counts error 1020 as a concurrency error from 12.29, so there `DB::transaction($callback, 3)` retries it; on earlier 12.x releases, catch it and run your transaction again.
:::
