/** The URL slug of each application step, in order (App\Http\Onboarding\StepPage). */
export const STEP_SLUGS = [
    'commercial-register',
    'business',
    'owner-passport',
    'branches',
    'documents',
    'transfer-account',
    'sales-settings',
    'review',
] as const;

export type StepSlug = (typeof STEP_SLUGS)[number];

/** The slug of a 1-based step number (1–8). */
export function stepSlug(step: number): StepSlug {
    return STEP_SLUGS[Math.min(Math.max(step, 1), STEP_SLUGS.length) - 1];
}
