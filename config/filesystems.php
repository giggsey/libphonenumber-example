<?php

declare(strict_types=1);

// The demo stores no files. Laravel would otherwise add an address under /storage for handing
// out the ones on its local disk.
return [
    'disks' => [
        'local' => [
            'driver' => 'local',
            'root' => storage_path('app'),
            'serve' => false,
            'throw' => false,
            'report' => false,
        ],
    ],
];
