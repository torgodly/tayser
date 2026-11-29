<?php

declare(strict_types=1);

namespace App\Support\Sales;

use App\Data\Sales\SaleLine;
use App\Models\Merchant;
use App\Models\ProductVariant;
use App\Models\SaleSession;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Builds a seller's cart lines from the page's input (variant public ids), only from the seller's own store: a
 * variant of another store answers 404.
 */
final class SaleLines
{
    /**
     * @param  list<array{variant: string, quantity: int}>  $input
     * @return list<SaleLine>
     */
    public static function fromInput(Merchant $merchant, array $input): array
    {
        $variants = ProductVariant::query()->whereIn('public_id', array_column($input, 'variant'))
            ->whereHas('product', fn ($product) => $product->whereBelongsTo($merchant))
            ->get()->keyBy('public_id');

        return array_map(function (array $line) use ($variants): SaleLine {
            $variant = $variants->get($line['variant']) ?? throw (new ModelNotFoundException)->setModel(ProductVariant::class);

            return new SaleLine($variant, $line['quantity']);
        }, $input);
    }

    /**
     * A session's cart again as lines (to send an expired sale once more).
     *
     * @return list<SaleLine>
     */
    public static function ofSession(SaleSession $session): array
    {
        $variants = ProductVariant::query()->findMany(array_column($session->cart, 'variant_id'))->keyBy('id');

        return array_map(
            fn (array $line): SaleLine => new SaleLine($variants->get($line['variant_id']) ?? throw (new ModelNotFoundException)->setModel(ProductVariant::class), $line['quantity']),
            $session->cart,
        );
    }
}
