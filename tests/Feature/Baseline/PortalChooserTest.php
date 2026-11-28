<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;

it('shows the portal chooser at the root', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('portal-chooser')
            ->where('portal', null)
            ->where('auth.user', null));
});
