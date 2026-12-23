<?php

declare(strict_types=1);

// Nothing is cached by the application itself. Whatever asks for a cache gets one that lasts for
// the request, rather than the database Laravel would otherwise reach for.
return [
    'default' => env('CACHE_STORE', 'array'),

    // The one thing that has to be remembered from one request to the next is how many each
    // visitor has made lately: see routes/web.php. That goes in files under storage/.
    'limiter' => env('CACHE_LIMITER', 'file'),
];
