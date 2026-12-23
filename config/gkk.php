<?php

return [
    'new-member-receivers' => env('NEW_MEMBER_RECEIVERS'),

    // Blocks every database query and shows a maintenance page, while pages that don't need the database keep
    // working. For work on the database, such as moving it (see docs/hosting.md).
    'database-maintenance' => (bool) env('DATABASE_MAINTENANCE', false),

    // Off until it is tested. See docs/cleaning.md.
    'cleaning-reminders' => (bool) env('CLEANING_REMINDERS_ENABLED', false),

    // Who can get push notifications: "all", or the email addresses of those who test them, separated by commas.
    // Nobody when it is empty. See docs/notifications.md.
    'push-notifications-for' => env('PUSH_NOTIFICATIONS_FOR'),
];
