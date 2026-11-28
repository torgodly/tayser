# Pest Browser Tests for Critical Journeys

Contents: Facts · Setup · What belongs in a browser test · Journey template · Useful API ·
CI job

## Facts (pest-plugin-browser 5.x)

| Fact | Value |
| --- | --- |
| Package | `pestphp/pest-plugin-browser` (first-party, part of Pest since v4) |
| Version for Pest 5 | `v5.2.0` (2026-10-29); requires `php ^8.4`, `ext-sockets`, `pestphp/pest ^5.2.1` |
| Browser engine | Playwright (npm `playwright`; the plugin's own `package.json` pins `^1.63`) plus browser binaries |
| Installed? | Check `composer show pestphp/pest-plugin-browser`. Not part of a default Laravel app: an owner proposal proposes it (one Composer and one npm dev dependency, a CI job) when the first critical journey appears |
| Server | Runs your Laravel app **in-process** (`Pest\Browser\Drivers\LaravelHttpServer`, on amphp). Requests are handled by the test's own application instance, so factories, `RefreshDatabase`, fakes, and auth helpers apply |
| Also available | `assertNoAccessibilityIssues()` (axe-core), locale/time zone/device emulation, dark mode, screenshots, Playwright traces |

## Setup (after the owner approves the an owner proposal proposal)

This is an intentional difference from Boost's `testing-best-practices`, which says not to
mention the browser plugin unless asked: the kit requires an E2E test per critical
journey, and an owner proposal asks the owner once.

```bash
composer require pestphp/pest-plugin-browser --dev
npm install --save-dev playwright@latest
npx playwright install chromium
```

1. `.gitignore`: add `tests/Browser/Screenshots` and `tests/Browser/Traces`.
2. `phpunit.xml`: add a suite so browser tests can run on their own:
   `<testsuite name="Browser"><directory>tests/Browser</directory></testsuite>`.
3. `tests/Pest.php`: bind the Laravel test case to the browser folder too:
   `pest()->extend(TestCase::class)->use(LazilyRefreshDatabase::class)->in('Feature', 'Browser');`
4. Optional defaults in `tests/Pest.php`: `pest()->browser()->timeout(10000);` (ms,
   default 5000).

## What belongs in a browser test

| Yes | No (use a feature or component test) |
| --- | --- |
| A critical journey from the journey register (`docs/quality.md`, see `testing-strategy`) | Validation matrices, permission matrices |
| The journey's single most important failure path | Every edge case of a form |
| Smoke check: key pages load with no JS errors or console output | Pure rendering of one component |
| Accessibility gate on journey pages | Business calculations |
| RTL/locale switch for multilingual products | Anything a `$this->get()` test can prove |

## Journey template

```php
<?php

declare(strict_types=1);

use App\Models\Product;
use App\Models\User;

it('lets a customer place an order', function () {
    $customer = User::factory()->create();
    Product::factory()->create(['name' => 'Coffee']);
    $this->actingAs($customer);

    $page = visit(route('products.index'))->withLocale('ar');

    $page->assertNoSmoke()
        ->assertAttribute('html', 'dir', 'rtl')
        ->click('Coffee')
        ->click(__('orders.add_to_cart'))
        ->click(__('orders.checkout'))
        ->assertSee(__('orders.placed'))
        ->assertNoAccessibilityIssues();

    $this->assertDatabaseHas('orders', ['user_id' => $customer->id]);
});
```

Rules:
- Locate elements the way a user does: visible text, label, or role. In a translated UI
  use the translation helper (`__('key')`) so copy edits do not break tests (it resolves
  in the test process's locale; call `app()->setLocale('ar')` first if needed). Use a
  `data-test` hook (`click('@checkout')`) only for elements without stable accessible
  text, and fix the missing accessible name first if it is an icon button.
- Assert outcomes on the page **and** in the database or fakes.
- Start each journey from the state it needs (factories + `actingAs`) instead of clicking
  through sign-in, except in the sign-in journey itself.
- Never use fixed waits. Interactions and assertions auto-wait up to the timeout.
- Smoke-check many pages at once: `visit(['/', '/about'])->assertNoSmoke();`

## Useful API (from the plugin docs and source)

| Need | Call |
| --- | --- |
| Visit / navigate | `visit($url)`, `visit([$a, $b])`, `$page->navigate('/path')` |
| Device, theme, locale | `->on()->mobile()`, `->on()->iPhone14Pro()`, `->inDarkMode()`, `->withLocale('ar')`, `->withTimezone('Asia/Riyadh')` |
| Interact | `click`, `fill`/`type`, `typeSlowly`, `select`, `check`, `uncheck`, `radio`, `attach`, `press`, `pressAndWaitFor`, `keys`, `hover`, `drag`, `submit` |
| Assert content | `assertSee`, `assertDontSee`, `assertSeeIn`, `assertTitle`, `assertCount`, `assertVisible`, `assertMissing`, `assertEnabled`, `assertDisabled`, `assertValue`, `assertAttribute`, `assertAriaAttribute` |
| Assert URL | `assertUrlIs`, `assertPathIs`, `assertQueryStringHas` |
| Assert health | `assertNoSmoke()` (no console logs or JS errors), `assertNoJavaScriptErrors()`, `assertNoConsoleLogs()`, `assertNoAccessibilityIssues($level = 1)` (0 critical … 3 minor) |
| Viewport and capture (design visual loop) | `->resize($width, $height)`, `->screenshot(fullPage: true, filename: 'orders-index-375')` |
| Visual | `assertScreenshotMatches()`; use sparingly, it is brittle across fonts and OSes |
| Debug | `--debug` (headed, pauses on failure), `--headed`, `$page->debug()`, `$page->screenshot()`, `--trace` |

## CI job

```yaml
browser:
  runs-on: ubuntu-latest
  steps:
    - uses: actions/checkout@v4
    - uses: shivammathur/setup-php@v2
      with: { php-version: '8.4', tools: 'composer:v2', coverage: none, extensions: sockets }
    - uses: actions/setup-node@v4
      with: { node-version: '22' }
    - run: composer setup   # or the project's install, migrate, and asset-build steps
    - run: npx playwright install --with-deps chromium
    - run: ./vendor/bin/pest --ci --parallel --testsuite=Browser --trace
    - uses: actions/upload-artifact@v4
      if: failure()
      with:
        name: browser-tests
        path: |
          tests/Browser/Screenshots
          tests/Browser/Traces
```

Pin the actions to commit SHAs the way the project's existing workflow does. Open a
downloaded trace at https://trace.playwright.dev.
