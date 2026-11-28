# Architecture Rules: install, rationale, adaptation

The rules live in [../templates/ArchTest.php](../templates/ArchTest.php). an owner proposal
installs that file as `tests/Unit/ArchTest.php`; to install it by hand, copy it there.
`arch()` adds every test to the `arch` group, so `vendor/bin/pest --group=arch` runs only
these. The default Laravel `phpunit.xml` already has the `Unit` suite.

The strict-types rule fails until the prerequisite below is applied. Rules on empty namespaces (`App\Actions` before the first action) pass
and start guarding as soon as code appears. The template itself passes Pint (laravel
preset + `declare_strict_types`).

## Prerequisite: strict types

Add the Pint rule, then run `vendor/bin/pint` once (it adds `declare(strict_types=1);` to every file):

```json
{ "preset": "laravel", "rules": { "declare_strict_types": true } }
```

If the owner declines strict types, delete that one rule and note why. Never leave a failing rule.

## Rule ownership

| Rule group | Source rule |
| --- | --- |
| Presets, debug helpers, strict types, strict equality, casing | `engineering-principles` (security baseline) |
| 300-line file limit | `engineering-principles` → File size |
| 40-line method limit in `app/` (declarative list methods exempt) | `laravel-architecture` guideline |
| Actions (trait, hook allow-list, no request globals, not final, naming), models | `laravel-architecture` guideline, [../../laravel-actions/SKILL.md](../../laravel-actions/SKILL.md) |
| Controllers delegate side effects | `laravel-architecture` (controllers exist for the Precognition ADR and for API endpoints, and hold no business logic) |
| API resources extend `JsonResource`; API Form Requests carry `#[FailOnUnknownFields]` | `laravel-architecture` → JSON APIs, [../../laravel-api/SKILL.md](../../laravel-api/SKILL.md) |
| Factories | Test-data rule in [../../testing-strategy/SKILL.md](../../testing-strategy/SKILL.md) |

When a guideline rule changes, change its test in the same commit and tag the guideline
line `[enforce: arch test "<description>"]`.

## Why the `laravel` preset ignores `App\Actions`

The preset limits `App\Http` to `App\Http` and `App\Providers`, but action routes reference
resources and middleware. `ignoring()` relaxes every preset rule, so the template re-adds the
debug-helper ban and the action rules on their own.

## Adapting the template

| Situation | Change |
| --- | --- |
| A model is intentionally factory-less (pivot, read-only view model) | `->ignoring('App\Models\ThatModel')` with a reason comment |
| A new laravel-actions hook is needed (after a package upgrade) | Verify the name in `vendor/lorisleiva/laravel-actions/src` and add it to the allow-list |
| You want `final` somewhere | Fine for value objects and DTOs (`expect('App\Data')->classes()->toBeFinal()`); never on `App\Actions`, because Mockery cannot mock final classes |
| DTOs live in `app/Data` | Add `arch('DTOs end in Data')->expect('App\Data')->classes()->toHaveSuffix('Data');` |
| Domain grows into subfolders (`App\Actions\Orders\…`) | No change: namespace rules include sub-namespaces. Wildcards work for cross-cutting folders: `expect('App\*\Concerns')->toBeTraits()` |
| The file passes 300 lines | Split by concern: `tests/Unit/Arch/ActionsTest.php`, `…/GeneralTest.php` |
| A reusable rule set for several projects | `pest()->presets()->custom('kit', fn (array $namespaces) => [ /* expect(...) */ ]);` in `tests/Pest.php`, then `arch()->preset()->kit();` |

Do **not** use `arch()->preset()->strict()` in a Laravel app: it forbids protected methods
(models declare `protected function casts()`), abstract classes (the base
`App\Http\Controllers\Controller`), and requires `final` everywhere, which breaks action
mocking. The template cherry-picks its useful parts (`toUseStrictTypes()`,
`toUseStrictEquality()`). Preset contents and the expectation API:
[arch-presets.md](arch-presets.md).
