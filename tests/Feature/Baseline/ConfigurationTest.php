<?php

declare(strict_types=1);

use App\Models\Merchant;
use App\Models\User;
use Illuminate\Database\ClassMorphViolationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;

it('runs models in strict mode outside production', function (): void {
    expect(Model::preventsLazyLoading())->toBeTrue()
        ->and(Model::preventsSilentlyDiscardingAttributes())->toBeTrue()
        ->and(Model::preventsAccessingMissingAttributes())->toBeTrue();
});

it('enforces short morph aliases for organizations and users', function (): void {
    expect(Relation::requiresMorphMap())->toBeTrue()
        ->and((new Merchant)->getMorphClass())->toBe('merchant')
        ->and((new User)->getMorphClass())->toBe('user')
        ->and(fn () => (new class extends Model {})->getMorphClass())->toThrow(ClassMorphViolationException::class);
});

it('dispatches queued work only after the transaction commits', function (): void {
    foreach (['sync', 'database', 'redis', 'sqs'] as $connection) {
        expect(config("queue.connections.{$connection}.after_commit") ?? true)->toBeTrue();
    }

    expect(config('queue.connections.database.after_commit'))->toBeTrue();
});

it('stores times in UTC and displays them in Tripoli', function (): void {
    expect(config('app.timezone'))->toBe('UTC')
        ->and(config('app.display_timezone'))->toBe('Africa/Tripoli');
});

it('ships Arabic framework strings', function (): void {
    app()->setLocale('ar');

    expect(__('validation.required', ['attribute' => __('validation.attributes.phone')]))->toBe('حقل رقم الهاتف مطلوب.')
        ->and(__('pagination.next'))->not->toBe('pagination.next')
        ->and(__('passwords.reset'))->not->toBe('passwords.reset');
});

it('documents PostgreSQL for production and keeps the demo password local', function (): void {
    $example = (string) file_get_contents(base_path('.env.example'));

    expect($example)->toContain('pgsql')
        ->toContain('APP_DISPLAY_TIMEZONE=Africa/Tripoli')
        ->toContain('DEMO_PASSWORD=')
        ->toContain('SMS_DRIVER=log');
});
