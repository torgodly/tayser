<?php

declare(strict_types=1);

namespace App\Data\Organizations;

use App\Enums\Organizations\BranchAcceptanceMode;

/**
 * A branch's settings (MW-11.1, MW-11.3): name, address, city, working hours, the after-hours
 * auto-reply, how it accepts orders and how many hours it has to answer.
 */
final readonly class BranchDetails
{
    use ValidatesItself;

    public function __construct(
        public string $name,
        public string $address,
        public string $city,
        public WorkingHours $workingHours,
        public bool $afterHoursReplyEnabled = false,
        public ?string $afterHoursReply = null,
        public BranchAcceptanceMode $acceptanceMode = BranchAcceptanceMode::Manual,
        public int $responseHours = 24,
    ) {}

    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:60'],
            'after_hours_reply_enabled' => ['boolean'],
            'after_hours_reply' => ['nullable', 'required_if_accepted:after_hours_reply_enabled', 'string', 'max:500'],
            'response_hours' => ['required', 'integer', 'between:1,72'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $reply = $this->afterHoursReply === null || trim($this->afterHoursReply) === '' ? null : trim($this->afterHoursReply);

        return [
            'name' => trim($this->name),
            'address' => trim($this->address),
            'city' => trim($this->city),
            'working_hours' => $this->workingHours->toArray(),
            'after_hours_reply_enabled' => $this->afterHoursReplyEnabled,
            'after_hours_reply' => $reply,
            'acceptance_mode' => $this->acceptanceMode,
            'response_hours' => $this->responseHours,
        ];
    }
}
