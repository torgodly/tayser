<?php

declare(strict_types=1);

namespace App\Actions\I18n;

use App\Enums\Locale;
use App\Models\User;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;
use Symfony\Component\HttpFoundation\Response;

/**
 * Stores a visitor's locale preference (on the user when signed in, in the session always).
 */
class SwitchLocale
{
    use AsAction;

    public function handle(?User $user, Locale $locale): void
    {
        $user?->forceFill(['locale' => $locale->value])->save();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return ['locale' => ['required', Rule::enum(Locale::class)]];
    }

    public function asController(ActionRequest $request): Response
    {
        $locale = Locale::from($request->string('locale')->toString());

        $this->handle($request->user(), $locale);
        $request->session()->put('locale', $locale->value);

        return Inertia::location(url()->previous());
    }
}
