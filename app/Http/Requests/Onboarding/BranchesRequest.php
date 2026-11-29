<?php

declare(strict_types=1);

namespace App\Http\Requests\Onboarding;

use App\Data\Organizations\BranchDraft;
use Illuminate\Foundation\Http\FormRequest;

/**
 * MW-0.4 step 4: the whole branch list, at least one.
 */
class BranchesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return BranchDraft::rules();
    }

    /**
     * @return list<BranchDraft>
     */
    public function branches(): array
    {
        /** @var list<array{name: string, address: string, city: string}> $rows */
        $rows = array_values((array) $this->validated('branches'));

        return array_map(fn (array $row): BranchDraft => new BranchDraft($row['name'], $row['address'], $row['city']), $rows);
    }
}
