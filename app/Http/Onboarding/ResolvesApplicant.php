<?php

declare(strict_types=1);

namespace App\Http\Onboarding;

use App\Actions\Organizations\SendApplicantCode;
use App\Actions\Organizations\ShowApplicantApplication;
use App\Enums\Identity\OtpPurpose;
use App\Enums\Organizations\ApplicationStepPage;
use App\Enums\Organizations\OnboardingRefusalReason;
use App\Exceptions\Identity\OtpResendTooSoon;
use App\Exceptions\Organizations\OnboardingRefused;
use App\States\Organizations\Approved;
use Closure;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Applicant pages and steps need a verified phone in this session: without one the browser goes
 * back to step 0.1; with an application that can no longer be edited it goes to the landing page.
 */
trait ResolvesApplicant
{
    protected function applicant(Request $request, bool $editable = false): ApplicantContext
    {
        $context = ApplicantSession::current($request->session());

        if ($context === null) {
            throw new HttpResponseException(redirect()->route('merchant.apply'));
        }

        if ($editable && ! $context->application->status->isEditable()) {
            throw new HttpResponseException(redirect()->route('merchant.application'));
        }

        return $context;
    }

    /**
     * The verified applicant of an approved application (MW-0.5); any other state goes to the landing page.
     */
    protected function approvedApplicant(Request $request): ApplicantContext
    {
        $context = $this->applicant($request);

        if (! $context->application->status instanceof Approved) {
            throw new HttpResponseException(redirect()->route('merchant.application'));
        }

        return $context;
    }

    /**
     * @return array<string, mixed>
     */
    protected function applicationProps(ApplicantContext $context): array
    {
        return ShowApplicantApplication::run($context->applicant, $context->application);
    }

    /**
     * Back to the step with the refusal that its result screen explains.
     *
     * @param  array<string, string|null>  $context
     */
    protected function refused(ApplicationStepPage $step, string $reason, array $context = []): RedirectResponse
    {
        return redirect()->route('merchant.application.step', $step)
            ->with('status', $reason)
            ->with('onboarding_refusal', ['reason' => $reason, ...$context]);
    }

    protected function nextStep(ApplicationStepPage $step): RedirectResponse
    {
        return redirect()->route('merchant.application.step', $step->next());
    }

    /**
     * Rethrows any refusal other than the one with its own screen (it becomes a field error centrally).
     */
    protected function expect(OnboardingRefused $refused, OnboardingRefusalReason $expected): void
    {
        if ($refused->reason !== $expected) {
            throw $refused;
        }
    }

    /**
     * Back to the step with what the photo reader proposed, or with «تعذّرت القراءة».
     *
     * @param  Closure(): array<string, string|null>  $reading
     */
    protected function read(ApplicationStepPage $step, Closure $reading): RedirectResponse
    {
        try {
            $values = collect($reading())
                ->filter(fn (?string $value): bool => $value !== null && $value !== '')
                ->mapWithKeys(fn (string $value, string $field): array => [Str::snake($field) => $value])
                ->all();
        } catch (OnboardingRefused $refused) {
            $this->expect($refused, OnboardingRefusalReason::DocumentUnreadable);

            return $this->refused($step, $refused->reason->value);
        }

        return redirect()->route('merchant.application.step', $step)
            ->with('status', $values === [] ? 'document_stored' : 'document_read')
            ->with('onboarding_reading', $values);
    }

    /**
     * Texts the owner the code of an application step (submission or agreement); while the previous
     * code may not be replaced yet (45 s), that code stays the one to enter.
     */
    protected function issueCode(Request $request, ApplicantContext $context, OtpPurpose $purpose): void
    {
        try {
            $challenge = SendApplicantCode::run($context->applicant, $context->application, $purpose);
            ApplicantSession::codeSent($request->session(), $purpose, $challenge->resend_available_at);
        } catch (OtpResendTooSoon $tooSoon) {
            ApplicantSession::codeSent($request->session(), $purpose, now()->addSeconds($tooSoon->secondsLeft));
        }
    }
}
