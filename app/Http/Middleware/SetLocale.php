<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\Locale;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Picks the request locale from the user, the session, the browser, then the app default.
 */
class SetLocale
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        self::apply($request);

        return $next($request);
    }

    /**
     * Sets the request's locale. Also used where a response is built before this middleware ran (a throttled route
     * refuses ahead of it, bootstrap/app.php).
     */
    public static function apply(Request $request): void
    {
        $locale = Locale::tryFrom((string) $request->user()?->locale)
            ?? Locale::tryFrom((string) ($request->hasSession() ? $request->session()->get('locale') : null))
            ?? self::browserLocale($request)
            ?? Locale::from((string) config('app.locale'));

        App::setLocale($locale->value);
    }

    /**
     * The first supported locale the browser lists, ignoring region suffixes (ar-LY → ar).
     */
    private static function browserLocale(Request $request): ?Locale
    {
        foreach ($request->getLanguages() as $language) {
            $locale = Locale::tryFrom(strtolower(strtok($language, '_-') ?: ''));

            if ($locale !== null) {
                return $locale;
            }
        }

        return null;
    }
}
