<?php

declare(strict_types=1);

namespace App\Enums\Replacements;

use App\Enums\Concerns\LabelledInReplacements;

/**
 * Why a store refuses a replacement («لماذا ترفض الاستبدال؟», MW-5.2 4169:73787) in Figma's order, plus sending a
 * request made after the 7 days to the manufacturer's agent («توجيه لضمان الوكيل», MW-5.4 4169:75290).
 */
enum ReplacementRejectionReason: string
{
    use LabelledInReplacements;

    case NoDefectFound = 'no_defect_found';
    case MisuseDamage = 'misuse_damage';
    case IncompleteOrAltered = 'incomplete_or_altered';
    case WindowExceeded = 'window_exceeded';
    case Other = 'other';
    case AgentWarranty = 'agent_warranty';

    /**
     * The reasons a store picks from the list, in Figma's order.
     *
     * @return list<self>
     */
    public static function merchantChoices(): array
    {
        return [self::NoDefectFound, self::MisuseDamage, self::IncompleteOrAltered, self::WindowExceeded, self::Other];
    }

    public function requiresNote(): bool
    {
        return $this === self::Other;
    }

    /**
     * A rejection after the product was inspected: the customer is sent the inspection photos.
     */
    public function needsInspectionPhotos(): bool
    {
        return in_array($this, [self::NoDefectFound, self::MisuseDamage, self::IncompleteOrAltered], true);
    }

    /**
     * Whether the customer may dispute it with Tayser's support (not a referral to the agent's warranty).
     */
    public function disputable(): bool
    {
        return $this !== self::AgentWarranty;
    }
}
