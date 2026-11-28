<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia as Assert;

it('negotiates Arabic from the browser and renders right-to-left', function (): void {
    $this->withHeader('Accept-Language', 'ar,en;q=0.8')
        ->get(route('home'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('locale', 'ar')
            ->where('dir', 'rtl')
            ->where('translations.common.language', 'اللغة'));
});

it('falls back to the app locale for unsupported languages', function (): void {
    $this->withHeader('Accept-Language', 'fr')
        ->get(route('home'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('locale', 'en')
            ->where('dir', 'ltr'));
});

it('stores a guest locale choice in the session', function (): void {
    $this->from(route('home'))
        ->post(route('locale.update'), ['locale' => 'ar'])
        ->assertSessionHas('locale', 'ar');

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page): Assert => $page->where('locale', 'ar'));
});

it('stores a signed-in user locale on the user', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('home'))
        ->post(route('locale.update'), ['locale' => 'ar']);

    expect($user->refresh()->locale)->toBe('ar')
        ->and($user->preferredLocale())->toBe('ar');
});

it('rejects unsupported locales', function (): void {
    $this->post(route('locale.update'), ['locale' => 'fr'])
        ->assertSessionHasErrors('locale');
});

it('has every frontend key in every locale', function (string $namespace): void {
    $keys = fn (string $locale): array => collect(Arr::dot(File::json(lang_path("frontend/{$locale}/{$namespace}.json"))))
        ->keys()
        ->map(fn (string $key): string => (string) preg_replace('/_(zero|one|two|few|many|other)$/', '', $key))
        ->unique()->sort()->values()->all();

    expect($keys('ar'))->toBe($keys('en'));
})->with(array_map(
    fn (string $path): string => basename($path, '.json'),
    glob(dirname(__DIR__, 2).'/lang/frontend/en/*.json') ?: [],
));
