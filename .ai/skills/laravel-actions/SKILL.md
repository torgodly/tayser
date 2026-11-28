---
name: laravel-actions
description: "Use when doing any backend operation in a Laravel app on lorisleiva/laravel-actions: handle(), asController(), rules(), authorize(); DTOs, enums, policies, domain errors; Inertia pages, redirects, uploads; Precognition controllers; Wayfinder; jobs, listeners, commands, schedules; transactions; refactoring a controller. Not for JSON APIs (laravel-api), tests, or frontend code."
---

# Laravel Actions (lorisleiva/laravel-actions v2)

Entry point for backend work in a Laravel project. Rules: the `laravel-architecture`
guideline. Design depth: [backend-architecture](../backend-architecture/SKILL.md). JSON APIs
for mobile, partners, and third parties: [laravel-api](../laravel-api/SKILL.md), calling the
same actions. Assumes laravel-actions 2.x, inertia-laravel 3.x, Wayfinder, the arch test, and
the PHPStan actions extension; propose anything missing to the owner.

## Procedure: add an operation

1. Search first (`app/Actions/{Domain}`, `route:list --except-vendor`);
   extend an existing action before adding a near-duplicate.
2. `php artisan make:action Orders/CancelOrder --pest --no-interaction` (class + test). Type
   the stub's `handle()`.
3. Write `handle()` and its test through `CancelOrder::run(...)`.
4. Add the entry points it needs (table below) and name the route. Wayfinder regenerates
   `@/routes/...` through the Vite plugin.
5. Give the class a one-sentence docblock summary
   (feeds the actions catalog), then run the verify command.

## Canonical action

```php
namespace App\Actions\Orders;

/** Cancels a pending order and queues the refund of its payment. */
class CancelOrder
{
    use AsAction;

    public function handle(User $actor, Order $order, string $reason): Order
    {
        return DB::transaction(function () use ($actor, $order, $reason): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id); // getKey() is mixed: PHPStan sees Order|Collection

            if (! $order->isCancellable()) {
                throw new OrderNotCancellable($order);
            }

            $order->markCancelled($actor, $reason);                  // local state only
            OrderCancelled::dispatch($order);                        // ShouldDispatchAfterCommit
            RefundPayment::dispatch($order->payment)->afterCommit(); // gateway call: queued, idempotent

            return $order;
        });
    }

    public function authorize(ActionRequest $request, Order $order): bool
    {
        return $request->user()->can('cancel', $order); // route models injected by type
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:500']];
    }

    public function asController(ActionRequest $request, Order $order): RedirectResponse
    {
        $this->handle($request->user(), $order, $request->validated('reason'));
        Inertia::flash('toast', ['type' => 'success', 'message' => __('orders.cancelled')]);

        return to_route('orders.show', $order);
    }
}
// routes/web.php
Route::post('/orders/{order}/cancellation', CancelOrder::class)->middleware('auth')->name('orders.cancellation.store');
```

The row lock stops double cancels; the refund runs after commit in an idempotent job. Money
rules: [financial-integrity](../secure-coding/references/financial-integrity.md).

## Designing `handle()`

| Do | Don't |
|---|---|
| `handle(User $actor, Order $order, string $reason): Order` | `handle(ActionRequest $request)`: `::run()` fails outside HTTP |
| Typed models, scalars, enums, DTOs; explicit return type | `array $data` blobs; untyped returns |
| Return the domain result (model, DTO, paginator, `void`) | a redirect, `Inertia\Response`, or JSON |
| Pass the actor | `auth()->user()`, `request()`, `session()` inside the action |
| Throw a named domain exception | return `false` or error strings |
| `Other::run()`, `Other::dispatch()`, or injection | `new Other()` (not mockable) |

## Entry points

| Need | Wire it as | Action method(s) |
|---|---|---|
| HTTP, mode (a) (default) | `Route::post('/uri', Action::class)->name('x.y')` | `asController()`, `rules()`, `authorize()` |
| HTTP form, mode (b) (Precognition) | thin controller + Form Request → `Action::run()`; **every** form submission, never mixed | `handle()` only |
| Page with data | action route; `asController()` returns `Inertia::render()` | `handle()` returns the data |
| Public page without data | `Route::inertia('/terms', 'terms')`; private pages add `->middleware('can:…')` | none |
| Inertia + JSON for the app's own frontend (`useHttp`) | action route in `routes/web.php` | `htmlResponse($result)`, `jsonResponse($result)` |
| JSON API for mobile, partners, third parties | thin controller + Form Request + API Resource in `routes/api/v1/*.php`, in **every** HTTP mode ([laravel-api](../laravel-api/SKILL.md)) | `handle()` only |
| Background work | `Action::dispatch(...)->afterCommit()` | `asJob()` optional |
| React to an event | `Event::listen(OrderPlaced::class, SendReceipt::class)` | `asListener(OrderPlaced $event)` |
| Artisan command, schedule | `$commandSignature` + `Actions::registerCommands()`; `Schedule::command(...)` | `asCommand(Command $command)` |

One action per route; never explicit-method routes (`[Action::class, 'showForm']`), which skip
`rules()`/`authorize()`. Hook order and signatures: [references/http-and-inertia.md](references/http-and-inertia.md).

## Refactor an existing controller

1. Pin behaviour first: one characterization test per route through its current URI.
2. Keep every URI, HTTP method, and route name.
3. Move each method's logic into one typed, transport-free action; shared helpers become domain
   methods or sub-actions.
4. Wire each route per the table above (pages and mode (a) forms become action routes; mode (b)
   forms and JSON APIs keep a thin controller), then delete the rest of the controller.
5. Switch frontend imports from `@/actions/App/Http/Controllers/…` to `@/routes/…`, regenerate
   (`wayfinder:generate --with-form`), and let `tsc --noEmit` find the rest.

## Frontend wiring

```tsx
import { store as cancelOrder } from '@/routes/orders/cancellation';

<Form {...cancelOrder.form({ order: order.id })}>…</Form>; // order.id is the public_id from props
```

Named route functions are the same in modes (a) and (b). Props carry explicit fields (a
resource, a Data object, or `only(...)`), never a whole model.

## Pitfalls

- `final` actions cannot be mocked; `WithAttributes` and explicit-method routes disable `rules()`/`authorize()`.
- Never point event discovery at `app/Actions`; use `Event::listen()`.
- Job arguments are serialized: pass models, IDs, or DTOs, never closures or the request.

## Checklist

- [ ] `app/Actions/{Domain}/{VerbNoun}.php`, `AsAction`, not `final`, no suffix, docblock summary, methods ≤ 40 lines.
- [ ] `handle()` typed and transport-free; `asController()` only maps request → `handle()` → response.
- [ ] The endpoint follows the project's HTTP mode (JSON APIs: `laravel-api`); the route is named.
- [ ] Value-moving writes are locked and in one transaction; external calls after commit, idempotent.
- [ ] Props send explicit fields; uploads go to a private disk with an authorized download.

## References

- [references/http-and-inertia.md](references/http-and-inertia.md): hooks, Inertia patterns, uploads, Wayfinder, mode (b).
- [references/jobs-listeners-commands.md](references/jobs-listeners-commands.md): dispatch, job options, listeners, commands, schedules.
- [references/domain-building-blocks.md](references/domain-building-blocks.md): DTOs, enums, policies, exceptions, notifications, class size.
- [Backend i18n wiring](../backend-architecture/references/stack-laravel-i18n.md): locale middleware, translations, `lang` and `dir`.
- Tests: [testing-actions](../laravel-pest-testing/references/testing-actions.md).
