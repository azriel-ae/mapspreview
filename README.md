# Placefolio

Placefolio is a privacy-conscious location-link organizer with a no-key Wikimedia Commons geotag search and an optional official Google Places photo preview. It parses supported Maps URLs locally and does **not** scrape Google Maps, follow short links, bypass access controls, save Google photos, or provide Google photo downloads. Commons images are a separate source and are never presented as Google review photos. The official Google API provider is disabled by default and requires an explicit server-side key, billing, and a positive local monthly request cap.

## Requirements

- PHP 8.3+ with PDO, PDO MySQL, and mbstring
- MySQL 8+ for persistence
- Outbound HTTPS access to Wikimedia Commons for geotag search
- Apache with `mod_rewrite` or Nginx/PHP-FPM, with the web root set to `public/`

## Local run and deployment readiness

See [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md) for all environment variables, local PHP/MySQL setup, web-server configuration, health checks, and operations. No hosting provider has been selected or provisioned.

phpMyAdmin is optional and is not an application dependency. Placefolio connects directly to MySQL using the `DB_*` settings in `.env`; if you use phpMyAdmin, use it to create the `maps` database and the dedicated `maps_app` user described in the deployment guide. Do not use the phpMyAdmin administrator/root login as the app's database account.

Quick start on a machine with PHP and MySQL already installed:

```sh
cp .env.example .env
# Set DB_HOST, DB_PORT, DB_NAME, DB_USER, and DB_PASSWORD in .env.
php bin/migrate.php --check
php bin/migrate.php
php -S 127.0.0.1:8080 -t public public/index.php
```

Open `http://127.0.0.1:8080`. The PHP built-in server is for local development only. For production, use Apache or Nginx/PHP-FPM with the document root fixed at `public/`, HTTPS enabled, and `APP_SESSION_SECURE=true`. Never publish the repository root, `.env`, `app/`, `database/`, or `storage/` directly.

Run dependency-free tests with `php tests/run.php`. The optional MySQL integration test requires a disposable database named `placefolio_test` and refuses any other database name. Temporary-workspace cleanup is a separate CLI task; see the deployment guide for scheduling it.

The app fails closed when configured persistence is unavailable. Without database configuration, the resolver can preview a parsed location for the current request, but project persistence, database-backed rate limiting, and Google Places quota accounting are unavailable. In production, `/_health` returns 503 unless the database and core schema are reachable. A separate per-anonymous-session cap limits Commons searches to six per minute; this is not a global API quota. No Google API request is activated by default.

## Wikimedia Commons photos (default)

When a submitted Maps URL contains valid coordinates, Placefolio queries the official Wikimedia Commons API for geotagged files within 1 km. The query is limited to 12 candidate files and the gallery displays at most 8 that pass Placefolio's checks. No Google account, Google API key, or Google billing setup is needed for this source. The API may still impose its own usage limits, and Placefolio does not promise unlimited service or availability.

The provider only displays files with a safe HTTPS thumbnail and file-page URL, a creator attribution, and a recognized CC BY, CC BY-SA, CC0, or public-domain marker. The gallery shows the creator, license, file page, and distance computed from the Commons geotag. “View file and download options” opens the Commons file page; download/reuse remains subject to that file's license. Placefolio does not mirror image bytes. Geotagged contributions may be sparse, imprecise, or unrelated to the requested POI, so Commons results are not Google Maps reviews and should be checked on their source page.

See [`docs/PHOTO-SOURCE-OPTIONS.md`](docs/PHOTO-SOURCE-OPTIONS.md) for the researched source comparison and official API examples. Privacy and terms pages disclose that coordinates are sent server-to-server to Wikimedia and that thumbnails load directly from Wikimedia hosts.

## Optional official Google Places photos

Visitors do not need Google sign-in. Only the site operator needs a Google Cloud project, Places API (New) enabled, an API key restricted to Places API and the deployment IP, and billing enabled to opt in. Put the key only in `.env`; do not paste it into chat or commit it. Set `GOOGLE_PLACES_ENABLED=true`, `GOOGLE_PLACES_MONTHLY_API_REQUEST_LIMIT` to a positive number, and optionally lower `GOOGLE_PLACES_MAX_PHOTOS_PER_PLACE` (default 3). A zero cap is the default and blocks every Google API request. The local cap reserves one unit before every Place Details lookup and each photo media request, so it is deliberately stricter than counting photos alone and is not a billing-account usage meter.

When the operator enables Google, that search uses Google Places only: Commons results are not mixed into the gallery and are not used as a fallback if Google fails. The app shows an empty/error state instead; it never falls back to scraping. Google may return user-contributed place photos, but the API does not guarantee that every customer review photo shown in Maps is available.

Google Maps Platform requires billing to be enabled even when requests remain within free usage. On the global price list checked 2026-12-02, the Place Details request's `photos` field is in the Enterprise + Atmosphere SKU, with 1,000 monthly no-cost events then US$25 per 1,000; each successful Place Photos (New) request has a separate 1,000-event no-cost cap then costs US$7 per 1,000. A Placefolio lookup can use one Details request plus one request per returned photo, and free usage is shared with other projects linked to the billing account. The app's local request counter cannot guarantee a zero bill. Set independent Cloud quotas/budgets before enabling the API. Photos are previews with required Google Maps/author attribution, are not persisted, and cannot be downloaded through Placefolio. API results may not include every image visible in Google Maps. See [Place Photos docs](https://developers.google.com/maps/documentation/places/web-service/place-photos), [Place Details field pricing](https://developers.google.com/maps/documentation/places/web-service/data-fields), [Places policies](https://developers.google.com/maps/documentation/places/web-service/policies), and [current pricing](https://developers.google.com/maps/billing-and-pricing/pricing).

## Current functionality and limits

- Accepts allowlisted Google Maps URL forms, extracts coordinates, Place IDs, and visible search/place labels without fetching submitted URLs.
- Recognizes Google Maps short-link hosts but does not expand them; provide a full URL containing coordinates to use Commons.
- Creates isolated anonymous workspaces and temporary project records when MySQL is configured.
- Searches Wikimedia Commons by geotagged coordinates and displays only results with recognized rights metadata; it does not claim these are photos of the same POI.
- Displays official Places photos only when the operator opts in and a submitted link includes a Place ID; attribution is shown and photo bytes/URLs are not persisted.
- Provides public `/terms` and `/privacy` pages. They require operator/legal review before public launch.
- Includes a CLI cleanup job for seven-day temporary records; it runs only when the host cron entry is configured.
- Google photo downloads are intentionally unsupported. For Commons, Placefolio links to the file page so users can review its license and use the download options provided there.
- Unit tests mock external providers. A live Commons smoke query can run without a Google key; a live Google API check requires the operator's billing-enabled key and must be deliberately run.
