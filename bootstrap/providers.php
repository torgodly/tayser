<?php

declare(strict_types=1);

use App\Providers\AppServiceProvider;
use App\Providers\CollectionsServiceProvider;
use App\Providers\FortifyServiceProvider;
use App\Providers\RateLimitServiceProvider;

return [
    AppServiceProvider::class,
    CollectionsServiceProvider::class,
    FortifyServiceProvider::class,
    RateLimitServiceProvider::class,
];
