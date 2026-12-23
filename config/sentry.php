<?php

declare(strict_types=1);

use App\Library;

// Nothing is sent to Sentry until SENTRY_LARAVEL_DSN is set. Everything not named here is as the
// package has it.
return [
    // So that an error says which release of the library it happened on
    'release' => 'libphonenumber-for-php@' . Library::version(),

    // The package's setup checklist has been gone through, and this is the outcome: errors only.
    // Traces and logs stay off, because they would send Sentry the address of ordinary requests,
    // and with it the numbers people look up. SENTRY_TRACES_SAMPLE_RATE turns traces on.
    'agent_setup_complete' => true,
];
