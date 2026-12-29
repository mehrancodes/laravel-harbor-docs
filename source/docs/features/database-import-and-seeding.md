---
title: Database Import and Seeding
description: Import a SQL dump from a server path or https URL, and run Laravel seeders, when Harbor provisions a preview site on Laravel Forge.
extends: _layouts.documentation
section: content
---

# Database Import and Seeding

### [Overview](#overview) {#overview}

Harbor can load a SQL dump into the preview database and run Laravel seeders during `harbor provision`. Both steps are optional. With neither set, provisioning is unchanged.

[FORGE_DB_IMPORT_SQL](/docs/configuration#forge-db-import-sql) accepts either:

- An **absolute path** to a dump already on the Forge server
- An **`https://` URL** (for example an S3 or other pre-signed link) that the **Forge server** downloads

Harbor does not copy a dump from your GitHub Actions runner. Import and seed run as Forge [site commands](https://laravel.com/forge/docs/sites/commands) (not recipes): they execute as the site user from the site's root directory, and Forge stops a command after 5 minutes.

See the [configuration reference](/docs/configuration#forge-db-import-sql) for every related environment key.

---

### [When each step runs](#when-each-step-runs) {#when-each-step-runs}

On a new site, Harbor runs these database steps in this order:

1. [Create a database](/docs/configuration#forge-db-creation-required) (if you set `FORGE_DB_CREATION_REQUIRED`)
2. Update the site [environment variables](https://laravel.com/forge/docs/sites/environment-variables) (including database credentials)
3. **Import** the SQL dump, if `FORGE_DB_IMPORT_SQL` is set
4. **Deploy** the site (your [deploy script](https://laravel.com/forge/docs/sites/deployments#deploy-script), including `composer install` and migrations)
5. **Seed**, if `FORGE_DB_SEED` is set

Import happens **before** the first deploy. A server-path dump must already be on the server; it cannot come from the repository on that first run. An `https://` dump is downloaded during the import command. Seed happens **after** the first deploy has finished, so Artisan and Composer dependencies are already on disk.

On a later `harbor provision` for the same preview, Harbor does not import again unless you set `FORGE_DB_IMPORT_ON_DEPLOYMENT=true`, and it never seeds again.

---

### [Import from a server path](#import-from-a-server-path) {#import-from-a-server-path}

Set `FORGE_DB_IMPORT_SQL` to an absolute path on the server:

```yaml
FORGE_DB_CREATION_REQUIRED: true
FORGE_DB_IMPORT_SQL: /home/forge/dumps/preview.sql
```

**Harbor default:** unset (`null`). No import.

Use an absolute path. Forge [site commands](https://laravel.com/forge/docs/sites/commands) run from the site's root directory, and on a new site that directory does not yet contain your repository. The site user (usually `forge`, or the isolated user when you enable [user isolation](https://laravel.com/forge/docs/sites/user-isolation)) must be able to read the file.

Harbor chooses how to read a server-path dump from its file extension:

| Extension | Command |
|---|---|
| `.gz` | `gunzip <` |
| `.zip` | `unzip -p` |
| `.sql` (and any other extension) | `cat` |

The contents are piped into the database client with `pipefail`, so a missing or corrupt file fails the import instead of looking successful.

---

### [Import from an https URL](#import-from-an-https-url) {#import-from-an-https-url}

Set `FORGE_DB_IMPORT_SQL` to an `https://` URL. Put a signed URL in a GitHub Actions secret. Harbor hides the signature in its own log, but GitHub prints the step's environment in the step header and masks only values that come from secrets.

```yaml
FORGE_DB_CREATION_REQUIRED: true
FORGE_DB_IMPORT_SQL: ${{ secrets.PREVIEW_DUMP_URL }}
```

A literal URL works for a dump that is public and unsigned:

```yaml
FORGE_DB_IMPORT_SQL: https://example-bucket.s3.amazonaws.com/dumps/preview.sql.gz
```

Harbor treats the value as a URL only when it starts with `https://` (compared case-insensitively, so `HTTPS://` counts). `http://` is **not** a download. Harbor reads it as a server path, the same as `/home/forge/dumps/preview.sql`.

When the value starts with `https://`, Harbor sends **one** Forge [site command](https://laravel.com/forge/docs/sites/commands) that:

1. Creates a temporary directory on the server (`mktemp -d`)
2. Downloads the dump with `curl -fsSL --retry 3` into that directory
3. Reads the dump according to the **URL path's** file extension (see below)
4. Pipes it into the database client
5. Removes the temporary directory through an `EXIT` trap, even if a step fails

`curl -f` treats an HTTP error (for example 404) as a failed download. A failed download counts as a failed import: Harbor logs a warning (including curl's error, such as exit code 22) and **continues** provisioning.

Harbor chooses the format from the **URL path** only (the last file extension on the path). The query string and fragment are not used for this, so put `.gz` or `.zip` on the path even when the object is behind a signed query.

| URL path extension | How Harbor reads it |
|---|---|
| `.gz` | `gunzip <` |
| `.zip` | `unzip -p` |
| Any other extension, or no extension | Plain SQL (`cat`) |

Harbor matches those compressed extensions in lowercase (`gz`, `zip`). A path that ends in `.GZ` or `.ZIP` is imported as plain SQL. Harbor does not inspect `Content-Type` or `Content-Disposition`. A URL whose path has no extension (for example `https://example.com/latest-dump?signature=abc`) is imported as plain SQL even if the object is compressed.

Harbor logs `Importing database from <url>` with the query string and fragment stripped, so a pre-signed URL's signature is not printed in CI logs. A server path is logged unchanged.

Forge still stores the **full** command text - including the signed URL and the database password - in the site's [command history](https://laravel.com/forge/docs/sites/commands#command-history). Treat that history the same way you already treat stored database credentials.

The command uses `curl`, `mktemp`, and (for compressed dumps) `gunzip` or `unzip`. Harbor assumes those exist on the server. Forge does not list them as required packages. The site user must be able to reach the URL over outbound HTTPS.

Harbor does not fetch the dump from the CI runner or from a GitHub Actions artifact.

---

### [MySQL, MariaDB, and Postgres](#database-types) {#database-types}

Harbor reads the Forge server's database type and uses the same clients for a server path and an `https://` URL:

- **MySQL** - `mysql`
- **MariaDB** - `mariadb`
- **Postgres** - `psql` with `ON_ERROR_STOP=1` (the first bad statement stops the import)

Forge supports [MySQL, MariaDB, and PostgreSQL](https://laravel.com/forge/docs/resources/databases) on an app server. Harbor imports into the database named by [FORGE_DB_NAME](/docs/configuration#forge-db-name), or the formatted branch name if that is unset. It does not use `DB_DATABASE` from the site `.env` as the import target.

On a new site, Harbor waits until the new database user can connect (about 20 attempts, 3 seconds apart, in one site command) before importing. If the user is not ready in time, Harbor logs a warning and continues without importing.

---

### [Re-import on later deploys](#re-import-on-later-deploys) {#re-import-on-later-deploys}

By default, import runs only when Harbor **creates** the site. To import again on later provision runs (for example after you refresh the dump on the server or rotate a signed URL), set [FORGE_DB_IMPORT_ON_DEPLOYMENT](/docs/configuration#forge-db-import-on-deployment):

```yaml
FORGE_DB_IMPORT_SQL: ${{ secrets.PREVIEW_DUMP_URL }}
FORGE_DB_IMPORT_ON_DEPLOYMENT: true
```

**Harbor default:** `false`.

On an existing site, Harbor reads `DB_USERNAME`, `DB_PASSWORD`, `DB_HOST`, and `DB_PORT` from the site `.env`. Missing credentials, a missing file, a failed download, or a failed import logs a warning and **does not fail** provisioning.

The dump is loaded into the existing database, so it must drop its tables before it creates them. `mysqldump` does this by default. For Postgres, create the dump with `pg_dump --clean --if-exists`: without it, the first `CREATE TABLE` stops the import and nothing is refreshed.

---

### [Seed after the first deploy](#seed-after-the-first-deploy) {#seed-after-the-first-deploy}

Set `FORGE_DB_SEED` to run `php artisan db:seed --force` once, on a new site only, after the first deployment has finished.

**Harbor default:** `false`.

```yaml
FORGE_DB_SEED: true
```

Boolean-like values (`true` / `false` / `1` / `0` / `yes` / `no` / `on` / `off`, case-insensitive) run or skip the default seeder. A seeder class name from `database/seeders` runs that class:

```yaml
FORGE_DB_SEED: DemoSeeder
```

Harbor maps the site's [PHP version](https://laravel.com/forge/docs/servers/php) to the CLI binary (`php85` or `PHP 8.5` becomes `php8.5 artisan db:seed --force`).

If the first deployment fails or exceeds [FORGE_TIMEOUT_SECONDS](/docs/configuration#forge-timeout-seconds) (Harbor default `180`), Harbor skips the seed and the provision **fails** with exit code 1. A failed seed command is only a warning: Harbor logs it and **continues** provisioning.

When `FORGE_DB_SEED` is set on a new site, Harbor follows that first [deployment](https://laravel.com/forge/docs/sites/deployments) until it finishes (or times out) so Composer and migrations have run before `db:seed`. A failed or timed-out first deploy fails the provision: Harbor prints the deployment output (or a Forge link if it can't be fetched), exits with code 1, and does not print "Provisioning complete!". See [FORGE_WAIT_ON_DEPLOY](/docs/configuration#forge-wait-on-deploy).

---

### [Import and seed together](#import-and-seed-together) {#import-and-seed-together}

You can import a dump and then seed in the same provision:

```yaml
FORGE_DB_CREATION_REQUIRED: true
FORGE_DB_IMPORT_SQL: ${{ secrets.PREVIEW_DUMP_URL }}
FORGE_DB_SEED: true
FORGE_DEPLOY_SCRIPT: ${{ vars.LARAVEL_DEPLOY_SCRIPT }}
```

Because the import runs **before** deploy, the dump must already contain the schema your migrations expect. If the dump also contains the data you need, omit `FORGE_DB_SEED` and remove any `php artisan db:seed` from the deploy script so you do not seed twice.

Seeding from the deploy script still works if you don't import a dump. If you use `FORGE_DB_IMPORT_SQL`, remove `php artisan db:seed` from the deploy script: it runs on every deploy and writes seed data on top of the imported database. Use `FORGE_DB_SEED` to seed once, after the first deploy.

If your seeders use factories, Faker must be installed on the server - do not pass `--no-dev` to `composer install` in the deploy script.

---

### [Token scopes](#token-scopes) {#token-scopes}

Import and seed call Forge's org-scoped [create command](https://laravel.com/forge/docs/api-reference/commands/create-command) API (`POST /api/orgs/{slug}/servers/{server}/sites/{site}/commands`). Add these scopes to `FORGE_TOKEN` when you enable the matching options:

| Scope | Required when |
|---|---|
| `site:manage-commands` | `FORGE_DB_IMPORT_SQL` or `FORGE_DB_SEED` |
| `server:create-databases` | `FORGE_DB_CREATION_REQUIRED` |
| `site:manage-environment` | Re-importing on an existing site (read `.env`) |

See the full [scope table](/docs/configuration#forge-organization).

---

### [Limitations](#limitations) {#limitations}

- **HTTPS only for downloads** - `http://` is a server path, not a download.
- **The server downloads** - Harbor does not fetch the dump from the CI runner or from a GitHub Actions artifact.
- **5-minute command limit** - Forge [site commands](https://laravel.com/forge/docs/sites/commands) cannot exceed 5 minutes. Download plus import, or a large server-path dump, must finish inside that window.
- **Tools on the server** - URL import uses `curl` and `mktemp`, plus `gunzip` or `unzip` for compressed dumps. Harbor assumes those exist on the server.
- **First deploy still needed** - Import does not replace your deploy script. You still need `composer install` (and usually migrations) on the first deploy.
- **Most failures are warnings** - A missing dump, a failed download, a failed import, a timed-out database user, or a failed seed command does not fail `harbor provision`. A failed or timed-out deploy does: the seed is skipped and the run exits with code 1.
