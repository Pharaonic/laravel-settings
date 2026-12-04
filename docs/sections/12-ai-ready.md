## AI Ready

Laravel Settings is AI ready. It ships [Laravel Boost](https://laravel.com/docs/boost) resources, so the coding agent in your application (Claude Code, Cursor, Codex, Copilot, Gemini CLI, Junie…) knows how to use the package.

### Install

With Laravel Boost in your application, run:

```bash title="Terminal" no-line-numbers
php artisan boost:install
```

Boost finds the package's guideline and skill in `vendor/` and lists Laravel Settings among the packages to add; choose it and the agents you use. After updating the package, refresh them with:

```bash title="Terminal" no-line-numbers
php artisan boost:update
```

Requirements: Laravel 10.49 or later with Boost 1 (1.8), which installs the guideline. The skill ships too and is a Boost 2 addition: Boost 2 needs Laravel 11.45.3 or later, so on Laravel 10 your agent gets the guideline only.

### What the Agent Learns

| Resource | Loaded | Covers |
| --- | --- | --- |
| Guideline (`resources/boost/guidelines/core.blade.php`) | In every session | Scopes, typed values, explicit fallback, definitions, and the main reads and writes |
| Skill `settings-development` | When the agent works on settings | Every value method, `HasSettings`, types and casting policies, definitions, Eloquent use, caching and transactions, the legacy command, pitfalls and testing |

:::tip Keep Them Current
Add `@php artisan boost:update --ansi` to your Composer `post-update-cmd` scripts so the agent always matches the installed release.
:::
