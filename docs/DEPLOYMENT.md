# Local run and deployment

Placefolio is a PHP 8.3+ application using PDO MySQL and mbstring. Run it on a machine or hosting environment that provides PHP, MySQL, and Apache or Nginx/PHP-FPM. This repository does not select or provision a hosting provider.

## Local setup

1. Install PHP 8.3+ with the `pdo_mysql` and `mbstring` extensions, and install/start MySQL 8+.
2. From the repository root, copy the sample environment file:

   ```sh
   cp .env.example .env
   ```

3. Create the application database and a user limited to that database. For a local MySQL server that accepts TCP connections on `127.0.0.1`, an administrator can run:

   ```sql
   CREATE DATABASE maps CHARACTER SET utf8mb4;
   CREATE USER 'maps_app'@'127.0.0.1' IDENTIFIED BY 'replace-with-a-long-random-password';
   GRANT SELECT, INSERT, UPDATE, DELETE, CREATE ON maps.* TO 'maps_app'@'127.0.0.1';
   ```

   Use a different password from any administrative account. If PHP connects through a local socket (`DB_HOST=localhost`), create/grant the MySQL user for the corresponding host instead. The `CREATE` privilege is needed by the schema bootstrap; it can be removed after bootstrapping if future schema updates are managed separately.

4. Set `DB_HOST`, `DB_PORT`, `DB_NAME=maps`, `DB_USER=maps_app`, and the same `DB_PASSWORD` you assigned in MySQL. Keep `APP_ENV=local` and `APP_SESSION_SECURE=false` for plain HTTP on localhost.
5. Validate and create any missing tables, then start the local development server:

   ```sh
   php bin/migrate.php --check
   php bin/migrate.php
   php -S 127.0.0.1:8080 -t public public/index.php
   ```

6. Open `http://127.0.0.1:8080`. The PHP built-in server is only for local development, not public production use.

The schema bootstrap uses `CREATE TABLE IF NOT EXISTS`: it creates absent tables and leaves existing tables unchanged. It is not a versioned migration system and does not upgrade existing table definitions.

phpMyAdmin is optional; Placefolio does not connect to phpMyAdmin and needs no phpMyAdmin URL or login variables. phpMyAdmin is only a browser-based MySQL administration tool. If you use it, sign in with your existing MySQL administrator account and run the SQL above to create `maps` and the limited `maps_app` account. Configure Placefolio with that app account, not the phpMyAdmin administrator/root login. The template uses `maps_app` and a password placeholder; set a strong password in MySQL and put that same value in `.env` before running the app.

## Environment variables

The app reads process environment variables first, then a `.env` file at the repository root. Do not commit `.env`; it is excluded by `.gitignore`. Never put secrets in browser-side JavaScript.

| Variable | Required | Default / purpose |
|---|---:|---|
| `DATABASE_URL` | No | A `mysql://user:password@host:3306/database?charset=utf8mb4` or `mariadb://...` URL. When non-empty, it overrides `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD`. URL-encode special characters in credentials. |
| `DB_HOST` | Yes, unless `DATABASE_URL` is set | MySQL hostname; use `127.0.0.1` for local TCP or the database hostname supplied by your host. |
| `DB_PORT` | No | `3306`. |
| `DB_NAME` | Yes, unless `DATABASE_URL` is set | `maps` in the supplied example. |
| `DB_USER` | Yes, unless `DATABASE_URL` is set | `maps_app` in the supplied example; keep its privileges limited to the `maps` database. |
| `DB_PASSWORD` | Yes, unless `DATABASE_URL` is set | Application database password. |
| `DB_CHARSET` | No | `utf8mb4`. |
| `DB_SSL_CA` | No | Path, readable by PHP, to the MySQL server CA certificate when the database host requires TLS. |
| `DB_SSL_VERIFY_SERVER_CERT` | No | `true` when a CA is configured; do not disable certificate verification in production. |
| `APP_ENV` | No | `local` in `.env.example`; set `production` for a public deployment. In production, `/_health` returns 503 if the database/core schema is unavailable. |
| `APP_SESSION_SECURE` | No | Set `true` when browsers access the site over HTTPS; `false` is only for local plain-HTTP development. |
| `SESSION_TTL_DAYS` | No | `7`, clamped by the app to 1–30 days. |
| `RATE_LIMIT_PER_MINUTE` | No | `12` database-backed request limit. Shared/global rate limiting requires working persistence. |
| `GOOGLE_PLACES_ENABLED` | No | `false`. Official Google Places photos are optional and disabled by default. |
| `GOOGLE_PLACES_API_KEY` | No | Server-side restricted key. Never place it in client code or commit it. |
| `GOOGLE_PLACES_MAX_PHOTOS_PER_PLACE` | No | `3`. |
| `GOOGLE_PLACES_MONTHLY_API_REQUEST_LIMIT` | No | `0`, which blocks Google API requests. Set a positive cap only after reviewing Google billing, quotas, and budgets. |

The app's database user needs `SELECT`, `INSERT`, `UPDATE`, `DELETE`, and `CREATE` during schema bootstrap, restricted to the `maps` database. No global database privileges are needed. phpMyAdmin login credentials are not Placefolio environment variables. Google billing may apply when its provider is enabled; the local request counter is not a billing-account meter. See the Google Places notes in the main README before enabling it.

## Production web server

Point the web-server document root at the repository's `public/` directory only. Keep `.env`, `app/`, `database/`, and `storage/` outside the publicly served path. Apache deployments need `mod_rewrite` and must allow the included `public/.htaccess` rules; Nginx/PHP-FPM must route non-file requests through `public/index.php`. Configure HTTPS and set `APP_ENV=production` and `APP_SESSION_SECURE=true` before accepting public traffic.

PHP sessions use the configured PHP session handler. Ensure the session directory is writable by the PHP worker and persists for the lifetime of sessions; multi-instance/ephemeral hosting must provide persistent or shared session storage, or users may need to sign in/submit again after restarts. Keep database credentials in the host's protected environment configuration where available rather than in a public directory.

The readiness endpoint is `GET /_health`. It returns 200 only if production database connectivity and the core schema are available; local mode without a database returns a degraded status instead. Configure the host's monitoring to check this endpoint.

## Operations and verification

- Run dependency-free tests: `php tests/run.php`.
- Run MySQL integration tests only against a disposable database named `placefolio_test`: set `APP_ENV=test` and its `DB_*` variables, then run `php tests/integration_mysql.php`. It intentionally refuses any other database name and performs test writes/cleanup.
- Validate the checked-in baseline schema without a database: `php bin/migrate.php --check`.
- Run the temporary-record cleanup command on an external scheduler, for example daily: `cd /path/to/placefolio && php bin/cleanup.php`. Supply the same database environment to the scheduled command.
- Back up MySQL before upgrades. The bootstrap only creates missing tables; it does not alter existing tables. Use reviewed, versioned migrations for future schema changes.
- Keep HTTPS, session storage, database backups, log retention, firewalling, and any Google Cloud API restrictions/budgets configured according to the chosen host.

The legal pages `/terms` and `/privacy` need operator/jurisdiction review before a public launch.
