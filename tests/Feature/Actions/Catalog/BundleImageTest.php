<?php

declare(strict_types=1);

use App\Actions\Catalog\AddBundleImage;
use App\Actions\Catalog\RemoveBundleImage;
use App\Actions\Catalog\ShowBundleImage;
use App\Enums\Identity\MerchantRole;
use App\Models\Bundle;
use App\Support\Catalog\MerchantBundlePresenter;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Support\Catalog;

beforeEach(function (): void {
    Storage::fake('local');
    $this->branch = Catalog::branch();
    $this->owner = staffMember(MerchantRole::Owner, $this->branch->merchant);
    $this->bundle = Bundle::factory()->for($this->branch->merchant)->create();
});

it('adds bundle images on the private disk under a random name and lists them with authorized URLs (MW-2.4)', function (): void {
    $media = AddBundleImage::run($this->owner, $this->bundle, UploadedFile::fake()->image('باقة.jpg', 800, 800));

    expect($media->disk)->toBe('local')
        ->and($media->file_name)->not->toContain('باقة')
        ->and($this->bundle->refresh()->last_edited_by_id)->toBe($this->owner->id)
        ->and(MerchantBundlePresenter::images($this->bundle->load('media')))->toHaveCount(1)
        ->and(MerchantBundlePresenter::images($this->bundle)[0]['url'])->toBe(route('merchant.bundles.images.show', [$this->bundle, $media->uuid]));

    RemoveBundleImage::run($this->owner, $this->bundle, $media->uuid);

    expect($this->bundle->media()->count())->toBe(0)
        ->and(fn () => RemoveBundleImage::run($this->owner, $this->bundle, $media->uuid))->toThrow(ModelNotFoundException::class);
});

it('refuses a file that is not an image, a seller and another store', function (): void {
    expect(fn () => AddBundleImage::run($this->owner, $this->bundle, UploadedFile::fake()->create('عقد.pdf', 10, 'application/pdf')))
        ->toThrow(ValidationException::class)
        ->and(fn () => AddBundleImage::run(staffMember(MerchantRole::Seller, branch: $this->branch), $this->bundle, UploadedFile::fake()->image('a.png')))
        ->toThrow(AuthorizationException::class)
        ->and(fn () => AddBundleImage::run(staffMember(MerchantRole::Owner, Catalog::branch()->merchant), $this->bundle, UploadedFile::fake()->image('a.png')))
        ->toThrow(AuthorizationException::class);
});

it('serves an active bundle\'s image to anyone and a stopped bundle\'s only to its store staff (ShowBundleImage)', function (): void {
    $media = AddBundleImage::run($this->owner, $this->bundle, UploadedFile::fake()->image('a.png'));
    $url = route('merchant.bundles.images.show', [$this->bundle, $media->uuid]);

    expect(fn () => ShowBundleImage::run(null, $this->bundle, $media->uuid))->toThrow(AuthorizationException::class)
        ->and(ShowBundleImage::run(staffMember(MerchantRole::Seller, branch: $this->branch), $this->bundle, $media->uuid)->is($media))->toBeTrue()
        ->and(fn () => ShowBundleImage::run(staffMember(MerchantRole::Owner, Catalog::branch()->merchant), $this->bundle, $media->uuid))->toThrow(AuthorizationException::class);

    $this->bundle->forceFill(['status' => 'active'])->save();
    expect(ShowBundleImage::run(null, $this->bundle, $media->uuid)->is($media))->toBeTrue();

    $this->actingAs($this->owner)->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
});

it('uploads and deletes bundle images through the merchant routes', function (): void {
    $this->actingAs($this->owner)
        ->post(route('merchant.bundles.images.store', $this->bundle), ['image' => UploadedFile::fake()->image('a.png')])
        ->assertRedirect();

    $media = $this->bundle->media()->sole();

    $this->delete(route('merchant.bundles.images.destroy', [$this->bundle, $media->uuid]))->assertRedirect();
    expect($this->bundle->media()->count())->toBe(0);
});
