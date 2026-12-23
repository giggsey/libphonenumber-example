<?php

declare(strict_types=1);

// To standard error, which is where Laravel Cloud reads an application's log from, unless
// LOG_CHANNEL says otherwise. Nothing is written to a file: the filesystem there does not last.
return [
    'default' => env('LOG_CHANNEL', 'stderr'),
];
