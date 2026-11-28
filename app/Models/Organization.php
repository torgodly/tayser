<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Organizations\OrganizationType;
use Database\Factories\OrganizationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The organization registry row; never exposed. Concrete organizations share its id.
 *
 * @property int $id
 * @property OrganizationType $type
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable(['type'])]
class Organization extends Model
{
    /** @use HasFactory<OrganizationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['type' => OrganizationType::class];
    }
}
