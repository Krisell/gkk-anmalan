<?php

// Push notifications (see docs/notifications.md). The rest of the settings are the package's own.
return [
    // The keys that identify the site to Apple's, Google's and Mozilla's push services. When they are replaced,
    // everyone has to turn the notifications on again.
    'vapid' => [
        // Whom the push services can contact. Apple refuses the notifications if it is not a real address.
        'subject' => 'https://goteborgkk.se',
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        'pem_file' => null,
    ],

    // The default connection.
    'database_connection' => null,
];
