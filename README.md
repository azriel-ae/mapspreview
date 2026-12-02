# Placefolio

Placefolio is a privacy-conscious location-link organizer with an optional official Google Places photo preview. It parses supported Maps URLs locally and does **not** scrape Google Maps, follow short links, bypass access controls, save Google photos, or provide Google photo downloads. The official API provider is disabled by default and requests photos only when explicitly enabled with a server-side API key and a positive local monthly Places API request cap.

## Requirements

- PHP 8.3+ (PDO, PDO MySQL, and mbstring)
- MySQL 8+
- A web server with the document root set to `public/` (Apache rewrite rules are included; Nginx users should route missing paths to `public/index.php`)

## Local setup

1. Copy `.env.example` to `.env` and set database credentials. Set `APP_SESSION_SECURE=true` when serving over HTTPS.
2. As a database administrator, create the `placefolio` database and least-privilege application user. Select/import the schema into that database, for example `mysql -u placefolio -p placefolio < database/schema.sql`.
3. Point the web server document root at `public/`; never expose `app/`, `database/`, `.env`, or `storage/` directly.
4. Start the local development server: `php -S 127.0.0.1:8080 -t public public/index.php`.
5. Schedule cleanup on the host, for example `15 3 * * * cd /path/to/mapspreview && php bin/cleanup.php`.
6. Run the dependency-free tests: `php tests/run.php`. Optional database integration tests run against a disposable MySQL database named `placefolio_test`: set `APP_ENV=test` and `DB_*` environment variables, then run `php tests/integration_mysql.php`. The test refuses any other database name and exercises concurrent quota reservations and the cleanup CLI.

The app fails closed when persistence is configured incorrectly. Without database configuration, the resolver can still preview a parsed location for the current request, but project persistence, provider quota accounting, and rate limiting are unavailable. No Google API request is activated by default.

## Optional official Google Places photos

The website does not need Google sign-in for visitors. The operator needs a Google Cloud project, Places API (New) enabled, an API key restricted to Places API and the deployment IP, and billing enabled. Put the key only in `.env`; do not paste it into chat or commit it. Set `GOOGLE_PLACES_ENABLED=true`, `GOOGLE_PLACES_MONTHLY_API_REQUEST_LIMIT` to a positive number, and optionally lower `GOOGLE_PLACES_MAX_PHOTOS_PER_PLACE` (default 3). A zero cap is the default and blocks every Google API request. The local cap reserves one unit before every Place Details lookup and each photo media request, so it is deliberately stricter than counting photos alone and is not a billing-account usage meter.

At the current global list price, successful Place Photos requests have a monthly free usage cap of 1,000 and are priced at US$7 per 1,000 above that tier. Billing is shared across projects linked to the billing account; this app's quota counter covers only this app and therefore cannot promise no charges if another project already used the allowance. Set independent Google Cloud quotas/budgets before enabling the API. Photos are previews with required Google Maps/author attribution, are not persisted, and cannot be downloaded through Placefolio. API results may not include every image visible in Google Maps. See [Place Photos docs](https://developers.google.com/maps/documentation/places/web-service/place-photos), [Places policies](https://developers.google.com/maps/documentation/places/web-service/policies), and [current pricing](https://developers.google.com/maps/billing-and-pricing/pricing).

## Current functionality and limits

- Accepts allowlisted Google Maps URL forms, extracts coordinates, Place IDs, and visible search/place labels without making outbound requests.
- Recognizes Google Maps short-link hosts but does not expand them; their place details remain unresolved until the user provides a full Maps URL.
- Creates isolated anonymous workspaces and temporary project records when MySQL is configured.
- Displays official Places photos only when the operator opts in and a submitted link includes a Place ID; attribution is shown and photo bytes/URLs are not persisted.
- Provides public `/terms` and `/privacy` pages. They require operator/legal review before public launch.
- Includes a CLI cleanup job for seven-day temporary records; it runs only when the host cron entry is configured.
- Google photo downloads are intentionally unsupported. Preview display does not grant download permission.
- Unit tests mock the external API; a live Google API check requires the operator's billing-enabled key and must be deliberately run.

See `docs/PRD.md`, `docs/ARCHITECTURE.md`, `docs/SECURITY.md`, and `docs/GOOGLE-PLACES-RESEARCH.md` for scope, design, safeguards, and official API references.
