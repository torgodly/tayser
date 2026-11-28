# Pest 5 Architecture Presets and API

Contents: Presets · What `laravel()` enforces · Conflicts · Expectations and modifiers ·
Observed behaviour · Other Pest 5 facts

Source: `vendor/pestphp/pest/src/ArchPresets/*.php` and `vendor/pestphp/pest-plugin-arch`.
Re-check them after a Pest major upgrade.

## Presets

Call each as `arch()->preset()-><name>();`. Presets apply to the project's PSR-4
`autoload` namespaces (a default Laravel app: `App`, `Database\Factories`, `Database\Seeders`).
`autoload-dev` namespaces under `tests/` are excluded.

| Preset | Enforces | Use in a Laravel app? |
| --- | --- | --- |
| `php()` | Not used: `dump`, `var_dump`, `print_r`, `var_export`, `print`, `echo`, `die`, `goto`, `global`, `ray`, `ds`, `trap`, `phpinfo`, `debug_backtrace`, `debug_print_backtrace`, `debug_zval_dump`, all `xdebug_*`, legacy `ereg*` and `mysql_*` | **Yes** |
| `security()` | Not used: `md5`, `sha1`, `uniqid`, `rand`, `mt_rand`, `tempnam`, `str_shuffle`, `shuffle`, `array_rand`, `eval`, `exec`, `shell_exec`, `system`, `passthru`, `create_function`, `unserialize`, `extract`, `mb_parse_str`, `dl`, `assert` | **Yes** |
| `laravel()` | See the table below | **Yes** |
| `strict()` | Every class in every user namespace: no protected methods, not abstract, `final`; every file: strict types and strict equality; `sleep`/`usleep` not used | **No** (conflicts listed below); cherry-pick strict types and strict equality |
| `relaxed()` | The opposite: no strict types, no `final` classes, no private methods | **No** |
| custom | `pest()->presets()->custom('name', fn (array $userNamespaces) => [expect(...)->..., ...])` in `tests/Pest.php`; then `arch()->preset()->name();` | For sharing a rule set across projects |

Note: the `php` preset does **not** ban `dd`; the `laravel` preset does.

### What `laravel()` enforces

| Namespace | Rule |
| --- | --- |
| `App\Traits`, `App\Concerns` | Only traits |
| `App\Enums` | Only enums (except `App\Enums\Concerns`); enums allowed nowhere else in `App` |
| `App\Features` | Classes with a `resolve` method |
| `App\Exceptions` | Classes implement `Throwable`; nothing else in `App` does |
| `App\Http\Middleware` | Classes have `handle` |
| `App\Models` | Classes extend Eloquent `Model` (except `App\Models\Scopes`), no `Model` suffix; nothing else extends `Model` |
| `App\Http\Requests` | Classes end in `Request`, extend `FormRequest`, have `rules`; nothing else extends `FormRequest` |
| `App\Console\Commands` | Classes end in `Command`, extend `Command`, have `handle`; nothing else extends `Command` |
| `App\Mail` | Classes extend `Mailable` **and implement `ShouldQueue`** |
| `App\Jobs` | Classes implement `ShouldQueue`, have `handle` |
| `App\Listeners` | Have `handle` |
| `App\Notifications` | Classes extend `Notification`; nothing else does |
| `App\Providers` | End in `ServiceProvider`, extend `ServiceProvider`, are not used by other code |
| `App\Http\Controllers` | Classes end in `Controller`; public methods only `__construct`, `__invoke`, `index`, `show`, `create`, `store`, `edit`, `update`, `destroy`, `middleware`; `Controller` suffix allowed nowhere else |
| `App\Http` | Used only inside `App\Http` and `App\Providers` |
| `App\Policies` | Classes end in `Policy` |
| `App\Attributes` | Implement `ContextualAttribute`, have `#[Attribute]` and `resolve` |
| Everywhere | Not used: `dd`, `ddd`, `dump`, `env`, `exit`, `ray` (`env()` in `config/*.php` is fine: config files are not in a namespace) |

### Conflicts to know

