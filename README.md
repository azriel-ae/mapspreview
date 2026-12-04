# Placefolio

Placefolio is a small, privacy-conscious organizer for Google Maps place links and manually uploaded photos. It reads supported Maps URL details locally and lets the same browser session organize photo files the operator has permission to save. It does **not** scrape Maps, open submitted links automatically, download customer photos from Google, or call Google Places, Gemini, or Wikimedia photo APIs. No Google API key, Google login, or Google billing is required.

## Requirements

- PHP 8.3+ with PDO MySQL, mbstring, and fileinfo
- MySQL 8+ for saved galleries
- PHP file uploads enabled; configure `upload_max_filesize=8M` and `post_max_size=10M`
- Apache with `mod_rewrite` or Nginx/PHP-FPM, with the document root set to `public/`

## Local run

See [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md) for the complete PHP/MySQL and server setup. phpMyAdmin is optional and is only used to administer MySQL; Placefolio connects directly to MySQL using `.env`.

```sh
cp .env.example .env
# Set DB_HOST, DB_PORT, DB_NAME, DB_USER, and DB_PASSWORD in .env.
php bin/migrate.php --check
php bin/migrate.php
php -S 127.0.0.1:8080 -t public public/index.php
```

Open `http://127.0.0.1:8080`. The PHP built-in server is for local development only. Keep `.env`, `app/`, `database/`, and `storage/` outside the public web root. Do not use an empty-password MySQL root account on a public server.

## How photos work

1. Paste a supported Google Maps link. Placefolio parses information embedded in the URL without visiting Google or following short links.
2. Use the **Buka Google Maps** link to review the place in your browser.
3. Select a local JPG, PNG, or WebP file to add to the gallery. You must confirm that you have the right or permission to store it.

Photos are stored under the private `storage/manual-photos/` directory, outside `public/`, and served only to the browser session that created the gallery. Placefolio allows up to 8 MB per image, 30 images, and 100 MB per gallery. Users can download their manual uploads back to their own device or delete them from the gallery. Google Maps photos are never fetched or copied by Placefolio; Gemini is not involved in retrieving images.

Projects are temporary and can expire after up to seven days. The cleanup command removes expired photo metadata and files when it runs. Download photos to your own device if you need a longer-term copy. The server process needs write permission to `storage/`; uploaded files are excluded from Git by `.gitignore`.

## Privacy and security

- Anonymous galleries are scoped to the browser session that created them; there is no user account or sign-in.
- Uploads require a CSRF token and a rights confirmation. The server verifies file signatures and allows only JPEG, PNG, and WebP; SVG and other active formats are rejected.
- Photo retrieval and deletion require the owning session. Uploaded images are not placed directly in the public document root.
- The Maps URL parser does not send requests to Google or other photo sources. Google Maps is opened only if the user clicks the external link.
- Review `/terms` and `/privacy` before any public deployment; adapt retention and privacy details to the actual host.

## Tests and operations

- Dependency-free unit tests: `php tests/run.php`.
- MySQL integration tests: use only the disposable database `placefolio_test`; the test intentionally refuses other database names.
- Schema preflight: `php bin/migrate.php --check`.
- Temporary data cleanup: schedule `cd /path/to/mapspreview && php bin/cleanup.php` daily and provide the same database environment as the app.
- Health check: `GET /_health`.

See [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md) for database privileges, upload limits, storage permissions, and cleanup setup.
