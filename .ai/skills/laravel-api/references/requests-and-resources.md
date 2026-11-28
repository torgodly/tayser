# Form Requests, API Resources, pagination, filtering

Contents: [Form Requests](#form-requests) · [Endpoints without input](#endpoints-without-input) ·
[Input rules shared with the web edge](#input-rules-shared-with-the-web-edge) ·
[Resources](#resources) · [Collections and pagination](#collections-and-pagination) ·
[Filtering, sorting, includes](#filtering-sorting-includes) · [JsonApiResource: when](#jsonapiresource-when)


## Form Requests

One Form Request per endpoint that takes input, in `app/Http/Requests/Api/V1/{Domain}/`.

| Part | Rule |
| --- | --- |
| `authorize()` | Calls the policy: `$this->user()->can('cancel', $this->route('order'))`. A policy returning `Response::denyAsNotFound()` hides other tenants' records as 404 |
| `rules()` | Array syntax, every accepted field listed, enums via `Rule::enum()`, allow-lists via `Rule::in()`, nested arrays capped (`'items' => ['required', 'array', 'max:50']`) |
| `#[FailOnUnknownFields]` | On every API Form Request (Laravel 13 attribute). Undeclared body fields fail with "The status field is prohibited." instead of being silently dropped. Query-string parameters are not affected |
| Mapping | `toData()` returns the action's DTO; `toCriteria()` returns a list criteria DTO. The controller never touches `validated()` arrays beyond one scalar (`$request->validated('reason')`) |
| Messages | Laravel's translated defaults; custom `messages()` and `attributes()` use `__()` keys |
| Not here | Business invariants (stock, state transitions, uniqueness under concurrency): the action and the database own them |

The Pest `laravel` arch preset already requires `rules()` on every class in `App\Http\Requests`,
which is why input-free endpoints use `#[Authorize]` instead of an empty Form Request.

## Endpoints without input

```php
#[Authorize('view', 'order')]                                  // Illuminate\Routing\Attributes\Controllers\Authorize
public function show(#[CurrentUser] User $user, Order $order): OrderResource
{
    return OrderResource::make(ShowOrder::run($user, $order));
}
```

- `#[Authorize('ability', 'routeParameter')]` runs as middleware before the method, with the
  bound model. `#[Authorize('viewAny', Order::class)]` works for class-level abilities.
- `#[CurrentUser]` (container attribute) injects the authenticated user without a `Request`.
- `show` still calls a query action (`ShowOrder`) so eager loading and visibility stay out of the
  controller. The same action serves the Inertia page.

## Input rules shared with the web edge

When an operation has a web edge and an API edge, its input rules live once, on the DTO:

```php
final readonly class CreateOrderData
{
    /** @param array<int, OrderItemData> $items */
    public function __construct(public string $currency, public array $items) {}

    /** @return array<string, array<int, mixed>> */
    public static function rules(): array
    {
        return [
            'currency' => ['required', 'string', Rule::in(['LYD', 'USD'])],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_name' => ['required', 'string', 'max:120'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'items.*.unit_amount' => ['required', 'integer', 'min:1'],
        ];
    }

    public static function fromValidated(ValidatedInput $input): self
    {
        return new self(
            currency: $input->string('currency')->value(),
            items: $input->collect('items')
                ->map(fn (array $item): OrderItemData => new OrderItemData((string) $item['product_name'], (int) $item['quantity'], (int) $item['unit_amount']))
                ->values()
                ->all(),
        );
    }
}
```

- API Form Request: `rules()` returns `CreateOrderData::rules()`; `toData()` returns
  `CreateOrderData::fromValidated($this->safe())`.
- Web mode (a): the action's `rules()` returns the same array, and `asController()` passes
  `CreateOrderData::fromValidated($request->safe())` (`ActionRequest::safe()` works).
- Web mode (b): web and API may share one Form Request when authorization and rules are identical.
- Edge-only fields (an API `client_reference`) are merged in that edge's `rules()`.
- Projects that adopted `spatie/laravel-data` (a catalog **Decision**) use its classes instead.

## Resources

```php
/** @mixin Order */
class OrderResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,                                  // ULID route key; the integer id stays internal
            'number' => $this->number,
            'status' => $this->status,                                  // backed enum → its value
            'total' => ['amount' => $this->total_minor, 'currency' => $this->currency],
            'placed_at' => $this->placed_at->toIso8601ZuluString(),     // 2026-11-08T07:01:54Z
            'items_count' => $this->whenCounted('items'),
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'payment' => PaymentResource::make($this->whenLoaded('payment')),
        ];
    }
}
```

| Helper | Use |
| --- | --- |
| `whenLoaded('rel')` | Relations appear only when the action eager-loaded them. A resource never triggers a query (strict mode would throw) |
| `whenCounted('rel')`, `whenAggregated('rel', 'col', 'sum')`, `whenExistsLoaded('rel')` | Values from `withCount()`, `withSum()`, `withExists()` in the action |
| `when($cond, $value)`, `mergeWhen($cond, [...])` | Fields for some viewers only, e.g. `when($request->user()->can('viewCost', $this->resource), …)` |
| `whenHas('attr')`, `whenNotNull($value)` | Optional columns (partial selects), nullable values to omit |
| `whenPivotLoaded('table', fn () => …)` | Pivot data on many-to-many |

- Fields are snake_case, money is minor units plus ISO 4217 currency, and timestamps are UTC
  ISO 8601. Rules: [api-design data conventions](../../backend-architecture/references/api-design.md#data-conventions).
- `id` is always the model's `public_id` (`#[RouteKey('public_id')]`, so `route()` and model
  binding use it too); the integer key, foreign keys such as `user_id`, internal notes, secrets and
  provider IDs are never exposed, and `parent::toArray()` is never used. Tests assert them `missing()`.
  Child records without their own `public_id` are shown without an `id`.
- `JsonResource::withoutWrapping()` is not used: paginated collections always wrap in `data`, so
  single resources wrap too and clients parse one shape.
- Status: `->response()->setStatusCode(201)` plus `Location` for creates; `response()->noContent()`
  for deletes. A body-less success returns 204, not `['success' => true]`.

## Collections and pagination

`OrderResource::collection($paginator)` adds pagination automatically:

```json
{ "data": [ … ],
  "links": { "first": "…?page=1", "last": "…?page=2", "prev": null, "next": "…?page=2" },
  "meta": { "current_page": 1, "from": 1, "last_page": 2, "links": [ … ], "path": "…", "per_page": 1, "to": 1, "total": 2 } }
```

- The query action paginates (`->paginate($criteria->perPage)->withQueryString()`), with a
  deterministic order (`orderBy('placed_at', 'desc')->orderBy('id', 'desc')`).
- `per_page`: `['sometimes', 'integer', 'min:1', 'max:100']` in the Form Request.
- `simplePaginate()` drops `total`/`last_page`; `cursorPaginate()` gives `next_cursor` for feeds.
  Which one: [performance-ux forms-and-lists](../../performance-ux/references/forms-and-lists.md).
- `meta.links` holds HTML pagination labels. To drop it for every collection:
  `ResourceCollection::macro('paginationInformation', function ($request, array $paginated, array $default): array { unset($default['meta']['links']); return $default; });`
  in `AppServiceProvider::boot()`. Decide once per API version; removing it later is breaking.

## Filtering, sorting, includes

URLs use the JSON:API query syntax so clients and docs stay consistent:
`?filter[status]=paid&filter[placed_from]=2026-01-01&sort=-total&include=items&per_page=25`.

**Default: Form Request + criteria DTO + query action.** Free Scramble documents every
parameter, and the action stays transport-free.

```php
// IndexOrdersRequest
public function rules(): array
{
    return [
        'filter' => ['sometimes', 'array:status,placed_from'],      // unknown filter keys → 422
        'filter.status' => ['sometimes', Rule::enum(OrderStatus::class)],
        'filter.placed_from' => ['sometimes', 'date'],
        'sort' => ['sometimes', Rule::in(['placed_at', '-placed_at', 'total', '-total'])],  // public names
        'include' => ['sometimes', 'array'],
        'include.*' => [Rule::in(['items'])],
        'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
    ];
}

private const SORT_COLUMNS = ['placed_at' => 'placed_at', 'total' => 'total_minor']; // public name => column

public function toCriteria(): ListOrdersCriteria
{
    $sort = (string) $this->validated('sort', '-placed_at');

    return new ListOrdersCriteria(
        status: $this->enum('filter.status', OrderStatus::class),
        placedFrom: $this->date('filter.placed_from')?->toImmutable(),
        sortColumn: self::SORT_COLUMNS[ltrim($sort, '-')],
        sortDescending: str_starts_with($sort, '-'),
        includes: $this->validated('include', []),
        perPage: (int) $this->validated('per_page', 25),
    );
}

protected function prepareForValidation(): void   // include=items,payment → ['items', 'payment']
{
    if (is_string($this->query('include'))) {
        $this->merge(['include' => array_values(array_filter(explode(',', $this->query('include'))))]);
    }
}
```

Sort names are public names mapped to columns in the Form Request, so no raw column name reaches
the query and a column rename never breaks clients. The action applies the criteria with `when()`
clauses and model scopes, `->orderBy($criteria->sortColumn, …)->orderBy('id', …)`, then
`->with($criteria->includes)->withCount('items')`. Result: 3 queries for a page with included
items, no N+1.

**`spatie/laravel-query-builder`** (catalog trigger: operator filters such as
`filter[total]=>=600`, or many filter/sort fields on one endpoint). It reads the request
itself, so it lives in an HTTP-layer query class, not in an action:

```php
/** @extends QueryBuilder<Order> */
class OrderIndexQuery extends QueryBuilder   // app/Http/Queries/Api/V1/OrderIndexQuery.php
{
    public function __construct(User $actor, Request $request)
    {
        parent::__construct(Order::query()->visibleTo($actor), $request);  // business scope from the model

        $this->allowedFilters(AllowedFilter::exact('status'), AllowedFilter::operator('total', FilterOperator::DYNAMIC, internalName: 'total_minor'))
            ->allowedSorts(AllowedSort::field('placed_at'), AllowedSort::field('total', 'total_minor'))
            ->defaultSort('-placed_at', '-id');
    }
}
// controller: OrderResource::collection((new OrderIndexQuery($request->user(), $request))->paginate($perPage))
```

Unknown filters and sorts answer 400. Free Scramble does not document its parameters
(Scramble Pro does); add `#[QueryParameter]` attributes or mirror them in the Form Request.

## JsonApiResource: when

Laravel 13's `JsonApiResource` (`make:resource --json-api`) renders `{data: {id, type,
attributes, relationships}, included}` with `Content-Type: application/vnd.api+json`.
`?include=items` and `fields[orders]=number` work, collections eager-load includes once, but an
unknown include is ignored silently (the spec asks for 400) and pagination stays Laravel-style
`meta`.

| Use | When |
| --- | --- |
| `JsonResource` (default) | First-party mobile apps and partner integrations: flat, simple, documented by Scramble |
| `JsonApiResource` | An ADR declares that API version JSON:API because consumers want compound documents and sparse fieldsets. Validate `include` and `fields` in the Form Request; one style per version |
