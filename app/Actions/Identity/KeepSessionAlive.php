<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use Illuminate\Http\Response;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * A no-op the browser calls (at most once a minute) while the user is active, so the server's
 * idle clock (the `portal.idle` middleware on this route) sees typing that sends no request.
 */
class KeepSessionAlive
{
    use AsAction;

    public function handle(): void {}

    public function asController(): Response
    {
        $this->handle();

        return response()->noContent();
    }
}
