<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Activation\DocumentRequestStatus;
use App\Enums\Activation\DocumentType;
use App\Models\Concerns\HasPublicId;
use Database\Factories\DocumentRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A document the officer asked the customer for (B-2.3): uploaded within 5 days or expired; the
 * deadline can be extended once by 2 days. The file lives on the private disk.
 *
 * @property int $id
 * @property string $public_id
 * @property int $activation_request_id
 * @property DocumentType $type
 * @property string|null $note
 * @property int $requested_by_id
 * @property DocumentRequestStatus $status
 * @property Carbon $due_at
 * @property Carbon|null $extended_at
 * @property string|null $file_disk
 * @property string|null $file_path
 * @property string|null $file_name
 * @property string|null $file_mime
 * @property int|null $file_size
 * @property Carbon|null $uploaded_at
 * @property Carbon|null $expired_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable(['type', 'note', 'status', 'due_at'])]
#[Hidden(['id', 'activation_request_id', 'requested_by_id', 'file_disk', 'file_path', 'file_name'])]
#[RouteKey('public_id')]
class DocumentRequest extends Model
{
    /** @use HasFactory<DocumentRequestFactory> */
    use HasFactory, HasPublicId;

    public const int UPLOAD_DAYS = 5;

    public const int EXTENSION_DAYS = 2;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'note' => null,
        'status' => 'requested',
        'extended_at' => null,
        'file_disk' => null,
        'file_path' => null,
        'file_name' => null,
        'file_mime' => null,
        'file_size' => null,
        'uploaded_at' => null,
        'expired_at' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => DocumentType::class,
            'status' => DocumentRequestStatus::class,
            'file_size' => 'integer',
            'due_at' => 'datetime',
            'extended_at' => 'datetime',
            'uploaded_at' => 'datetime',
            'expired_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ActivationRequest, $this>
     */
    public function activationRequest(): BelongsTo
    {
        return $this->belongsTo(ActivationRequest::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_id');
    }

    public function wasExtended(): bool
    {
        return $this->extended_at !== null;
    }
}
