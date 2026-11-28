<?php

declare(strict_types=1);

use App\Actions\Catalog\AttachBannerImage;
use App\Actions\Catalog\ListLiveBanners;
use App\Actions\Catalog\PublishBanner;
use App\Actions\Catalog\SaveBanner;
use App\Actions\Catalog\WithdrawBanner;
use App\Data\Catalog\BannerDetails;
use App\Enums\Catalog\BannerStatus;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Merchant;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(fn () => Storage::fake('local'));

function bannerDetails(Category|Merchant|null $target = null, ?array $cities = null): BannerDetails
{
    return new BannerDetails('دفّي بيتك بالتقسيط', $target ?? Category::factory()->create(), now()->startOfDay(), now()->addDays(30), cities: $cities);
}

function readyBanner(?array $cities = null): Banner
{
    $content = staffMember(TayserRole::Content);
    $banner = SaveBanner::run($content, bannerDetails(cities: $cities));
    AttachBannerImage::run($content, $banner, UploadedFile::fake()->image('banner.jpg', 1200, 400));

    return PublishBanner::run($content, $banner);
}

it('drafts, publishes and shows a banner inside its schedule', function (): void {
    $banner = readyBanner();

    expect($banner->status)->toBe(BannerStatus::Published)
        ->and($banner->reference())->toStartWith('BN-')
        ->and(ListLiveBanners::run()->pluck('public_id')->all())->toBe([$banner->public_id]);

    $this->travel(31)->days();
    expect(ListLiveBanners::run())->toBeEmpty()->and($banner->hasExpired(now()))->toBeTrue();
});

it('shows a city banner only in its cities', function (): void {
    $banner = readyBanner(['طرابلس', 'مصراتة']);

    expect(ListLiveBanners::run(city: 'طرابلس')->pluck('public_id')->all())->toBe([$banner->public_id])
        ->and(ListLiveBanners::run(city: 'بنغازي'))->toBeEmpty()
        ->and(ListLiveBanners::run())->toBeEmpty();
});

it('refuses to publish without an image or after the schedule ended, and twice', function (): void {
    $content = staffMember(TayserRole::Content);
    $banner = SaveBanner::run($content, bannerDetails());

    expect(fn () => PublishBanner::run($content, $banner))->toThrow(fn (CatalogRefusal $r) => expect($r->reason)->toBe(CatalogRefusalReason::BannerNotPublishable));

    $live = readyBanner();
    expect(fn () => PublishBanner::run($content, $live))->toThrow(CatalogRefusal::class);
});

it('validates the title, schedule, image size and target', function (): void {
    $content = staffMember(TayserRole::Content);
    $banner = SaveBanner::run($content, bannerDetails());

    expect(fn () => SaveBanner::run($content, new BannerDetails('', Category::factory()->create(), now(), now()->addDay())))->toThrow(ValidationException::class)
        ->and(fn () => SaveBanner::run($content, new BannerDetails('عرض', Category::factory()->create(), now(), now()->subDay())))->toThrow(ValidationException::class)
        ->and(fn () => AttachBannerImage::run($content, $banner, UploadedFile::fake()->image('small.jpg', 600, 200)))->toThrow(ValidationException::class)
        ->and(fn () => SaveBanner::run($content, bannerDetails(Merchant::factory()->suspended()->create())))
        ->toThrow(fn (CatalogRefusal $r) => expect($r->reason)->toBe(CatalogRefusalReason::BannerTargetInvalid));
});

it('is withdrawn with a reason and can be edited', function (): void {
    $banner = readyBanner();
    $content = staffMember(TayserRole::Content);

    WithdrawBanner::run($content, $banner, 'انتهى العرض مبكراً');
    SaveBanner::run($content, new BannerDetails('عرض المكيفات', Category::factory()->create(), now(), now()->addDays(5)), $banner->fresh());

    expect($banner->fresh()?->status)->toBe(BannerStatus::Withdrawn)
        ->and($banner->fresh()?->title)->toBe('عرض المكيفات')
        ->and(ListLiveBanners::run())->toBeEmpty()
        ->and(fn () => WithdrawBanner::run($content, $banner, 'مرة ثانية'))->toThrow(CatalogRefusal::class);
});

it('is content-team work only', function (TayserRole|MerchantRole $role): void {
    expect(fn () => SaveBanner::run(staffMember($role), bannerDetails()))->toThrow(AuthorizationException::class);
})->with([TayserRole::Operations, TayserRole::Finance, MerchantRole::Owner]);
