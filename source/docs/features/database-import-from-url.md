---
title: Import a Database Dump from a URL
description: Point FORGE_DB_IMPORT_SQL at an https URL so Harbor downloads a SQL dump onto the Forge server and imports it during provision.
extends: _layouts.documentation
section: content
---

# Import a Database Dump from a URL

### [Overview](#overview) {#overview}

[FORGE_DB_IMPORT_SQL](/docs/configuration#forge-db-import-sql) can be an `https://` URL as well as a path on the Forge server. The dump does not have to be on the server already. That covers S3 and other pre-signed URLs.

Harbor's default is unset (`null`) - no import.

The **Forge server** downloads the file. Harbor does not copy a dump from your GitHub Actions runner, and it does not treat `http://` as a download.

Import runs as a Forge [site command](https://laravel.com/forge/docs/sites/commands) (not a recipe): it executes as the site user from the site's root directory, and Forge stops a command after 5 minutes. See the [configuration reference](/docs/configuration#forge-db-import-sql) for the environment keys.

---

### [Set an https URL](#set-an-https-url) {#set-an-https-url}

Store the URL as a GitHub Actions secret when it includes a signature, then pass it in your `harbor-deploy` workflow:

```yaml
env:
  FORGE_DB_CREATION_REQUIRED: true
  FORGE_DB_IMPORT_SQL: ${{ secrets.PREVIEW_DUMP_URL }}
```

A literal URL also works:

```yaml
FORGE_DB_IMPORT_SQL: https://example-bucket.s3.amazonaws.com/dumps/preview.sql.gz
```

Harbor treats the value as a URL only when it starts with `https://` (compared case-insensitively, so `HTTPS://…` counts). Anything else, including `http://example.com/db.sql`, is read as a **server path**.

On a new site, import runs **before** the first [deployment](https://laravel.com/forge/docs/sites/deployments). To import again on later `harbor provision` runs of the same preview, also set [FORGE_DB_IMPORT_ON_DEPLOYMENT](/docs/configuration#forge-db-import-on-deployment) to `true` (Harbor's default is `false`):

```yaml
FORGE_DB_IMPORT_SQL: ${{ secrets.PREVIEW_DUMP_URL }}
FORGE_DB_IMPORT_ON_DEPLOYMENT: true
```

---

### [How Harbor downloads and imports](#how-harbor-downloads) {#how-harbor-downloads}

When the value starts with `https://`, Harbor sends **one** Forge [site command](https://laravel.com/forge/docs/sites/commands) that:

1. Creates a temporary directory on the server (`mktemp -d`)
2. Downloads the dump with `curl -fsSL --retry 3` into that directory
3. Reads the dump according to the URL path's file extension (see [file formats](#file-formats))
4. Pipes it into the database client for the server's [database type](https://laravel.com/forge/docs/resources/databases)
5. Removes the temporary directory through an `EXIT` trap, even if a step fails

`curl -f` treats an HTTP error (for example 404) as a failed download. A failed download counts as a failed import: Harbor logs a warning (including curl's error, such as exit code 22) and **continues** provisioning.

The command runs as the site user - usually `forge`, or the isolated user when you enable [user isolation](https://laravel.com/forge/docs/sites/user-isolation). That user must be able to reach the URL over outbound HTTPS.

Harbor imports into the database named by [FORGE_DB_NAME](/docs/configuration#forge-db-name), or the formatted branch name if that is unset. It uses the same clients as a server-path import:

- **MySQL** - `mysql`
- **MariaDB** - `mariadb`
- **Postgres** - `psql` with `ON_ERROR_STOP=1` (the first bad statement stops the import)

---

### [File formats](#file-formats) {#file-formats}

Harbor chooses the format from the **URL path** only (the last file extension on the path). The query string and fragment are not used for this, so put `.gz` or `.zip` on the path even when the object is behind a signed query.

| URL path extension | How Harbor reads it |
|---|---|
| `.gz` | `gunzip <` (so `preview.sql.gz` is treated as gzip) |
| `.zip` | `unzip -p` |
| Any other extension, or no extension | Plain SQL (`cat`) |

Harbor matches those compressed extensions in lowercase (`gz`, `zip`). A path that ends in `.GZ` or `.ZIP` is imported as plain SQL.

Harbor does not inspect `Content-Type` or `Content-Disposition`. A URL whose path has no extension (for example `https://example.com/latest-dump?signature=…`) is imported as plain SQL even if the object is compressed.

---

### [Logging and Forge command history](#logging) {#logging}

Harbor logs `Importing database from <url>` with the query string and fragment stripped, so a pre-signed URL's signature is not printed in CI logs. A server path is logged unchanged.

Forge still stores the **full** command text - including the signed URL and the database password - in the site's [command history](https://laravel.com/forge/docs/sites/commands#command-history). Treat that history the same way you already treat stored database credentials.

---

### [Limits](#limits) {#limits}

- **HTTPS only** - `http://` is a server path, not a download.
- **The server downloads** - Harbor does not fetch the dump from the CI runner or from a GitHub Actions artifact.
- **5-minute command limit** - Forge [site commands](https://laravel.com/forge/docs/sites/commands) cannot exceed 5 minutes. Download plus import must finish inside that window.
- **Failures are warnings** - A failed download, a failed import, or a command that does not finish in time logs a warning and does not fail `harbor provision`.
- **Tools on the server** - The command uses `curl`, `mktemp`, and (for compressed dumps) `gunzip` or `unzip`. Harbor assumes those exist on the server.

---

### [Token scopes](#token-scopes) {#token-scopes}

Import calls Forge's org-scoped [create command](https://laravel.com/forge/docs/api-reference/commands/create-command) API (`POST /api/orgs/{slug}/servers/{server}/sites/{site}/commands`). Add these scopes to `FORGE_TOKEN` when you enable the matching options:

| Scope | Required when |
|---|---|
| `site:manage-commands` | `FORGE_DB_IMPORT_SQL` |
| `server:create-databases` | `FORGE_DB_CREATION_REQUIRED` |
| `site:manage-environment` | Re-importing on an existing site (read `.env`) |

See the full [scope table](/docs/configuration#forge-organization).
