<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Models\Contracts\LimitIncreaseSource;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An over-limit cart stand-in until the Orders domain lands (MW-8.1 «سلة TS-10482»).
 *
 * @property int $id
 * @property int $merchant_id
 * @property int $customer_id
 * @property string $reference
 */
#[Fillable(['merchant_id', 'customer_id', 'reference'])]
final class FakeLimitSource extends Model implements LimitIncreaseSource
{
    protected $table = 'fake_limit_sources';

    public $timestamps = false;

    public static function prepare(): void
    {
        Relation::morphMap(['fake_limit_source' => self::class]);

        if (! Schema::hasTable('fake_limit_sources')) {
            Schema::create('fake_limit_sources', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('merchant_id');
                $table->unsignedBigInteger('customer_id');
                $table->string('reference');
            });
        }
    }

    public static function cart(int $merchantId, Customer $customer, string $reference = 'TS-10482'): self
    {
        self::prepare();

        return self::query()->create(['merchant_id' => $merchantId, 'customer_id' => $customer->id, 'reference' => $reference]);
    }

    public function limitIncreaseMerchantId(): int
    {
        return $this->merchant_id;
    }

    public function isForCustomer(Customer $customer): bool
    {
        return $this->customer_id === $customer->id;
    }

    public function limitIncreaseReference(): string
    {
        return $this->reference;
    }
}
