<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\IsOrganization;
use App\Models\Contracts\Organization;
use Database\Factories\TayserOrganizationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Tayser itself: a single organization row, so Tayser staff belong to an organization like everyone else.
 *
 * @property int $id
 * @property string $public_id
 * @property string $name
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable(['name'])]
#[RouteKey('public_id')]
class TayserOrganization extends Model implements Organization
{
    /** @use HasFactory<TayserOrganizationFactory> */
    use HasFactory, HasPublicId, IsOrganization;

    public function displayName(): string
    {
        return $this->name;
    }

    /**
     * The one Tayser organization row.
     */
    public static function current(): self
    {
        return self::query()->sole();
    }
}
