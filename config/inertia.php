<?php

// Only what differs from the package's own config, see vendor/inertiajs/inertia-laravel/config/inertia.php.
return [
    // The pages are rendered in the browser. Server-side rendering would need a Node process next to the app.
    'ssr' => [
        'enabled' => false,
    ],

    // The browser's history keeps the data of the pages that were visited. It is encrypted, and the key is thrown away
    // when someone logs out, so that the back button does not show a member's data to the next person on the computer.
    'history' => [
        'encrypt' => true,
    ],
];
