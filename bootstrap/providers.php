<?php

use App\Providers\AppServiceProvider;
use App\Providers\MessagingServiceProvider;
use App\Providers\RateLimitServiceProvider;

return [
    AppServiceProvider::class,
    MessagingServiceProvider::class,
    RateLimitServiceProvider::class,
];
