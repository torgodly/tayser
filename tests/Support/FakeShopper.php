<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Models\Contracts\Shopper;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A customer stand-in until the Customers domain lands: it asks questions and reports products.
 *
 * @property int $id
 * @property string $full_name
 */
#[Fillable(['full_name'])]
final class FakeShopper extends Model implements Shopper
{
    protected $table = 'fake_shoppers';

    public $timestamps = false;

    public static function prepare(): void
    {
        Relation::morphMap(['fake_shopper' => self::class]);

        if (! Schema::hasTable('fake_shoppers')) {
            Schema::create('fake_shoppers', function (Blueprint $table): void {
                $table->id();
                $table->string('full_name');
            });
        }
    }

    public static function named(string $fullName): self
    {
        self::prepare();

        return self::query()->create(['full_name' => $fullName]);
    }

    public function shopperDisplayName(): string
    {
        [$first, $last] = array_pad(explode(' ', $this->full_name, 2), 2, '');

        return trim($first.' '.mb_substr($last, 0, 1).($last === '' ? '' : '.'));
    }
}
