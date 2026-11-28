# Actions as jobs, listeners, commands, and scheduled tasks

Contents: [As a job](#as-a-job) (dispatching, configuring, unique and debounced) ·
[As a listener](#as-a-listener) · [As an artisan command](#as-an-artisan-command) ·
[Scheduling](#scheduling) · [Checklist](#checklist)

Every API below comes from the lorisleiva/laravel-actions 2.13 source (`src/Concerns/AsJob.php`,
`src/Decorators/*JobDecorator.php`, `ListenerDecorator.php`, `CommandDecorator.php`,
`ActionManager.php`) and the docs. The action keeps one `handle()`. Each
`as*()` method only adapts the input.

## As a job

### Dispatching

| Call | Effect |
|---|---|
| `SyncInvoice::dispatch($invoice)` | queue it; returns `PendingDispatch`, so chain `->onQueue('x')`, `->delay(...)`, `->afterCommit()` |
| `SyncInvoice::dispatchIf($bool, ...)` / `dispatchUnless(...)` | conditional; returns an empty `Fluent` when skipped |
| `SyncInvoice::dispatchSync(...)` (alias `dispatchNow`) | run now through the job pipeline (job middleware applies) |
| `SyncInvoice::dispatchAfterResponse(...)` | run in-process after the response is sent |
| `SyncInvoice::makeJob(...)` | build the `JobDecorator` (for chains/batches) |
| `SyncInvoice::withChain([SendReceipt::makeJob($invoice)])->dispatch($invoice)` | chain |
| `Bus::batch([SyncInvoice::makeJob($a), SyncInvoice::makeJob($b)])->dispatch()` | batch (standard Laravel batching) |

Rules:
- Dispatch from inside a transaction **only** with `->afterCommit()` (or set
  `'after_commit' => true` on the queue connection).
- Arguments are serialized: models become identifiers and are re-fetched (`SerializesModels`).
  Pass models, IDs, scalars, enums, or serializable DTOs. Never closures, requests, or open resources.
- The job re-checks state when it runs (the record may have changed or been deleted).

### Adapting and configuring

```php
class SyncInvoice
{
    use AsAction;

    public string $jobQueue = 'integrations';
    public int $jobTries = 5;
    public int $jobTimeout = 30;

    public function handle(Invoice $invoice): void { /* idempotent sync */ }

    /** @return array<int, int> */
    public function getJobBackoff(Invoice $invoice): array
    {
        return [10, 60, 300];
    }

    public function jobFailed(Throwable $exception, Invoice $invoice): void
    {
        ReportFailedSync::run($invoice, $exception);
    }
}
```

| Option | Property | Method (receives the same args as `handle()`) |
|---|---|---|
| connection / queue | `$jobConnection`, `$jobQueue` | `configureJob(JobDecorator $job)` (`onQueue`, `through`, `delay`, `chain`) |
| attempts / exceptions / timeout | `$jobTries`, `$jobMaxExceptions`, `$jobTimeout` | |
| backoff | `$jobBackoff` | `getJobBackoff(...)` (int or array) |
| retry deadline | `$jobRetryUntil` | `getJobRetryUntil(...)` |
| job middleware | | `getJobMiddleware(...): array` (e.g. `new WithoutOverlapping($id)`, `RateLimited`) |
| failure hook | | `jobFailed(Throwable $e, ...)` |
| display name / tags (Horizon) | | `getJobDisplayName(...)`, `getJobTags(...)` |
| delete if model missing | `$jobDeleteWhenMissingModels` | |

`asJob(...)` replaces `handle()` as the job entrypoint when present. If its first parameter
is typed `JobDecorator`, the decorator is prepended (to call `release()` etc.). If its first
parameter is a nullable `Illuminate\Bus\Batch`, the batch is prepended.

### Unique and debounced jobs

| Want | Do |
|---|---|
| At most one queued copy per key | `implements ShouldBeUnique`; `getJobUniqueId(Invoice $invoice): string` (or `$jobUniqueId`); optional `$jobUniqueFor` / `getJobUniqueFor()` seconds; `getJobUniqueVia()` cache store |
| Last call in a window wins (recompute after bursts of edits) | `#[DebounceFor(30)]` on the class (Laravel 13 `Illuminate\Queue\Attributes\DebounceFor`, optional `maxWait`) or `$jobDebounceFor` / `getJobDebounceFor()`; key via `getJobDebounceId(...)`; store via `getJobDebounceVia()` |

A job cannot be both unique and debounced (`LogicException`). Unique and debounced keys
need a lock-capable cache store.

## As a listener

```php
// app/Providers/AppServiceProvider.php → boot()
Event::listen(OrderPlaced::class, SendOrderReceipt::class);

class SendOrderReceipt implements ShouldQueue // optional: queue the listener
{
    use AsAction;

    public function handle(Order $order): void { /* ... */ }

    public function asListener(OrderPlaced $event): void
    {
        $this->handle($event->order);
    }
}
```

- Always register explicitly with `Event::listen()`. NEVER add `app/Actions` to event
  discovery: Laravel's discovery registers every `handle*`/`__invoke` method as a listener
  for its first parameter's class, so `handle(Order $order)` would "listen to" `Order`.
- `asListener()` maps the event to `handle()` arguments. Skip it only if `handle()` already
  takes the event.
- Queued listeners: implement `ShouldQueue` on the action (optional `shouldQueue(...)` method
  to decide per event). Events fired inside a transaction implement `ShouldDispatchAfterCommit`
  so listeners never see uncommitted data.
- Listeners must be idempotent when queued (redelivery happens).

## As an artisan command

```php
class PruneAbandonedCarts
{
    use AsAction;

    public string $commandSignature = 'carts:prune {--days=30 : Age in days}';
    public string $commandDescription = 'Delete carts abandoned for longer than N days.';

    public function handle(int $days): int
    {
        return Cart::query()->abandonedFor($days)->delete();
    }

    public function asCommand(Command $command): int
    {
        $deleted = $this->handle((int) $command->option('days'));
        $command->info("Deleted {$deleted} carts.");

        return Command::SUCCESS;
    }
}
```

- Register every action with a signature automatically, in `AppServiceProvider::boot()`:
  `if ($this->app->runningInConsole()) { Actions::registerCommands(); }`
  (`Lorisleiva\Actions\Facades\Actions`; scans `app/Actions` by default, or pass paths).
- Other options: `$commandHelp`, `$commandHidden`, or the matching `getCommand…()`/`isCommandHidden()`
  methods. A missing signature throws `MissingCommandSignatureException`.
- Use `$command->ask()`, `choice()`, `info()`, `error()` only in `asCommand()`, never in `handle()`.

## Scheduling

```php
// routes/console.php
Schedule::command('carts:prune --days=30')->daily()->onOneServer()->withoutOverlapping();
Schedule::job(SyncExchangeRates::makeJob())->hourly();
```

Prefer a command (named, runnable by hand, listed in `schedule:list`) or a job (retries,
queues) over `Schedule::call(fn () => X::run())`.

## Checklist

- [ ] One `handle()`; `asJob`/`asListener`/`asCommand` only adapt input.
- [ ] Jobs: after-commit dispatch, serializable args, tries/timeout/backoff set, idempotent.
- [ ] Unique or debounced where duplicates are wasteful; lock-capable cache store.
- [ ] Listeners registered with `Event::listen()`; never event discovery on `app/Actions`.
- [ ] Commands auto-registered via `Actions::registerCommands()`; scheduled with overlap protection.
