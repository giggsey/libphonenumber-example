<?php

declare(strict_types=1);

// There are no sessions: bootstrap/app.php takes the middleware out. This is for anything that
// asks for one regardless, so that it never looks for a database.
return [
    'driver' => 'array',
];