| Conflict | Effect | Resolution |
| --- | --- | --- |
| `strict()` vs Laravel models | `protected function casts()` and accessors are protected | Do not use `strict()` |
| `strict()` vs base controller | `abstract class Controller` fails "not abstract" | Do not use `strict()` |
| `strict()` / `toBeFinal()` vs actions | `Action::mock()` calls `Mockery::mock(static::class)`, which throws "The class … is marked final and its methods cannot be replaced" | Never require `final` on `App\Actions` |
| `laravel()` vs action-as-controller | Actions referencing `App\Http\Resources\*` or middleware classes break the `App\Http` rule | The template applies `->ignoring('App\Actions')` to the preset and re-adds the debug-helper ban as its own rule |
| `laravel()` `App\Mail` must be queued | Synchronous mailables fail | Intended: mail never blocks a request |
| `security()` bans `md5`/`sha1`/`rand`/`uniqid` | Common for cache keys and tokens | Use `hash('xxh128', …)` for keys, `random_int()`, `Str::random()`, `Str::uuid()`/`Str::ulid()` |

## Expectations available on `arch()->expect(...)`

Namespace/class targets: `toBeClasses`, `toBeEnums`, `toBeInterfaces`, `toBeTraits`,
`toBeAbstract`, `toBeFinal`, `toBeReadonly`, `toBeInvokable`, `toBeStringBackedEnums`,
`toBeIntBackedEnums`, `toExtend`, `toExtendNothing`, `toImplement`, `toImplementNothing`,
`toOnlyImplement`, `toUseTrait`, `toUseTraits`, `toHaveMethod`, `toHaveMethods`,
`toHavePublicMethods[Besides]`, `toHaveProtectedMethods[Besides]`,
`toHavePrivateMethods[Besides]`, `toHavePrefix`, `toHaveSuffix`, `toHaveAttribute`,
`toHaveConstructor`, `toHaveDestructor`, `toHaveMethodsDocumented`,
`toHavePropertiesDocumented`, `toUseStrictTypes`, `toUseStrictEquality`,
`toHaveLineCountLessThan`, `toBeCasedCorrectly`, `toHaveFileSystemPermissions`,
`toHaveSuspiciousCharacters` (needs `ext-intl`).

Dependency targets (classes, namespaces, or global function names): `toUse`,
`toOnlyUse`, `toUseNothing`, `toBeUsed`, `toBeUsedIn`, `toOnlyBeUsedIn`,
`toBeUsedInNothing`. Every expectation can be negated with `->not->`.

Modifiers: `->classes()`, `->interfaces()`, `->traits()`, `->enums()`,
`->abstractClasses()`, `->extending(Parent::class)`, `->implementing(Contract::class)`,
`->using(Trait::class)`, `->ignoring('Ns\Or\Class' | [...])`,
`->ignoringGlobalFunctions()`. Wildcards in targets: `expect('App\*\Traits')`.

## Observed behaviour

| Behaviour | Result |
| --- | --- |
| Rule on a namespace with no classes yet | Passes (guards future code) |
| `->not->toUse('request')` / `->not->toUse(['fake'])` | Global function calls are detected |
| `->not->toUse('Illuminate\Support\Facades\DB')` | Facade imports are detected |
| `expect(VendorTrait::class)->toOnlyBeUsedIn('App\Actions')` | Detects use in any user namespace, with file and line |
| `expect('Vendor\Namespace')->...` as the **target** | Vendor code is not scanned: the rule passes vacuously. Target only first-party namespaces |
| `toUseTrait()` | Finds traits used by the class, its parents, and one level of nested traits |
| `toHaveLineCountLessThan(301)` | Strict "less than": 301 means ≤ 300 lines (physical lines, including docblocks) |
| Run time of the 18-rule template | ~70 ms |

## Other relevant Pest 5 facts

- `arch()` adds `->group('arch')`: run with `vendor/bin/pest --group=arch`.
- `toHaveSuspiciousCharacters()` runs `Spoofchecker::isSuspicious()` on the whole file.
  A PHP file with one Arabic string literal is flagged (mixed scripts). Use it
  only where no non-Latin literals belong, e.g. `App\Http\Controllers`; keep user-facing
  text in translation files.
- Failure output names the file and line, e.g.
  `Expecting 'app/Providers/AppServiceProvider.php' to use strict types.`
