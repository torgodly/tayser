# Backend i18n wiring for Laravel + Inertia

Contents: [Files](#files) · [Locale enum](#locale-enum) · [Negotiation middleware](#negotiation-middleware) ·
[Translations to the frontend](#translations-to-the-frontend) · [Root element](#root-element-lang-and-dir) ·
[Switching locale](#switching-locale) · [Server-rendered text](#server-rendered-text) ·
[Tests](#tests) · [Setup checklist](#setup-checklist)

Added by the Laravel pack. The principles are in `backend-architecture` (*Backend i18n*). The
React side (i18next instance, direction provider, formatters) is in the frontend pack's
[i18n reference](../../react-components/references/i18n-rtl.md). The shared-prop contract
between them is `locale`, `dir`, `translations`.

## Files

```
app/Enums/Locale.php                     supported locales: one source of truth
app/Http/Middleware/SetLocale.php        per-request negotiation
app/Actions/I18n/LoadFrontendTranslations.php
app/Actions/I18n/SwitchLocale.php
lang/{ar,en}/*.php                       server-rendered text: validation, mail, notifications, flash
lang/frontend/{ar,en}/{namespace}.json   UI copy rendered by React (i18next format)
```

Framework strings (validation, auth, pagination, passwords) for non-English locales come
from `laravel-lang/lang`, a dev dependency approved through `package-first`:
`php artisan lang:add ar`, later `php artisan lang:update`. You own the published files.

## Locale enum

```php
enum Locale: string
{
    case Arabic = 'ar';
    case English = 'en';

    public function direction(): string
    {
        return match ($this) {
            self::Arabic => 'rtl',
            self::English => 'ltr',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Arabic => 'العربية', // each locale's own name: not translated
            self::English => 'English',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
```

`config('app.locale')` (`APP_LOCALE`) must be one of the cases. Store the user's choice in a
nullable `users.locale` column, and implement `HasLocalePreference` on `User`
(`preferredLocale(): string`). Mail and notifications to that user, including queued ones, then
use it automatically.

## Negotiation middleware

```php
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = Locale::tryFrom((string) $request->user()?->locale)
            ?? Locale::tryFrom((string) $request->session()->get('locale'))
            ?? Locale::tryFrom((string) $request->getPreferredLanguage(Locale::values()))
            ?? Locale::from(config('app.locale'));

        App::setLocale($locale->value); // Carbon follows via its Laravel service provider

        return $next($request);
    }
}
```

Register it in `bootstrap/app.php` **before** the Inertia middleware, so shared props see the locale:

```php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->web(append: [
        SetLocale::class,
        HandleInertiaRequests::class,
        AddLinkHeadersForPreloadedAssets::class,
    ]);
})
```

Use no URL prefixes (`/ar/...`) unless public pages need indexable per-locale URLs. Decide
that in an ADR.

## Translations to the frontend

```php
/** Loads every frontend translation namespace for one locale. */
class LoadFrontendTranslations
{
    use AsAction;

    /** @return array<string, array<string, mixed>> */
    public function handle(Locale $locale): array
    {
        return collect(File::files(lang_path("frontend/{$locale->value}")))
            ->mapWithKeys(fn (SplFileInfo $file): array => [
                $file->getFilenameWithoutExtension() => File::json($file->getPathname()),
            ])
            ->all();
    }
}

// HandleInertiaRequests
public function share(Request $request): array
{
    $locale = Locale::from(app()->getLocale());

    return [
        ...parent::share($request),
        'locale' => $locale->value,
        'dir' => $locale->direction(),
        'translations' => Inertia::once(fn () => LoadFrontendTranslations::run($locale))
            ->as("translations.{$locale->value}"), // a new locale gets a new once-key
    ];
}
```

The once prop is resolved on full page loads only. Later Inertia visits reuse the client's
copy. Add caching only if profiling shows a cost (`performance-ux`: measure first). Text that
PHP renders (validation errors, flash messages) arrives already translated. The frontend never
re-translates it.

## Root element: lang and dir

```blade
@php($locale = \App\Enums\Locale::from(app()->getLocale()))
<html lang="{{ $locale->value }}" dir="{{ $locale->direction() }}">
```

SSR and the first client render then agree. CSS uses logical properties, so `dir` flips the layout.

## Switching locale

```php
/** Stores a user's locale preference. */
class SwitchLocale
{
    use AsAction;

    public function handle(?User $user, Locale $locale): void
    {
        $user?->forceFill(['locale' => $locale->value])->save();
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return ['locale' => ['required', Rule::enum(Locale::class)]];
    }

    public function asController(ActionRequest $request): SymfonyResponse
    {
        $locale = Locale::from($request->validated('locale'));
        $this->handle($request->user(), $locale);
        $request->session()->put('locale', $locale->value); // guests too

        return Inertia::location(url()->previous()); // full reload: new lang, dir and i18n instance
    }
}
Route::post('/locale', SwitchLocale::class)->name('locale.update');
```

## Server-rendered text

| Output | How |
|---|---|
| Validation messages and attribute names | `lang/{locale}/validation.php` (`attributes` array) or the action's `getValidationAttributes()` with `__()` |
| Flash, toasts, domain error messages | `__('orders.cancelled')` with keys in `lang/{locale}/orders.php`; never literal strings |
| Mail and notifications | Automatic for users with `HasLocalePreference`; otherwise `Mail::to($address)->locale('ar')` or `(new InvoicePaid($invoice))->locale('ar')` |
| PDFs, exports, SMS in jobs | Pass the `Locale` as a job argument and render inside `$this->withLocale($locale->value, fn () => …)` (trait `Illuminate\Support\Traits\Localizable`) |
| Dates | Store UTC. `translatedFormat()` follows `App::getLocale()`. Pass the user's time zone in shared props when it differs from the browser's |
| Money in server text | Integer minor units in storage; `Number::currency($amount, in: $currency, locale: $locale->value)` for display only, never fed back into arithmetic |

## Tests

```php
// tests/Feature/I18nTest.php
it('negotiates Arabic from the browser and renders right-to-left', function () {
    $this->withHeader('Accept-Language', 'ar,en;q=0.8')
        ->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'ar')->where('dir', 'rtl'));
});

it('has every frontend key in every locale', function (string $namespace) {
    $keys = fn (string $locale): array => collect(Arr::dot(File::json(lang_path("frontend/{$locale}/{$namespace}.json"))))
        ->keys()
        ->map(fn (string $key): string => preg_replace('/_(zero|one|two|few|many|other)$/', '', $key))
        ->unique()->sort()->values()->all();

    expect($keys('ar'))->toBe($keys('en'));
})->with(array_map(
    fn (string $path): string => basename($path, '.json'),
    glob(dirname(__DIR__, 2).'/lang/frontend/en/*.json') ?: [],
));
```

The plural suffixes are stripped because Arabic uses all six CLDR forms where English uses two.
The dataset uses plain PHP (`glob`, `dirname(__DIR__, 2)` from `tests/Feature/`): Pest builds
datasets before the application boots, so `lang_path()` and `File` are not available there.

## Setup checklist

- [ ] `Locale` enum and `users.locale` column. `User` implements `HasLocalePreference`.
- [ ] `SetLocale` registered before `HandleInertiaRequests`.
- [ ] `locale`, `dir`, `translations` shared. The root element carries `lang` and `dir`.
- [ ] `laravel-lang/lang` approved and `lang:add` run for each non-English locale.
- [ ] Key-parity test passes. Queued text renders in the recipient's locale.
