<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A test-only business record that ledger postings can name as their source, standing in for the
 * installments, orders, transfers, invoices and payments the later domains will provide.
 *
 * @property int $id
 * @property string $label
 */
final class FakeLedgerSource extends Model
{
    public const string ALIAS = 'fake_ledger_source';

    public $timestamps = false;

    protected $guarded = [];

    /**
     * Creates a source, preparing its table and morph alias on first use in a test.
     */
    public static function record(string $label = 'source'): self
    {
        Relation::morphMap([self::ALIAS => self::class]);

        if (! Schema::hasTable('fake_ledger_sources')) {
            Schema::create('fake_ledger_sources', function (Blueprint $table): void {
                $table->id();
                $table->string('label');
            });
        }

        return self::query()->create(['label' => $label]);
    }
}
