<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Enums\Governance\SensitiveField;
use App\Models\Contracts\HasSensitiveFields;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Test subject with masked fields until Phase 1 brings the Customer: it lets one organization
 * reveal its fields, like a customer lets its own bank.
 *
 * @property int $id
 * @property int $visible_to_organization_id
 * @property string $national_id
 */
#[Fillable(['visible_to_organization_id', 'national_id'])]
final class FakeSensitiveSubject extends Model implements HasSensitiveFields
{
    protected $table = 'fake_sensitive_subjects';

    public $timestamps = false;

    public static function prepare(): void
    {
        Relation::morphMap(['fake_sensitive_subject' => self::class]);

        Schema::create('fake_sensitive_subjects', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('visible_to_organization_id');
            $table->string('national_id');
        });
    }

    public function allowsSensitiveRevealTo(User $viewer, SensitiveField $field): bool
    {
        return $viewer->organization_id === $this->visible_to_organization_id;
    }
}
