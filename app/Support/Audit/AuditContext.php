<?php

declare(strict_types=1);

namespace App\Support\Audit;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;

/**
 * Carries the request's IP address and user agent to audit entries, including from queued
 * jobs (Laravel Context is propagated to jobs). Hidden context is never written to logs.
 */
final class AuditContext
{
    private const string KEY = 'audit';

    public static function capture(Request $request): void
    {
        Context::addHidden(self::KEY, [
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
        ]);
    }

    /**
     * @return array{ip_address?: string|null, user_agent?: string}
     */
    public static function current(): array
    {
        /** @var array{ip_address?: string|null, user_agent?: string} $context */
        $context = Context::getHidden(self::KEY, []);

        return $context;
    }
}
