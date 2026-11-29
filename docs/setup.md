# Environment setup notes

What a server (or a local machine) needs beyond `.env.example`. Keep this short; architecture lives in `docs/decisions/`.

## PHP upload limits

Store-application documents (MW-0.4 steps 1, 3 and 5) are PDF, JPEG or PNG files of **up to 10 MB** (ADR 0006 §6). The browser refuses a larger file or another type before uploading, and the server checks again by content. PHP must still let a 10 MB file through, with room for the multipart envelope:

```ini
; php.ini (or the PHP-FPM pool / Laravel Cloud PHP settings)
upload_max_filesize = 12M
post_max_size = 12M
```

With lower limits a valid file fails: below `upload_max_filesize` the upload comes back as «تعذّر رفع الملف…» on the document row; above `post_max_size` the app answers with the same row error («الملف أكبر من 10 ميغابايت…») instead of a raw 413 (`PostTooLargeException` is rendered as a field error for Inertia requests in `bootstrap/app.php`). Keep `display_errors = Off` in production: with it on, PHP prints its own "POST Content-Length exceeds the limit" warning before the app runs.

`php artisan serve` does not pass `-d` options to the PHP server it starts. Locally, set the limits in `php.ini`, or start the built-in server from `public/` yourself:

```bash
cd public && php -d upload_max_filesize=12M -d post_max_size=12M -S 127.0.0.1:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
```

## Support phone

`SUPPORT_PHONE` is the Tayser support number offered as «تواصل مع الدعم» on the public result screens (locked account, register already registered, expired invitation…). The button is hidden while it is empty, so set it in every environment. `.env.example` ships a realistic placeholder (`021 334 4455`); replace it with the real number before launch.

## Rate limits

Sending codes (`otp-send`) is limited per session and IP (3 a minute), per IP (20 a minute, because offices and mobile carriers put many people behind one address), and per session and per number (10 an hour). A throttled screen shows an inline message with the wait, in the user's language.
