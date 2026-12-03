# Deployment and local run

Placefolio is a PHP 8.3+ application using Apache, PDO MySQL, and mbstring. The repository includes a Dockerfile and a Docker Compose stack for a local, persistent MySQL-backed run. No hosting account or deployment target is configured by this repository.

## Quick start with Docker Compose

1. Install Docker Engine/Desktop with the Compose plugin.
2. From the repository root, copy the sample configuration and replace both database passwords with distinct, long random values:

   ```sh
   cp .env.example .env
   ```

3. Start the stack:

   ```sh
   docker compose up --build -d
   docker compose ps
   ```

   The app binds to `http://127.0.0.1:8080` by default. The container waits for MySQL, creates missing schema tables without deleting existing data, and then starts Apache. The health endpoint is `/_health`.

4. Follow startup logs if needed: `docker compose logs -f app db`. Stop the stack with `docker compose down`; this preserves the MySQL and PHP session volumes. `docker compose down -v` also deletes those volumes and is destructive to stored data.

The database is not published on a host port by default. Keep it private. The app and session directories use named volumes so database records and PHP sessions persist across container recreation.

## Environment variables

The app reads process environment variables first, then a root `.env` file when running directly on the host. Do not commit `.env`; it is git-ignored and excluded from the image build context.

| Variable | Required | Default / purpose |
|---|---:|---|
| `DATABASE_URL` | No | `mysql://user:password@host:3306/database?charset=utf8mb4`; when non-empty it overrides the discrete database fields in the app. URL-encode special characters in credentials. Only MySQL/MariaDB URLs are supported. The bundled Compose stack still requires its local database passwords below. |
| `DB_HOST` | Yes, unless `DATABASE_URL` is set | MySQL hostname; `db` inside the supplied Compose network. |
| `DB_PORT` | No | `3306`. |
| `DB_NAME` | Yes, unless `DATABASE_URL` is set | Database name; Compose initializes this database. |
| `DB_USER` | Yes, unless `DATABASE_URL` is set | Least-privilege application user. |
| `DB_PASSWORD` | Yes, unless `DATABASE_URL` is set | Application database password. |
| `DB_CHARSET` | No | `utf8mb4`. |
| `DB_SSL_CA` | No | Path, readable by PHP, to the MySQL server CA certificate. If using Compose with an external TLS database, mount the certificate into the app container and point this variable at the in-container path. |
| `DB_SSL_VERIFY_SERVER_CERT` | No | `true` when a CA is configured; do not disable verification in production. |
| `APP_ENV` | No | `.env.example` selects `local`; the image defaults to `production`. Set `production` for public deployments. In production, a missing database makes `/_health` return 503. |
| `APP_SESSION_SECURE` | No | Set `true` when the browser accesses the site over HTTPS; `false` is only for local plain-HTTP development. |
| `SESSION_TTL_DAYS` | No | `7`, clamped by the app to 1–30 days. |
| `RATE_LIMIT_PER_MINUTE` | No | `12` database-backed request limit. Persistence must be available for shared/global rate limits. |
| `AUTO_MIGRATE` | No | `true` in Compose; runs the idempotent schema bootstrap before Apache starts. Set `false` only when an external deployment process runs `php bin/migrate.php` separately. |
| `HOST_BIND` | No | Compose host bind address; defaults to `127.0.0.1`. For a public deployment, prefer a TLS reverse proxy and keep the app bound privately; do not expose it directly without a firewall/proxy plan. |
| `HOST_PORT` | No | Compose host port; defaults to `8080`. |
| `GOOGLE_PLACES_ENABLED` | No | `false`. Official Google Places is optional and disabled by default. Enabling it requires a restricted key, billing, an independent cloud quota/budget, and a positive local monthly request cap. |
| `GOOGLE_PLACES_API_KEY` | No | Server-side key; never put it in client code or commit it. |
| `GOOGLE_PLACES_MAX_PHOTOS_PER_PLACE` | No | `3`. |
| `GOOGLE_PLACES_MONTHLY_API_REQUEST_LIMIT` | No | `0`, which blocks Google API calls. Set a positive cap only after reviewing current pricing and quotas. |

The supplied Compose stack always launches its bundled MySQL service and requires both `DB_PASSWORD` and `MYSQL_ROOT_PASSWORD`, even if `DATABASE_URL` is set. For a separately managed database, use a deployment runtime that maps `DATABASE_URL` directly or customize the Compose stack to remove its bundled database service. The app's database user should have only the needed privileges on the Placefolio database; `SELECT`, `INSERT`, `UPDATE`, `DELETE`, and (while `AUTO_MIGRATE=true`) `CREATE` are used, with no global grants.

The Google API local request counter is not a billing-account meter and cannot guarantee a zero bill. See the existing Google Places notes in the main README before enabling the provider.

## Run directly on a local PHP installation

Requirements: PHP 8.3+ with PDO MySQL and mbstring, plus a reachable MySQL 8+ database. Create a database and an app user restricted to that database. While `AUTO_MIGRATE=true`, grant `SELECT`, `INSERT`, `UPDATE`, `DELETE`, and `CREATE` on that database; `CREATE` may be removed after bootstrapping if you manage future migrations separately. Copy `.env.example` to `.env`, then set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD` for your local server. Use `APP_ENV=local` and `APP_SESSION_SECURE=false` for HTTP on localhost.

```sh
php bin/migrate.php --check
php bin/migrate.php
php -S 127.0.0.1:8080 -t public public/index.php
```

The PHP built-in server is for local development only, not production. Keep the web-server document root at `public/`; never publish the repository root, `.env`, `app/`, `database/`, or `storage/`.

## Operations and verification

- Run dependency-free tests: `php tests/run.php`.
- Run MySQL integration tests only against a disposable database named `placefolio_test`: configure the test DB, set `APP_ENV=test`, and run `php tests/integration_mysql.php`. The test intentionally refuses another database name.
- Validate the checked-in schema without a database: `php bin/migrate.php --check`.
- Check process/database readiness: `curl -i http://127.0.0.1:8080/_health`. In production, health is 200 only when the database and core schema are reachable.
- Temporary workspace cleanup is not automatically scheduled by Compose. Run `php bin/cleanup.php` from an external scheduler at an appropriate interval (for example daily), with the same database configuration. Keep logs and backups according to the selected host's policy.
- Back up MySQL data before upgrades. The bootstrap only creates missing tables; it does not alter existing tables. Future schema changes should use reviewed, versioned migrations rather than editing this bootstrap and expecting it to update an existing installation.

Before a public launch, configure HTTPS, secure cookies, firewalling, database backups, log retention, Google Cloud restrictions/budgets if applicable, and have the legal pages reviewed for the operator and deployment jurisdiction.
