<?php

declare(strict_types=1);

use App\Enums\Identity\MerchantRole;

it('sends security headers on web pages', function (): void {
    $response = $this->get(route('home'))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

    expect($response->headers->get('Content-Security-Policy-Report-Only'))->toContain("'nonce-")
        ->toContain("frame-ancestors 'none'");
});

it('keeps signed-in pages out of shared caches', function (): void {
    $this->actingAs(staffMember(MerchantRole::Seller))
        ->get(route('merchant.dashboard'))
        ->assertHeader('Cache-Control', 'no-store, private');
});

it('adds HSTS on HTTPS only', function (): void {
    $this->get('https://localhost/')->assertHeader('Strict-Transport-Security', 'max-age=63072000; includeSubDomains');
    $this->get('http://localhost/')->assertHeaderMissing('Strict-Transport-Security');
});
