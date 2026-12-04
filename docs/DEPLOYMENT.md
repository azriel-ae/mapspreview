# Local run and deployment

Placefolio is a PHP 8.3+ application using PDO MySQL, mbstring, and fileinfo. It uses no Google Places, Wikimedia, or Gemini photo API. The app parses supported Google Maps URLs locally; photos are added only by selecting files from the user's device. This repository does not select or provision a hosting provider.

## Local setup

1. Install PHP 8.3+ with `pdo_mysql`, `mbstring`, and `fileinfo`, and install/start MySQL 8+.
2. Enable PHP file uploads and configure `upload_max_filesize=8M` and `post_max_size=10M` in the PHP configuration used by the web server.
3. From the repository root, copy the sample environment file:

   ```sh
   cp .env.example .env
   ```

4. Create the application database and a user limited to that database. For a local MySQL server that accepts TCP connections on `127.0.0.1`, an administrator can run:

   ```sql
   CREATE DATABASE maps CHARACTER SET utf8mb4;
   CREATE USER 'maps_app'@'127.0.0.1' IDENTIFIED BY 'replace-with-a-long-random-password';
   GRANT SELECT, INSERT, UPDATE, DELETE, CREATE ON maps.* TO 'maps_app'@'127.0.0.1';
   ```

   Use a different password from any administrative account. If PHP connects through a local socket (`DB_HOST=localhost`), create/grant the MySQL user for the corresponding host instead. The `CREATE` privilege is needed by the schema bootstrap; it can be removed after bootstrapping if future schema updates are managed separately.

5. Set `DB_HOST`, `DB_PORT`, `DB_NAME=maps`, `DB_USER=maps_app`, and the same `DB_PASSWORD` you assigned in MySQL. Keep `APP_ENV=local` and `APP_SESSION_SECURE=false` for plain HTTP on localhost.
6. Create any missing tables, then start the local development server:

   ```sh
   php bin/migrate.php --check
   php bin/migrate.php
   php -S 127.0.0.1:8080 -t public public/index.php
   ```

7. Open `http://127.0.0.1:8080`. The PHP built-in server is only for local development, not public production use.

The schema bootstrap uses `CREATE TABLE IF NOT EXISTS`: it creates absent tables and leaves existing tables unchanged. It is not a versioned migration system and does not upgrade existing table definitions. If you administer the database in phpMyAdmin, select the `maps` database and import `database/schema.sql`; phpMyAdmin is optional and is not an application dependency.

Do not use a blank-password MySQL root account on a public server. phpMyAdmin login credentials are not Placefolio environment variables; configure the application with its own restricted database account.

## Manual photo storage

Placefolio accepts JPG, PNG, and WebP files only. Each file is limited to 8 MB and 24 megapixels. Each temporary gallery allows up to 30 photos and 100 MB in total. Files are validated from their contents, stored under `storage/manual-photos/`, and never placed in the public web root. The PHP worker must be able to create and write that directory. For example, on a server where the PHP worker runs as `www-data`, an administrator may create and assign the folder with:

```sh
mkdir -p storage/manual-photos
chown -R www-data:www-data storage
chmod 750 storage storage/manual-photos
```

Use the actual PHP worker account for your server. Do not make the upload directory world-writable. The web root must remain `public/`; never expose the repository root or `storage/` directly.

Uploads are scoped to the anonymous browser session that created the project. Galeries are temporary and can expire after up to seven days. When `php bin/cleanup.php` removes expired projects, it also removes their manual photo files. Schedule cleanup daily and back up or download any photo you need to keep. On a multi-instance or ephemeral host, provide persistent storage shared by the PHP workers; otherwise uploads may be lost on restart or deployment.

## Environment variables

The app reads process environment variables first, then a `.env` file at the repository root. Do not commit `.env`; it is excluded by `.gitignore`. Never put secrets in browser-side JavaScript.

| Variable | Required | Default / purpose |
|---|---:|---|
| `DATABASE_URL` | No | A `mysql://user:password@host:3306/database?charset=utf8mb4` or `mariadb://...` URL. When non-empty, it overrides `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD`. URL-encode special characters in credentials. |
| `DB_HOST` | Yes, unless `DATABASE_URL` is set | MySQL hostname; use `127.0.0.1` for local TCP or the database hostname supplied by your host. |
| `DB_PORT` | No | `3306`. |
| `DB_NAME` | Yes, unless `DATABASE_URL` is set | `maps` in the supplied example. |
| `DB_USER` | Yes, unless `DATABASE_URL` is set | `maps_app` in the supplied example; keep privileges limited to the `maps` database. |
| `DB_PASSWORD` | Yes, unless `DATABASE_URL` is set | Application database password. |
| `DB_CHARSET` | No | `utf8mb4`. |
| `DB_SSL_CA` | No | Path, readable by PHP, to the MySQL server CA certificate when the database host requires TLS. |
| `DB_SSL_VERIFY_SERVER_CERT` | No | `true` when a CA is configured; do not disable certificate verification in production. |
| `APP_ENV` | No | `local` in `.env.example`; set `production` for a public deployment. In production, `/_health` returns 503 if the database/core schema is unavailable. |
| `APP_SESSION_SECURE` | No | Set `true` when browsers access the site over HTTPS; `false` is only for local plain-HTTP development. |
| `SESSION_TTL_DAYS` | No | `7`, clamped by the app to 1–30 days. Project retention is temporary and cleanup removes expired projects and uploads. |
| `RATE_LIMIT_PER_MINUTE` | No | `12` database-backed limit per session and route. |

There are no `GOOGLE_PLACES_*`, Wikimedia, or Gemini photo configuration variables. The application does not call those services to retrieve images.

## Production web server

Point the web-server document root at the repository's `public/` directory only. Keep `.env`, `app/`, `database/`, and `storage/` outside the publicly served path. Apache deployments need `mod_rewrite` and must allow the included `public/.htaccess` rules; Nginx/PHP-FPM must route non-file requests through `public/index.php`. Configure HTTPS and set `APP_ENV=production` and `APP_SESSION_SECURE=true` before accepting public traffic.

PHP sessions use the configured PHP session handler. Ensure the session directory is writable by the PHP worker and persists for the lifetime of sessions; multi-instance/ephemeral hosting must provide persistent or shared session storage, or users may lose access when sessions expire or restart. Keep database credentials in the host's protected environment configuration where available rather than in a public directory.

The readiness endpoint is `GET /_health`. It returns 200 only if production database connectivity and the core schema are available; local mode without a database returns a degraded status instead. Configure the host's monitoring to check this endpoint.

## Operations and verification

- Run dependency-free tests: `php tests/run.php`.
- Run MySQL integration tests only against a disposable database named `placefolio_test`: set `APP_ENV=test` and its `DB_*` variables, then run `php tests/integration_mysql.php`. It intentionally refuses any other database name and performs test writes/cleanup.
- Validate the checked-in baseline schema without a database: `php bin/migrate.php --check`.
- Run the temporary-record cleanup command daily: `cd /path/to/mapspreview && php bin/cleanup.php`. Supply the same database environment to the scheduled command.
- Back up MySQL and the private `storage/manual-photos/` directory before upgrades or host changes. The schema bootstrap only creates missing tables; it does not alter existing tables.
- Keep HTTPS, session storage, database backups, log retention, and firewalling configured for the chosen host.

The legal pages `/terms` and `/privacy` need operator/jurisdiction review before public launch.
