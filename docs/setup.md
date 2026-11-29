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

## Browser smoke crawler

`npm run test:smoke` is the "no blank page, no 500, no console error" guard (`tests/browser-smoke/crawl.mjs`, Node + Playwright). It signs in through the real sign-in screens as the demo merchant owner, branch manager and seller, the bank manager, activation officer and collection officer, and the admin general manager and content role (the new-browser SMS code is read from `storage/logs/sms.log`). For each role it visits every GET page of the portal: the parameterless routes from `php artisan route:list`, every link of the shell navigation the server sends for that role, and routes with parameters filled from links found on the visited pages. It then visits each portal's public pages as a guest (sign-in, forgot password, the store application, the legal pages).

A page fails on an HTTP status of 500 or more (the page or any request it makes), a console error or uncaught exception, a missing or blank `<main>`, or visible text that is a raw translation key (`orders.empty_title`). A 403/404 means the role may not open the page and is listed as `refused`; a parameterised route no page links to is listed as `unreached`; downloads and JSON feeds are only checked for their status. It exits 1 on any failure and prints a Markdown table of them.

It starts nothing itself. Run it against a freshly seeded app with built assets:

```bash
php artisan migrate:fresh --seed && npm run build
php artisan serve --host=127.0.0.1 --port=8000   # in another terminal
SMOKE_BASE_URL=http://127.0.0.1:8000 npm run test:smoke
```

| Variable            | Default                                           | Purpose                                                                                                     |
| ------------------- | ------------------------------------------------- | ----------------------------------------------------------------------------------------------------------- |
| `SMOKE_BASE_URL`    | (required)                                        | The running app                                                                                             |
| `SMOKE_ROLES`       | all                                               | Comma-separated account keys from `tests/browser-smoke/lib/accounts.mjs`, plus `guest` for the public pages |
| `SMOKE_PASSWORD`    | `DEMO_PASSWORD` from `.env`                       | The demo password                                                                                           |
| `SMOKE_SMS_LOG`     | `storage/logs/sms.log`                            | Where the log SMS driver writes sign-in codes (the server must use `SMS_DRIVER=log`)                        |
| `SMOKE_ROUTES_JSON` | runs `php artisan route:list --json --method=GET` | A saved route list, for a server on another machine                                                         |
| `SMOKE_REPORT`      | none                                              | Also write every visited route and its result as JSON to this file                                          |
| `SMOKE_SETTLE_MS`   | `4000`                                            | How long to wait for network quiet after each page load                                                     |
| `SMOKE_CHROMIUM`    | Playwright's Chromium                             | A Chromium binary, e.g. `/opt/pw-browsers/chromium`                                                         |

It is a Node script rather than a Pest browser test because `pestphp/pest-plugin-browser` runs `./node_modules/.bin/playwright`, and the npm `playwright` package is not a project dependency; adding it is an owner decision. Playwright is resolved from Node's module path (a global install works).
