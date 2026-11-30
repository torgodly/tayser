<?php

declare(strict_types=1);

use App\Actions\Catalog\AnswerProductQuestion;
use App\Actions\Catalog\AskProductQuestion;
use App\Actions\Catalog\HideProductQuestion;
use App\Actions\Catalog\ListMerchantProductQuestions;
use App\Actions\Catalog\ListPublicProductQuestions;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Enums\Catalog\ProductQuestionStatus;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Events\Catalog\ProductQuestionAnswered;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\AuditEntry;
use App\Models\Product;
use App\Models\ProductQuestion;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Support\Catalog;
use Tests\Support\FakeShopper;

beforeEach(fn () => Storage::fake('local'));

function askedQuestion(?Product $product = null): ProductQuestion
{
    return AskProductQuestion::run(FakeShopper::named('سالم الورفلي'), $product ?? Catalog::product(Catalog::branch()), 'هل يدعم الشحن السريع؟');
}

it('stores only the abbreviated name of the asker', function (): void {
    $question = askedQuestion();

    expect($question->asker_display_name)->toBe('سالم ا.')
        ->and($question->status)->toBe(ProductQuestionStatus::Unanswered);
});

it('refuses questions on products customers cannot see, and empty questions', function (): void {
    expect(fn () => askedQuestion(Product::factory()->create()))->toThrow(fn (CatalogRefusal $r) => expect($r->reason)->toBe(CatalogRefusalReason::ProductNotVisible))
        ->and(fn () => AskProductQuestion::run(FakeShopper::named('نوال ر'), Catalog::product(Catalog::branch()), 'لا'))->toThrow(ValidationException::class);
});

it('publishes the answer under the store name and tells the asker', function (): void {
    Event::fake([ProductQuestionAnswered::class]);
    $question = askedQuestion();
    $seller = staffMember(MerchantRole::Seller, $question->product->merchant);

    AnswerProductQuestion::run($seller, $question, 'نعم، يدعم شحن 25 واط.');

    $public = ListPublicProductQuestions::run($question->product);
    expect($public)->toHaveCount(1)
        ->and($public[0])->toMatchArray(['asked_by' => 'سالم ا.', 'answer' => 'نعم، يدعم شحن 25 واط.', 'answered_by' => $question->product->merchant->trade_name])
        ->and((string) json_encode($public))->not->toContain('الورفلي');
    Event::assertDispatched(ProductQuestionAnswered::class);
});

it('keeps unanswered and hidden questions off the product page', function (): void {
    $product = Catalog::product(Catalog::branch());
    askedQuestion($product);
    $hidden = askedQuestion($product);
    $owner = staffMember(MerchantRole::Owner, $product->merchant);
    AnswerProductQuestion::run($owner, $hidden, 'رد');
    HideProductQuestion::run($owner, $hidden, 'سؤال عن طلب محدد، نُقل لمحادثة');

    expect(ListPublicProductQuestions::run($product))->toBe([])
        ->and(fn () => AnswerProductQuestion::run($owner, $hidden, 'رد آخر'))->toThrow(fn (CatalogRefusal $r) => expect($r->reason)->toBe(CatalogRefusalReason::QuestionHidden))
        ->and(AuditEntry::query()->where('event', AuditEvent::ProductQuestionHidden->value)->count())->toBe(1);
});

it('lets the store team answer, owners and managers or Tayser moderation hide, nobody else', function (): void {
    $question = askedQuestion();
    $merchant = $question->product->merchant;

    expect(fn () => AnswerProductQuestion::run(staffMember(MerchantRole::Owner), $question, 'رد'))->toThrow(AuthorizationException::class)
        ->and(fn () => AnswerProductQuestion::run(staffMember(TayserRole::Content), $question, 'رد'))->toThrow(AuthorizationException::class)
        ->and(fn () => HideProductQuestion::run(staffMember(MerchantRole::Seller, $merchant), $question, 'سبب كافٍ'))->toThrow(AuthorizationException::class)
        ->and(fn () => HideProductQuestion::run(staffMember(TayserRole::Finance), $question, 'سبب كافٍ'))->toThrow(AuthorizationException::class)
        ->and(HideProductQuestion::run(staffMember(TayserRole::Content), $question, 'سؤال مكرر')->isHidden())->toBeTrue()
        ->and(fn () => HideProductQuestion::run(staffMember(MerchantRole::Owner, $merchant), $question, 'مرة ثانية'))->toThrow(CatalogRefusal::class);
});

it('lists the store inbox, unanswered first, for the store only', function (): void {
    $product = Catalog::product(Catalog::branch());
    $answered = askedQuestion($product);
    $owner = staffMember(MerchantRole::Owner, $product->merchant);
    AnswerProductQuestion::run($owner, $answered, 'نعم');
    $open = askedQuestion($product);
    askedQuestion();

    expect(ListMerchantProductQuestions::run($owner, $product->merchant)->pluck('id')->all())->toBe([$open->id, $answered->id])
        ->and(ListMerchantProductQuestions::run($owner, $product->merchant, ProductQuestionStatus::Published)->total())->toBe(1)
        ->and(fn () => ListMerchantProductQuestions::run(staffMember(MerchantRole::Owner), $product->merchant))->toThrow(AuthorizationException::class);
});

it('lists questions asked in the same second newest first, the same way on every load', function (): void {
    $this->freezeSecond();
    $product = Catalog::product(Catalog::branch());
    $first = askedQuestion($product);
    $second = askedQuestion($product);

    expect(ListMerchantProductQuestions::run(staffMember(MerchantRole::Owner, $product->merchant), $product->merchant)->pluck('id')->all())
        ->toBe([$second->id, $first->id]);
});
