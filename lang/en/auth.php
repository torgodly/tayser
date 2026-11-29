<?php

declare(strict_types=1);

/*
 * Only the app's own keys; Laravel's defaults for this file still load underneath.
 */
return [
    // A throttled Inertia request (bootstrap/app.php): inline, with the wait (QA MW0-4).
    'throttled_seconds' => '{1} Too many attempts. Try again in a second.|[2,*] Too many attempts. Try again in :count seconds.',
    'throttled_minutes' => '{1} Too many attempts. Try again in a minute.|[2,*] Too many attempts. Try again in :count minutes.',
    // An upload bigger than the server accepts (PostTooLargeException), as a field error (QA MW0-3).
    'too_large' => 'The file is larger than :size MB. Choose a smaller file.',
];
