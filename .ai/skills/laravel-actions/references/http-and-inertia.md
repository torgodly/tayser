# Actions over HTTP: hooks, Inertia, uploads, Wayfinder, HTTP modes

Contents: [Hook order](#hook-order) · [Hook signatures](#hook-signatures) ·
[Inertia patterns](#inertia-patterns) · [Error pages](#error-pages) · [Routing](#routing) · [Uploads](#uploads) ·
[Wayfinder output](#wayfinder-output) · [Mode (b): Precognition](#mode-b-precognition)


## Hook order

From `ControllerDecorator::__invoke()` and `ValidateActions::validate()`:

1. Route middleware, including `getControllerMiddleware()`. Route model binding uses the
   `asController()` signature, or the `handle()` signature when there is no `asController()`.
2. `prepareForValidation(ActionRequest $request)`.
3. `authorize(...)`. A false result returns 403.
4. Validation: `rules()`, `withValidator()`, `afterValidator()`, messages, attributes. A failure
   redirects back with errors (JSON requests get 422).
5. `asController(...)`, or `handle(...)` when there is no `asController()`.
6. `jsonResponse($result, $request)` when `expectsJson()`, else `htmlResponse(...)` if defined.
   Inertia visits are not `expectsJson()`, so they take the HTML path.

Steps 2–4 run only if the action defines `authorize`, `rules`, `withValidator`,
`afterValidator`, or `getValidator`. They are skipped for explicit-method routes and when the
action uses `WithAttributes`.

## Hook signatures

| Method | Signature | Notes |
|---|---|---|
| `asController` | `asController(ActionRequest $request, Order $order, ...): mixed` | Route params resolved by type/name, the rest from the container |
| `getControllerMiddleware` | `getControllerMiddleware(): array` | Only for middleware intrinsic to the action; group the rest in the routes file |
| `prepareForValidation` | `prepareForValidation(ActionRequest $request): void` | e.g. `$request->merge([...])` |
| `authorize` | `authorize(ActionRequest $request, Order $order): bool\|Response` | Route models injected by type. `Response::deny('…')` carries a message |
| `rules` | `rules(): array` | Array syntax; rule objects allowed |
| `withValidator` / `afterValidator` | `(Validator $validator, ActionRequest $request): void` | Cross-field checks |
| `getValidator` | `getValidator(Factory $factory, ActionRequest $request): Validator` | Replaces rules, messages, attributes |
| `getValidationData` | `getValidationData(ActionRequest $request): array` | Default `$request->all()` |
| `getValidationMessages` / `getValidationAttributes` | `(): array` | Translated strings (`__('…')`) |
| `getValidationRedirect` | `getValidationRedirect(UrlGenerator $url): string` | Default: previous URL |
| `getValidationErrorBag` | `getValidationErrorBag(): string` | Rarely needed: Inertia scopes bags from the client's `errorBag` option |
| `getValidationFailure` / `getAuthorizationFailure` | `(): void` | Throw a custom exception instead |
| `htmlResponse` / `jsonResponse` | `(mixed $result, ActionRequest $request): mixed` | Receive the `asController()` return value |
| `routes` + `Actions::registerRoutes()` | `static routes(Router $router): void` | Do not use: `routes/*.php` stays the single index of endpoints |

`ActionRequest` extends `FormRequest`. Type-hint it (not `Illuminate\Http\Request`) and read
input only via `$request->validated()` / `$request->validated('key')`.

## Inertia patterns

**Page (query action).** `handle()` returns data; `asController()` shapes explicit props.

```php
/** Lists the orders the actor may see, newest first. */
class ListOrders
{
    use AsAction;

    /** @return LengthAwarePaginator<int, Order> */
    public function handle(User $actor, ?OrderStatus $status = null): LengthAwarePaginator
    {
        return Order::query()->visibleTo($actor)
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->with('customer:id,name')->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(25);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return ['status' => ['nullable', Rule::enum(OrderStatus::class)]];
    }

    public function asController(ActionRequest $request): Response // Inertia\Response
    {
        $status = OrderStatus::tryFrom((string) $request->validated('status'));

        return Inertia::render('orders/index', [
            'orders' => OrderResource::collection($this->handle($request->user(), $status)),
            'stats' => Inertia::defer(fn () => CalculateOrderStats::run($request->user())),
        ]);
    }
}
```

Props are explicit fields (a resource, a Data object, or `$model->only([...])`), never a whole
model. `Inertia::lazy()` is gone in v3: use `Inertia::optional()` or `Inertia::defer()`.

**Mutation.** Redirect after success with `to_route(...)` or `back()`. Inertia turns a 302
after PUT/PATCH/DELETE into a 303. Use `Inertia::flash('toast', [...])` for one-time messages.
Validation errors reach the Form component or `useForm` through the redirect.

**Expected business failure.** Throw a domain exception from `handle()` and render it once:

```php
class OrderNotCancellable extends RuntimeException
{
    public function __construct(public readonly Order $order)
    {
        parent::__construct(__('orders.not_cancellable', ['number' => $order->number]));
    }

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json(['message' => $this->getMessage(), 'code' => 'order_not_cancellable'], 409)
            : back()->withErrors(['order' => $this->getMessage()]);
    }
}
```

**Inertia and JSON from one endpoint** (the app's own frontend only; versioned APIs for other
clients use controllers, see `laravel-api`). Return the domain result from `asController()` (or
omit it), then add `htmlResponse(Order $order): RedirectResponse` and
`jsonResponse(Order $order): OrderResource`.

## Error pages

HTTP errors render one Inertia page (`pages/error.tsx` in the frontend pack) with the shared
data (auth, locale, translations), so the layout and language survive a 404. Register it once in
`AppServiceProvider::boot()`:

```php
use Inertia\ExceptionResponse;

Inertia::handleExceptionsUsing(function (ExceptionResponse $response): mixed {
    $status = $response->statusCode();

    if ($response->request->expectsJson()) {
        return null; // API clients keep JSON (laravel-api makes every api/* request expect JSON)
    }

    if ($status === 419) {
        return back(); // expired CSRF token: reload the page with a fresh one
    }

    if (in_array($status, [403, 404, 429, 503], true) || ($status === 500 && ! config('app.debug'))) {
        return $response->render('error', ['status' => $status])->withSharedData();
    }

    return null; // default rendering, e.g. the debug page for a 500 in local
});
```

- `null` falls through to Laravel's rendering. Validation (redirect with errors) and
  authentication (redirect to login) are untouched.
- The status code is kept (`assertNotFound()` still holds). Test it with
  `->assertInertia(fn (Assert $page) => $page->component('error')->where('status', 404))`; the
  page must be in the Vite manifest (`npm run build`) for full-page tests.
- The page shows a translated title per status and never the exception message.

## Routing

```php
Route::middleware('auth')->group(function (): void {
    Route::get('/orders', ListOrders::class)->name('orders.index');
    Route::get('/orders/create', ShowCreateOrderForm::class)->name('orders.create');
    Route::post('/orders', CreateOrder::class)->name('orders.store');
    Route::get('/orders/{order}', ShowOrder::class)->name('orders.show');
    Route::post('/orders/{order}/cancellation', CancelOrder::class)->name('orders.cancellation.store');
});
Route::inertia('/terms', 'terms')->name('terms');                                    // public
Route::inertia('/reports/help', 'reports/help')->middleware('can:view-reports');     // private, gated
```

- REST-style URIs and resource-style names, one action per route.
- `{order}` must match the parameter name in `asController(Order $order)`. Use
  `->scopeBindings()` for nested resources. It scopes; it does not authorize.
- `Route::inertia()` has no `authorize()`. Use it only for public pages or behind `can:` middleware.

## Uploads

```php
/** Replaces a merchant's logo. */
class UpdateMerchantLogo
{
    use AsAction;

    public function handle(Merchant $merchant, UploadedFile $logo): Media
    {
        return $merchant->addMedia($logo)
            ->usingFileName(Str::uuid().'.'.$logo->extension()) // random name; extension from content
            ->toMediaCollection('logo');
    }

    public function authorize(ActionRequest $request, Merchant $merchant): bool
    {
        return $request->user()->can('update', $merchant);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return ['logo' => ['required', File::image()->types(['png', 'jpg', 'webp'])->max('2mb')]];
    }

    public function asController(ActionRequest $request, Merchant $merchant): RedirectResponse
    {
        $this->handle($merchant, $request->validated('logo'));

        return back();
    }
}

// Merchant model (spatie/laravel-medialibrary, adopted via package-first)
public function registerMediaCollections(): void
{
    $this->addMediaCollection('logo')->singleFile()->useDisk('local'); // private disk
}

// Props: an expiring URL string, never the Media model
'logoUrl' => $merchant->getFirstMedia('logo')?->getTemporaryUrl(now()->addMinutes(10)),
```

- `File::image()` rejects SVG unless explicitly allowed. Keep it that way for user uploads.
- Private by default: the `local` disk (`storage/app/private`, with `'serve' => true` for
  temporary URLs) or a private S3 bucket. Use a public disk and `getFirstMediaUrl()` only for
  assets meant to be public.
- Without medialibrary: `$path = $logo->store('merchant-logos', 'local')` (random hash name),
  persist the path, and serve it with `Storage::disk('local')->temporaryUrl($path, now()->addMinutes(10))`.
- Heavy processing (conversions, PDF, imports) runs queued. Tests use `Storage::fake('local')`
  and `UploadedFile::fake()->image('logo.png')`.
- Full upload threat checklist: [secure-coding input and injection](../../secure-coding/references/input-and-injection.md).

## Wayfinder output

| PHP | Generated TypeScript |
|---|---|
| `Route::post('/orders', CreateOrder::class)->name('orders.store')` | `resources/js/routes/orders/index.ts`: named `store` with `.url()`, `.post()`, `.form()`. Also `resources/js/actions/App/Actions/Orders/CreateOrder.ts`, with a default export only |
| `Route::get('/orders/{order}', ShowOrder::class)` with `asController(Order $order)` | params typed from the route key: with `#[RouteKey('public_id')]`, `{ order: string \| { public_id: string } } \| [order] \| string \| { public_id: string }` (an integer key would give `number \| { id: number }`), plus `.get()`, `.head()`, `.form()` |
| action without `asController()`, `handle(Order $order, ...)` | same typing, taken from `handle()` |

- Convention: the frontend imports named functions from `@/routes/...`. They are the same for
  action routes and controller routes.
- `tsc --noEmit` accepts correct calls and rejects a missing param or a wrong key.
- Binding types work because `AsController::getMiddleware()` makes Laravel resolve the action
  while gathering middleware, and the decorator then rewrites the route to `@asController`/`@handle`.
  Wayfinder gathers middleware too. If a future version stops, params degrade to `string | number`.
- `.form()` exists when the Vite plugin sets `formVariants: true` (`--with-form`).
- The generated `@see …php:17` line points at the trait's `__invoke`. This is cosmetic.

## Mode (b): Precognition

Laravel Precognition fails on action routes. The precognition dispatcher looks for
`asController()` on the decorator and throws `RuntimeException`, an HTTP 500 (upstream issue
lorisleiva/laravel-actions#212, open since 2022; PR #307 open since 2025-02). A project that
wants live validation records mode (b) in an ADR. Then **every** form submission uses a thin
controller + Form Request (204/422), while pages and form-less endpoints stay action routes:

```php
// app/Http/Requests/Orders/StoreOrderRequest.php: rules() + authorize()
class OrderController extends Controller
{
    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $order = CreateOrder::run($request->user(), CreateOrderData::fromValidated($request->safe()));

        return to_route('orders.show', $order);
    }
}
Route::post('/orders', [OrderController::class, 'store'])
    ->middleware(HandlePrecognitiveRequests::class)->name('orders.store');
```

Each controller method makes one action call. Its Form Request `rules()` may return the DTO's
shared rules (`CreateOrderData::rules()`, see the building-blocks reference), so an API edge for
the same operation reuses them. Tests may fake the action fully. The route name
is unchanged, so `import { store } from '@/routes/orders'` stays the same in both modes.
