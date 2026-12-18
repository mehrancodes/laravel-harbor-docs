---
title: Database Import and Seeding
description: Import a SQL dump and run Laravel seeders when Harbor provisions a preview site on Laravel Forge.
extends: _layouts.documentation
section: content
---

# Database Import and Seeding

### [Overview](#overview) {#overview}

Harbor can load a SQL dump into the preview database and run Laravel seeders during `harbor provision`. Both steps are optional. With neither set, provisioning is unchanged.

The dump must already exist on the Forge server - Harbor does not upload it. Import and seed run as Forge [site commands](https://laravel.com/forge/docs/sites/commands) (not recipes): they execute as the site user from the site's root directory, and Forge stops a command after 5 minutes.

See the [configuration reference](/docs/configuration#forge-db-import-sql) for every related environment key.

---

### [When each step runs](#when-each-step-runs) {#when-each-step-runs}

On a new site, Harbor runs these database steps in this order:

1. [Create a database](/docs/configuration#forge-db-creation-required) (if you set `FORGE_DB_CREATION_REQUIRED`)
2. Update the site [environment variables](https://laravel.com/forge/docs/sites/environment-variables) (including database credentials)
3. **Import** the SQL dump, if `FORGE_DB_IMPORT_SQL` is set
4. **Deploy** the site (your [deploy script](https://laravel.com/forge/docs/sites/deployments#deploy-script), including `composer install` and migrations)
5. **Seed**, if `FORGE_DB_SEED` is set

Import happens **before** the first deploy, so the dump file cannot come from the repository on that first run. Seed happens **after** the first deploy has finished, so Artisan and Composer dependencies are already on disk.

On a later `harbor provision` for the same preview, Harbor does not import again unless you set `FORGE_DB_IMPORT_ON_DEPLOYMENT=true`, and it never seeds again.

---

### [Import a SQL dump](#import-a-sql-dump) {#import-a-sql-dump}

Set `FORGE_DB_IMPORT_SQL` to an absolute path on the server:

```yaml
FORGE_DB_CREATION_REQUIRED: true
FORGE_DB_IMPORT_SQL: /home/forge/dumps/preview.sql
```

**Harbor default:** unset (`null`). No import.

#### [File formats](#file-formats) {#file-formats}

Harbor chooses how to read the file from its extension:

| Extension | Command |
|---|---|
| `.sql` (and any other extension) | `cat` |
| `.gz` | `gunzip` |
| `.zip` | `unzip -p` |

The contents are piped into the database client with `pipefail`, so a missing or corrupt file fails the import instead of looking successful.

#### [MySQL, MariaDB, and Postgres](#database-types) {#database-types}

Harbor reads the Forge server's database type and uses:

- **MySQL** - `mysql`
- **MariaDB** - `mariadb`
- **Postgres** - `psql` with `ON_ERROR_STOP=1` (the first bad statement stops the import)

Forge supports [MySQL, MariaDB, and PostgreSQL](https://laravel.com/forge/docs/resources/databases) on an app server. Harbor imports into the database named by [FORGE_DB_NAME](/docs/configuration#forge-db-name), or the formatted branch name if that is unset. It does not use `DB_DATABASE` from the site `.env` as the import target.

On a new site, Harbor waits until the new database user can connect (about 20 attempts, 3 seconds apart, in one site command) before importing. If the user is not ready in time, Harbor logs a warning and continues without importing.

#### [Existing sites](#existing-sites) {#existing-sites}

By default, import runs only when Harbor **creates** the site. To import again on later provision runs (for example after you refresh the dump on the server), set:

```yaml
FORGE_DB_IMPORT_SQL: /home/forge/dumps/preview.sql
FORGE_DB_IMPORT_ON_DEPLOYMENT: true
```

**Harbor default:** `false`.

On an existing site, Harbor reads `DB_USERNAME`, `DB_PASSWORD`, `DB_HOST`, and `DB_PORT` from the site `.env`. Missing credentials, a missing file, or a failed import logs a warning and **does not fail** provisioning.

---

### [Seed after the first deploy](#seed-after-the-first-deploy) {#seed-after-the-first-deploy}

Set `FORGE_DB_SEED` to run `php artisan db:seed --force` once, on a new site only, after the first deployment has finished.

**Harbor default:** `false`.

```yaml
FORGE_DB_SEED: true
```

Boolean-like values (`true` / `false` / `1` / `0` / `yes` / `no` / `on` / `off`, case-insensitive) run or skip the default seeder. A seeder class name runs that class:

```yaml
FORGE_DB_SEED: 'Database\Seeders\DemoSeeder'
```

Harbor maps the site's [PHP version](https://laravel.com/forge/docs/servers/php) to the CLI binary (`php85` or `PHP 8.5` becomes `php8.5 artisan db:seed --force`).

If the first deployment fails or exceeds [FORGE_TIMEOUT_SECONDS](/docs/configuration#forge-timeout-seconds) (Harbor default `180`), Harbor skips the seed, logs a warning, and **continues** provisioning. A failed seed command does the same.

When `FORGE_DB_SEED` is set on a new site, Harbor follows that first [deployment](https://laravel.com/forge/docs/sites/deployments) until it finishes (or times out) so Composer and migrations have run before `db:seed`. A failed or timed-out first deploy in that case is a warning, not a failed provision.

---

### [Import and seed together](#import-and-seed-together) {#import-and-seed-together}

You can import a dump and then seed in the same provision:

```yaml
FORGE_DB_CREATION_REQUIRED: true
FORGE_DB_IMPORT_SQL: /home/forge/dumps/preview.sql
FORGE_DB_SEED: true
FORGE_DEPLOY_SCRIPT: ${{ vars.LARAVEL_DEPLOY_SCRIPT }}
```

Because the import runs **before** deploy, the dump must already contain the schema your migrations expect. If the dump also contains the data you need, omit `FORGE_DB_SEED` and remove any `php artisan db:seed` from the deploy script so you do not seed twice.

Seeding from the deploy script still works. When you use `FORGE_DB_IMPORT_SQL`, prefer `FORGE_DB_SEED` instead of seeding in the deploy script, so Harbor can skip the seed if the import or deploy did not finish cleanly.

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

- **Dump location** - The file must already be on the server. Put it somewhere the site user can read, typically under `/home/forge/`.
- **5-minute command limit** - Forge [site commands](https://laravel.com/forge/docs/sites/commands) cannot exceed 5 minutes. Very large dumps may be stopped mid-import; Harbor logs a warning and continues.
- **First deploy still needed** - Import does not replace your deploy script. You still need `composer install` (and usually migrations) on the first deploy.
- **Failures are warnings** - A missing dump, a failed import, a timed-out database user, a failed first deploy (when seeding), or a failed seed does not fail `harbor provision`.
