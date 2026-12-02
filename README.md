# Placefolio

Placefolio is a privacy-conscious location-link organizer with a provider-based photo gallery. It parses supported Google Maps URLs locally and does **not** scrape Google Maps, follow short links, bypass access controls, or claim that third-party photos can be downloaded. A photo provider must be explicitly configured, and each asset must carry attribution and an explicit permission status before downloads can be enabled.

## Requirements

- PHP 8.3+ (PDO, PDO MySQL, and mbstring)
- MySQL 8+
- A web server with the document root set to `public/` (Apache rewrite rules are included; Nginx users should route missing paths to `public/index.php`)

## Local setup

1. Copy `.env.example` to `.env` and set database credentials. Set `APP_SESSION_SECURE=true` when serving over HTTPS.
2. Create a MySQL database and user, then import `database/schema.sql`.
3. Point the web server document root at `public/`; never expose `app/`, `database/`, `.env`, or `storage/` directly.
4. Start the local development server: `php -S 127.0.0.1:8080 -t public public/index.php`.
5. Run the dependency-free tests: `php tests/run.php`.

The app fails closed when persistence is configured incorrectly. Without database configuration, the resolver can still preview a parsed location for the current request, but project persistence and rate limiting are unavailable. No paid provider or Google API is activated by default.

## Current functionality and limits

- Accepts allowlisted Google Maps URL forms, extracts coordinates, Place IDs, and visible search/place labels without making outbound requests.
- Recognizes Google Maps short-link hosts but does not expand them; their place details remain unresolved until the user provides a full Maps URL.
- Creates isolated anonymous workspaces and temporary project records when MySQL is configured.
- Displays an honest empty gallery until a permitted photo source is configured.
- Download endpoints are intentionally unavailable by default. Provider implementations must establish source attribution, rights, and download eligibility before exposing an asset.
- Seven-day expiry is stored with temporary records; automatic cleanup and full integration/browser tests are not yet operational and must not be assumed.

See `docs/PRD.md`, `docs/ARCHITECTURE.md`, and `docs/SECURITY.md` for product scope, design, and verification plans.
