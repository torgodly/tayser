<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Replays the first successful response when a client retries with the same Idempotency-Key.
 *
 * @see .ai/skills/laravel-api/references/errors-and-idempotency.md#idempotency-keys
 */
class EnsureIdempotency
{
    private const KEY_PATTERN = '/^[A-Za-z0-9_-]{16,128}$/';

    private const REPLAY_TTL_HOURS = 24;

    private const LOCK_SECONDS = 30;

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $key = trim((string) $request->header('Idempotency-Key'), '"');

        if (preg_match(self::KEY_PATTERN, $key) !== 1) {
            return $this->problem(400, 'idempotency_key_missing', __('Send a unique Idempotency-Key header (16 to 128 letters, digits, - or _).'));
        }

        $scope = 'idempotency:'.hash('sha256', implode('|', [$request->user()?->getAuthIdentifier(), $request->route()?->getName(), $key]));
        $lock = Cache::lock($scope.':lock', self::LOCK_SECONDS);

        if (! $lock->get()) {
            return $this->problem(409, 'idempotency_request_in_progress', __('A request with this Idempotency-Key is still being processed.'));
        }

        try {
            return $this->replayOrRun($request, $next, $scope);
        } finally {
            $lock->release();
        }
    }

    /** @param Closure(Request): Response $next */
    private function replayOrRun(Request $request, Closure $next, string $scope): Response
    {
        $fingerprint = hash('sha256', $request->method().'|'.$request->path().'|'.$request->getContent());

        /** @var array{fingerprint: string, status: int, headers: array<string, list<string|null>>, body: string}|null $stored */
        $stored = Cache::get($scope);

        if ($stored !== null) {
            return $stored['fingerprint'] === $fingerprint
                ? response($stored['body'], $stored['status'], $stored['headers'])->header('Idempotent-Replayed', 'true')
                : $this->problem(422, 'idempotency_key_reused', __('This Idempotency-Key was already used with a different request.'));
        }

        $response = $next($request);

        if ($response->isSuccessful()) { // errors are not stored, so a corrected retry runs again
            Cache::put($scope, [
                'fingerprint' => $fingerprint,
                'status' => $response->getStatusCode(),
                'headers' => array_intersect_key($response->headers->all(), array_flip(['content-type', 'location'])),
                'body' => (string) $response->getContent(),
            ], now()->addHours(self::REPLAY_TTL_HOURS));
        }

        return $response;
    }

    private function problem(int $status, string $code, string $message): Response
    {
        return response()->json(['message' => $message, 'code' => $code], $status);
    }
}
