---
title: Harbor Configuration
description: Explore the Harbor configurations you can use in your workflow. 
extends: _layouts.documentation
section: content
---
# Configuration {#configuration}

### [Introduction](#introduction) {#introduction}
Harbor utilizes environment keys similar to a Laravel application, offering flexibility and the potential for powerful extensions over time.
Using these keys, you can customize the way you provision or destroy a site. Environment keys are defined in the env section of your GitHub action workflow.    

###### [FORGE_TOKEN](#forge-token) (required) {#forge-token}
This key holds your Forge API token, enabling Harbor to communicate with Laravel Forge for site creation and resource management. **Always store this value as an encrypted secret; avoid pasting it directly into your workflow file.**

```yaml
FORGE_TOKEN: ${{ secrets.FORGE_TOKEN }}
```

###### [FORGE_SERVER](#forge-server) (required) {#forge-server}
Specify the server where Harbor should create and deploy a site.  The value to use here is the Forge "Server ID" for the target server.  Examples: 723019, 68342, etc.

```yaml
FORGE_SERVER: 123456
```

###### [FORGE_ORGANIZATION](#forge-organization) (required) {#forge-organization}
The slug of your Laravel Forge organization. Harbor v2 scopes every Forge API request to an organization (for example, `https://forge.laravel.com/api/orgs/{slug}/servers/...`). Without the correct slug, provisioning and teardown will fail.

**How to find your organization slug**

1. Log in to [forge.laravel.com](https://forge.laravel.com).
2. Select your organization.
3. Copy the slug from the URL: `https://forge.laravel.com/orgs/{slug}`.

```yaml
FORGE_ORGANIZATION: ${{ secrets.FORGE_ORGANIZATION }}
```

You can store the slug as a GitHub Actions secret or, if it is not sensitive, as a repository variable.

> **Note:** This value must match your Forge organization slug exactly. Do not rely on Harbor's internal default (`default`) unless that is actually your organization slug in Forge.

**Forge API token scopes**

Harbor only calls Forge endpoints that map to the scopes below. You do **not** need billing, credentials, integrations, recipes, managed resources (Laravel Cloud DB/buckets), teams, storage, or server lifecycle scopes (create/delete/archive servers) for normal provision and teardown.

| Scope | Required when |
|---|---|
| `organization:view` | Always - org-scoped API (`/api/orgs/{slug}/...`) |
| `server:view` | Always - read server, list sites, list daemons/jobs/databases |
| `site:create` | Provision - create preview sites (includes git repo settings on create) |
| `site:delete` | Teardown - remove preview sites |
| `site:meta` | Aliases - add extra domains after site creation |
| `site:manage-project` | Provision - repository, branch, and deploy key on new sites |
| `site:manage-environment` | Optional env keys - read/update `.env`; SQL re-import on an existing site |
| `site:manage-deploys` | Deploy script, deploy site, quick deploy |
| `site:manage-nginx` | Custom Nginx config / template variables |
| `site:manage-commands` | `FORGE_DB_IMPORT_SQL`, `FORGE_DB_SEED`, `FORGE_COMMAND` |
| `site:manage-ssl` | `FORGE_SSL_REQUIRED` - Let's Encrypt certificates |
| `site:manage-notifications` | `FORGE_WEBHOOK_URL` - deployment webhooks |
| `server:create-databases` | `FORGE_DB_CREATION_REQUIRED` |
| `server:delete-databases` | Teardown / `FORGE_FORCE_DELETE_OLD_DATABASE` |
| `server:create-daemons` | `FORGE_DAEMONS`, `FORGE_QUEUE_WORKERS`, Inertia SSR |
| `server:delete-daemons` | Teardown - remove daemons created for the preview |
| `server:create-schedulers` | `FORGE_JOB_SCHEDULER` |
| `server:delete-schedulers` | Teardown - remove scheduled jobs |

**Not used by Harbor v2:** `site:manage-queues` (queue workers are created as server daemons, not Forge site queue workers).

**Minimum token for a basic workflow** (create site, deploy, teardown, no DB/SSL/daemons/webhooks):

`organization:view`, `server:view`, `site:create`, `site:delete`, `site:manage-project`, `site:manage-deploys`

Add the other scopes from the table when you enable the matching `FORGE_*` options.

If you are upgrading from Harbor v1, see [Upgrading to v2](/docs/upgrade-to-v2).

###### [FORGE_GIT_REPOSITORY](#forge-git-repository) (required) {#forge-git-repository}
Indicate the Git repository name, such as "mehrancodes/laravel-harbor".

```yaml
FORGE_GIT_REPOSITORY: ${{ github.repository }}
```

###### [FORGE_GIT_BRANCH](#forge-git-branch) (required) {#forge-git-branch}
Provide the Git repository branch name, for instance, "add-new-feature".

```yaml
FORGE_GIT_BRANCH: ${{ github.head_ref }}
```

###### [FORGE_DOMAIN](#forge-domain) {#forge-domain}
The domain Harbor creates the Forge site on. Harbor supports two modes: Forge's free `on-forge.com` vanity domain (the easy way to start - no custom domain or wildcard DNS), and a custom domain you already point at the server.

**Harbor default:** empty. An empty value (or `on-forge.com`) uses Forge's free [`on-forge.com` vanity domain](https://laravel.com/forge/docs/sites/the-basics#forge-domain) - Forge also calls this a "Forge domain". Harbor trims whitespace and compares the value case-insensitively, so `On-Forge.com` is treated the same as `on-forge.com`.

Forge serves these vanity domains over HTTPS (proxied through Cloudflare) and recommends them for [previews, staging, or testing with no DNS setup](https://laravel.com/forge/docs/sites/domains#forge-domains) - not production. Harbor sends `domain_mode: on-forge` on Forge's [create-site API](https://laravel.com/forge/docs/api-reference/sites/create-site) and always supplies a site `name` (the subdomain label only).

**On-forge.com names are global across all Forge users**, so a plain label such as `pr-42` may already belong to someone else. Harbor therefore **always** names the site `<label>-<hash>` - for example `https://pr-42-1a2b3c.on-forge.com`. There is no plain-name attempt and no retry.

The label is [SUBDOMAIN_NAME](#subdomain-name) if you set it, otherwise the formatted [FORGE_GIT_BRANCH](#forge-git-branch) (see [FORGE_SUBDOMAIN_PATTERN](#forge-subdomain-pattern)). Harbor lowercases the label (Forge compares names case-insensitively). The hash is the first 6 hex characters of `sha1("<server id>|<repository>|<lowercased label>")`, using [FORGE_SERVER](#forge-server) and [FORGE_GIT_REPOSITORY](#forge-git-repository). Those inputs are stable between runs of the same preview, so provision re-runs and teardown always resolve the same name.

Harbor truncates the base label to 56 characters and strips a trailing `-` so the whole DNS label stays within 63 characters.

If Forge still rejects the suffixed name as taken (HTTP 422, "The provided name is unavailable."), Harbor fails with:

```text
The on-forge.com name '<label>-<hash>' is already taken by another Forge site. Set SUBDOMAIN_NAME to a different value.
```

Harbor does not retry. Lookup on provision re-runs and teardown matches the suffixed label (bare `pr-42-1a2b3c` or full `pr-42-1a2b3c.on-forge.com`).

`APP_URL` in the site `.env`, the pull/merge request [announcement comment](/docs/features/announcement-comments) Environment Url, the [Slack announcement](/docs/features/slack-announcement-notifications) Environment URL, and the CLI `Site Link` all use the suffixed HTTPS URL. [FORGE_ENVIRONMENT_URL](#forge-environment-url) still overrides that URL if you set it.

`FORGE_ALIASES` works with on-forge.com. Harbor adds aliases only when it creates the site, using the unsuffixed label (aliases live outside the global on-forge.com namespace). Forge serves those aliases from a separate nginx vhost on port 80 only, with no certificate. The deploy key title also stays on the unsuffixed label.

Use on-forge.com (omit `FORGE_DOMAIN`, or set it to `on-forge.com`):

```yaml
# FORGE_DOMAIN omitted - Harbor uses on-forge.com
SUBDOMAIN_NAME: pr-${{ github.event.number }}
```

**Custom domain:** set `FORGE_DOMAIN` to your own domain (for example `laravel-harbor.com` or `api.laravel-harbor.com`). Harbor sends `domain_mode: custom` and the full host as the site name (`pr-42.laravel-harbor.com`). Custom domains are **not** suffixed.

```yaml
FORGE_DOMAIN: laravel-harbor.com
```

###### [FORGE_GIT_PROVIDER](#forge-git-provider) {#forge-git-provider}
The Git provider Forge uses to clone your repository.
Default: `github`.

Supported values: `github`, `gitlab`, `gitlab-custom`, `bitbucket`, `custom`.

For setup steps per provider, see [Git Providers](/docs/features/git-providers).

```yaml
FORGE_GIT_PROVIDER: gitlab
```

###### [FORGE_GIT_REPOSITORY_URL](#forge-git-repository-url) {#forge-git-repository-url}
Required when `FORGE_GIT_PROVIDER=custom`.

Set the full git URL Forge should clone. Without it, Harbor fails validation before provisioning.

```yaml
FORGE_GIT_REPOSITORY_URL: git@gitlab.example.com:my-group/my-project.git
```

###### [FORGE_GIT_API_PROVIDER](#forge-git-api-provider) {#forge-git-api-provider}
Optional. The Git API Harbor uses for deploy keys and [announcement comments](/docs/features/announcement-comments) on pull/merge requests.

Defaults to `FORGE_GIT_PROVIDER`. For `custom`, Harbor infers `github` / `gitlab` from a `github.com` / `gitlab.com` `FORGE_GIT_REPOSITORY_URL`. Set it only when Harbor cannot infer the API - usually `custom` pointing at a self-hosted host:

```yaml
FORGE_GIT_PROVIDER: custom
FORGE_GIT_API_PROVIDER: gitlab
```

Supported values: `github`, `gitlab`, `gitlab-custom`.

Full worked examples: [Git Providers - which case am I?](/docs/features/git-providers#which-case).

###### [GIT_API_URL](#git-api-url) {#git-api-url}
Optional base URL for self-hosted GitHub or GitLab APIs.

```yaml
GIT_API_URL: https://gitlab.example.com/api/v4
```

###### [FORGE_DEPLOY_KEY](#forge-deploy-key) {#forge-deploy-key}
When `true`, Harbor generates (or uses) a deploy keypair, registers the public key on the Git provider when possible, and passes both halves to Forge on site create.

```yaml
FORGE_DEPLOY_KEY: true
GIT_TOKEN: ${{ secrets.GIT_TOKEN }}
```

`FORGE_GITHUB_DEPLOY_KEY` is deprecated but still accepted as an alias.

###### [GIT_COMMENT_ENABLED](#git-comment-enabled) {#git-comment-enabled}
When `true`, Harbor posts site information as a comment on the associated GitHub pull request or GitLab merge request after the site is first created. Requires `GIT_TOKEN` and `GIT_ISSUE_NUMBER`, plus a supported Git API provider (`github`, `gitlab`, or `gitlab-custom` via `FORGE_GIT_API_PROVIDER` / `FORGE_GIT_PROVIDER`).

See [Announcement Comments (GitHub / GitLab)](/docs/features/announcement-comments) for workflow examples.

```yaml
GIT_COMMENT_ENABLED: true
```

###### [GIT_ISSUE_NUMBER](#git-issue-number) {#git-issue-number}
The pull request number (GitHub) or merge request **iid** (GitLab) Harbor should comment on. On GitHub Actions, `${{ github.event.number }}` is typical. On GitLab CI, use the MR iid (`$CI_MERGE_REQUEST_IID`), not the global merge request id (`CI_MERGE_REQUEST_ID`).

```yaml
GIT_ISSUE_NUMBER: ${{ github.event.number }}
```

###### [FORGE_DEPLOY_KEY_PUBLIC](#forge-deploy-key-public) / [FORGE_DEPLOY_KEY_PRIVATE](#forge-deploy-key-public) {#forge-deploy-key-public}
Optional bring-your-own deploy keypair. Both must be set together. Useful when Harbor cannot reach your Git API.

```yaml
FORGE_DEPLOY_KEY: true
FORGE_DEPLOY_KEY_PUBLIC: ${{ secrets.FORGE_DEPLOY_KEY_PUBLIC }}
FORGE_DEPLOY_KEY_PRIVATE: ${{ secrets.FORGE_DEPLOY_KEY_PRIVATE }}
```

###### [FORGE_SUBDOMAIN_PATTERN](#forge-subdomain-pattern) {#forge-subdomain-pattern}
Harbor constructs the site's subdomain based on your branch name. If your branch name follows a format like **YOUR_TEAM_SHORT_NAME-TICKET_ID** (e.g., **apt-123-added-new-feature**), you can employ a [regex pattern](https://en.wikipedia.org/wiki/Regular_expression) to abbreviate your subdomain name to **apt-123**.

```yaml
FORGE_SUBDOMAIN_PATTERN: /^[a-z]{1,3}-(\d{1,4})/i
```

###### [SUBDOMAIN_NAME](#subdomain-name) {#subdomain-name}
Use this flag to set the Forge site subdomain instead of deriving it from the branch name. Allowed characters: letters, digits, hyphens, and underscores.

On a **custom** [FORGE_DOMAIN](#forge-domain), `pr-${{ github.event.number }}` becomes `pr-123.YOUR_DOMAIN.com`.

On **on-forge.com**, that value is the base label only. Harbor always appends a stable hash, so the site is `https://pr-123-<hash>.on-forge.com`. Use the same `SUBDOMAIN_NAME`, `FORGE_SERVER`, and `FORGE_GIT_REPOSITORY` on teardown so Harbor can find that site. If Forge reports the suffixed name as taken, set `SUBDOMAIN_NAME` to a different value.

```yaml
SUBDOMAIN_NAME: pr-${{ github.event.number }}
```

###### [FORGE_DEPLOY_SCRIPT](#forge-deploy-script) {#forge-deploy-script}
By setting the [Forge deploy script](https://laravel.com/forge/docs/sites/deployments#deploy-script) environment key, you can seamlessly relay your custom bash deploy script to your new Forge site before project deployment. Forge's default script for sites created through the API may not include `composer install`; set this if your first deploy needs Composer. Here's a basic deploy script example:

```yaml
FORGE_DEPLOY_SCRIPT: "cd $FORGE_SITE_PATH; git pull origin $FORGE_SITE_BRANCH; composer install;"
```

For improved workflow readability and manage your deploy script easier, consider using a [GitHub action variable](https://docs.github.com/en/actions/learn-github-actions/variables).

Consider storing the deploy script below in a variable, e.g., LARAVEL_DEPLOY_SCRIPT:
```bash
cd $FORGE_SITE_PATH
git pull origin $FORGE_SITE_BRANCH
composer install
```

Then reference it inside the workflow like this:
```yaml
FORGE_DEPLOY_SCRIPT: ${{ vars.LARAVEL_DEPLOY_SCRIPT }}
```

###### [FORGE_ENV_KEYS](#forge-env-keys) {#forge-env-keys}
Add or update keys in the site [`.env` file](https://laravel.com/forge/docs/sites/environment-variables). Harbor [reads](https://laravel.com/forge/docs/api-reference/sites/get-env-content) the current file from Forge, merges your keys, validates the result, then writes it back with Forge's [update `.env` content](https://laravel.com/forge/docs/api-reference/sites/update-env-content) API (`environment` in the request body).

**Harbor default:** unset. When empty, Harbor does not merge `FORGE_ENV_KEYS` (it may still write database credentials and `APP_URL` as described below). Requires the `site:manage-environment` token scope.

Write one `KEY=value` assignment per entry. Separate entries with **newlines, semicolons, or both**. Newlines always start a new entry, even when the string also contains `;`. A `;` separates entries only outside single or double quotes, so a quoted value can contain `;` and newlines.

```yaml
FORGE_ENV_KEYS: "GOOGLE_API=${{ secrets.GOOGLE_API }}; SMS_API=${{ secrets.SMS_API }}"
```

A YAML block scalar is usually easier to read, and is the right shape for multiline values:

```yaml
FORGE_ENV_KEYS: |
  APP_NAME="My App"
  APP_DEBUG=0
  GOOGLE_API=${{ secrets.GOOGLE_API }}
  DATABASE_URL="mysql://user:pass@host/db?options=a;b;c"
```

You can also store the whole block in a GitHub Actions secret:

```yaml
FORGE_ENV_KEYS: ${{ secrets.LARAVEL_ENV_KEYS }}
```

**Parsing**

- Keys are trimmed. Carriage returns (`\r`) are stripped from values.
- Lines whose first non-whitespace character is `#` are skipped (including a `# comment` after a semicolon).
- `0` is a real value: `APP_DEBUG=0` is kept. Empty unquoted values such as `APP_KEY=` are dropped, but an empty quoted value such as `APP_KEY=""` is kept (written as an empty string).
- Quotes around a value are kept and written into the `.env` file as you typed them. Quote values that contain spaces, `;`, or newlines, for example `APP_NAME="My App"`. Laravel documents the same quoting rule for [values with spaces](https://laravel.com/docs/12.x/configuration#environment-variable-types).
- A multiline value must be **double-quoted**. Single-quoted values cannot span lines: Harbor's parser may accept them, but Forge (phpdotenv) rejects them.

**How Harbor merges into the existing `.env`**

Harbor always splits the site `.env` on newlines, never on `;`. A `;` in a value or a comment stays part of that line.

- Quoted values stay together across lines, including escaped quotes inside double-quoted values (for example a PEM key, or `say \"hi\"`).
- Comments (first non-whitespace character `#`) are left untouched.
- `export X=` and `X = y` match the key `X`, so an override replaces the existing line instead of appending a duplicate. Every repeated occurrence of that key is replaced.
- Keys that are not in this merge (for example a `MANUAL_ONLY` key you added in Forge) are kept.
- Merging is idempotent: running provision again with the same keys does not add blank lines.

Before calling Forge, Harbor validates the merged file with phpdotenv (`Dotenv::parse`) - the same check Forge applies. If the file is invalid, Harbor fails early with a message that starts `The merged .env file is invalid and Forge would reject it`. Anything Forge would reject fails here, including:

- Unquoted values with spaces (`APP_NAME=My App` instead of `APP_NAME="My App"`)
- An unclosed quote followed by more lines
- Multiline single-quoted values
- Trailing text after a closing quote

**Harbor-written keys.** When Harbor creates a database, it also merges the database credentials. When the site uses SSL or an [on-forge.com domain](#forge-domain), it writes `APP_URL` to the site link. Those keys override the same names in `FORGE_ENV_KEYS`. On an existing site, the values in `FORGE_ENV_KEYS` overwrite what is in the site `.env` on every provision, including values someone edited in Forge, unless [FORGE_ENV_KEEP_EXISTING](#forge-env-keep-existing) is `true`.

See [Queues and Horizon](/docs/features/queues-and-horizon) for a worked example that isolates Redis prefixes per preview.

###### [FORGE_ENV_KEEP_EXISTING](#forge-env-keep-existing) {#forge-env-keep-existing}
Keep values already set in an existing site's [`.env` file](https://laravel.com/forge/docs/sites/environment-variables) instead of overwriting them on later provisions. Harbor's default is `false`, so matching keys from [FORGE_ENV_KEYS](#forge-env-keys) still overwrite on every `harbor provision`.

When this is `true` and the site **already exists**, Harbor adds only keys that are missing or empty. A value already set, including one you edited in Forge's Environment tab, is kept. A newly created site always gets every key (Forge copies `.env.example` on create, with placeholders such as `APP_ENV=local`).

```yaml
FORGE_ENV_KEEP_EXISTING: true
```

A key counts as existing only if it has a non-empty value:

- `STRIPE_KEY=` and `EMPTY=""` are filled from `FORGE_ENV_KEYS`.
- A commented `# MAIL_HOST=old` is treated as missing, so `MAIL_HOST` is added as a new line (the comment stays).
- A value that is only whitespace counts as empty and is filled in.
- `APP_DEBUG=0` is a real value and is kept.
- Database credentials are only written when Harbor creates the database for a newly created site, so this setting never affects them.
- `APP_URL` has no special case: Harbor sets it on the first run (on-forge sites, and custom domains when [FORGE_SSL_REQUIRED](#forge-ssl-required) is `true`), then a change in Forge is kept.

If every incoming key already has a value, Harbor does not write the `.env` file. Harbor logs `Keeping existing environment variables: KEY, ...` (names only).

Leave this `false` when the workflow is the source of truth for those keys. Set it to `true` when you edit values in Forge between pushes and do not want Harbor to put the GitHub values back.

Changing a secret in GitHub Actions will not update an existing preview while this flag is on. Blank the key in Forge, or tear the site down and provision again.

Requires `server:view` to [read](https://laravel.com/forge/docs/api-reference/sites/get-env-content) the `.env` and `site:manage-environment` to [update](https://laravel.com/forge/docs/api-reference/sites/update-env-content) it.

If the first provision creates the site but fails before the env step, a rerun treats the site as existing and can keep placeholder values from `.env.example`. Tear the site down and provision again. Clearing a key in Forge on purpose (`STRIPE_KEY=`) fills it again on the next provision. If Harbor cannot parse the existing `.env` with phpdotenv, it applies every key instead of keeping existing values.

###### [FORGE_NGINX_TEMPLATE](#forge-nginx-template) {#forge-nginx-template}
This key allows you to specify a custom [Nginx template](https://laravel.com/forge/docs/servers/nginx-templates) ID. This is useful when you need to tweak the default Nginx settings to cater to specific requirements of your application.

```yaml
FORGE_NGINX_TEMPLATE: 1234
```

###### [FORGE_NGINX_VARIABLES](#forge-nginx-variables) {#forge-nginx-variables}
Replace custom `{{VARIABLE}}` placeholders in the site [Nginx configuration](https://laravel.com/forge/docs/api-reference/sites/update-nginx-configuration) after Harbor creates the site. Use this with a custom [Nginx template](https://laravel.com/forge/docs/servers/nginx-templates) (`FORGE_NGINX_TEMPLATE`) that includes placeholders Forge does not substitute itself. Forge's own template variables (`{{DIRECTORY}}`, `{{SITE}}`, and the others listed in those docs) are filled in when Forge creates the site.

**Harbor default:** unset. Harbor applies these replacements only when it **creates** the site, not on later provision runs. Requires the `site:manage-nginx` token scope.

Use `KEY=value` (the same parser as [FORGE_ENV_KEYS](#forge-env-keys)). Separate entries with newlines, semicolons, or both. Newlines always start a new entry, even when the string also contains `;`. A `;` separates entries only outside quotes, so quote a value that contains `;` or spans lines. An **unquoted** value that spans lines inside a `;`-separated list loses its later lines.

Do not quote a value unless you want the quote characters written into the Nginx config.

Put `{{NUXT_CUSTOM_PORT}}` in the template where the port should go, then set:

```yaml
FORGE_NGINX_VARIABLES: "NUXT_CUSTOM_PORT=8182"
```

Several variables:

```yaml
FORGE_NGINX_VARIABLES: |
  NUXT_CUSTOM_PORT=8182
  API_UPSTREAM=127.0.0.1:3000
```

###### [FORGE_PHP_VERSION](#forge-php-version) {#forge-php-version}
Specify the [PHP version](https://laravel.com/forge/docs/servers/php) Forge should use for the site (for example `php83` or `php84`). When omitted, Harbor does not send `php_version`, so Forge uses the server's default PHP version. The version must already be installed on the server.

Harbor also runs its own commands with the site's PHP binary (`php84` becomes `php8.4`): the [scheduler job](#forge-job-scheduler), the Inertia.js SSR daemon and its `inertia:stop-ssr` deploy script line, and the [database seeder](#forge-db-seed). They use the PHP version Forge reports for the site, even when `FORGE_PHP_VERSION` is not set. Plain `php` is used only when no version is known.

```yaml
FORGE_PHP_VERSION: php81
```

###### [FORGE_PROJECT_TYPE](#forge-project-type) {#forge-project-type}
Indicate the [site type](https://laravel.com/forge/docs/api-reference/sites/create-site) Forge should create (`type` in the create-site API). Harbor's default is `php`. Forge also accepts types such as `laravel`, `symfony`, `statamic`, `nuxtjs`, `nextjs`, and `static-html`.

```yaml
FORGE_PROJECT_TYPE: php
```

###### [FORGE_DIRECTORY](#forge-directory) {#forge-directory}
The [web directory](https://laravel.com/forge/docs/sites/the-basics) Nginx serves for the site. Harbor sends this as `web_directory` on Forge's [create-site API](https://laravel.com/forge/docs/api-reference/sites/create-site). Harbor's default is `/public`, which matches Forge's default for most site types.

The value must not contain whitespace.

```yaml
FORGE_DIRECTORY: /public
```

###### [FORGE_ROOT_DIRECTORY](#forge-root-directory) {#forge-root-directory}
Optional. Sets Forge's application **root directory** (`root_directory` on the [create-site API](https://laravel.com/forge/docs/api-reference/sites/create-site)) when Harbor creates the site.

Use this when the app does not live at the repository root - for example a monorepo where Laravel sits under `/apps/api`. Forge added this so you can [serve applications housed within monorepos](https://laravel.com/forge/docs/changelog).

**Default:** unset. When omitted or empty, Harbor does not send `root_directory`, so Forge applies its own default.

The value must not contain whitespace (Forge's API pattern is `^[^\s]+$`). Harbor passes the string through unchanged.

This is separate from [FORGE_DIRECTORY](#forge-directory) (`web_directory`), which is the directory Nginx serves - typically `/public` relative to the application root.

```yaml
FORGE_ROOT_DIRECTORY: /apps/api
```

Example in a harbor-deploy workflow:

```yaml
- name: Start Provisioning
  env:
      FORGE_TOKEN: ${{ secrets.FORGE_TOKEN }}
      FORGE_SERVER: ${{ secrets.FORGE_SERVER }}
      FORGE_ORGANIZATION: ${{ secrets.FORGE_ORGANIZATION }}
      FORGE_GIT_REPOSITORY: ${{ github.repository }}
      FORGE_GIT_BRANCH: ${{ github.head_ref }}
      FORGE_ROOT_DIRECTORY: /apps/api
  run: harbor provision
```

###### [FORGE_SITE_ISOLATION](#forge-site-isolation) {#forge-site-isolation}
A flag to determine if [user isolation](https://laravel.com/forge/docs/sites/user-isolation) is required. By default, it's set to false.

```yaml
FORGE_SITE_ISOLATION: true
```

###### [FORGE_JOB_SCHEDULER](#forge-job-scheduler) {#forge-job-scheduler}
This flag indicates whether Harbor should create a [scheduled job](https://laravel.com/forge/docs/resources/scheduler) for Laravel's task scheduler. By default, it's set to false. The job runs with the site's PHP version (see [FORGE_PHP_VERSION](#forge-php-version)), for example `php8.4`. A job made by an older Harbor version with plain `php` counts as already in place, and teardown removes it.

```yaml
FORGE_JOB_SCHEDULER: true
```

###### [FORGE_DAEMONS](#forge-daemons) {#forge-daemons}
Create [daemons](https://laravel.com/forge/docs/resources/background-processes) on the Forge server for a new preview site, for example to run Laravel Horizon. Put one daemon per line. By default, it's unset.

```yaml
FORGE_DAEMONS: |
  php artisan horizon --stopwaitsecs=3600
```

Each daemon runs as the site's user, from the site's directory, unless you change that with an option. You can add these options after the command:

| Option | Default | Meaning |
|---|---|---|
| `--processes=` | `1` | How many processes to run |
| `--user=` | the site user | The user that runs the command |
| `--directory=` | the site directory | The working directory |
| `--startsecs=` | Forge default | Seconds the process must stay up to count as started |
| `--stopwaitsecs=` | `10` | Seconds Supervisor waits for a graceful stop. Set it longer than your longest job. |
| `--stopsignal=` | `SIGTERM` | The signal used to stop the process |

Harbor reads every `--` option on the line as one of its own. If the command has options of its own, put the command in quotes:

```yaml
FORGE_DAEMONS: |
  "php artisan queue:work redis --tries=3" --processes=2
```

Harbor creates daemons only when it creates the site, and [teardown](/docs/teardown) removes them. Requires the `server:create-daemons` and `server:delete-daemons` token scopes. To run several previews with Horizon on one server, see [Queues and Horizon](/docs/features/queues-and-horizon).

###### [FORGE_QUEUE_WORKERS](#forge-queue-workers) {#forge-queue-workers}
Create Laravel queue workers for a new preview site. Harbor creates each worker as a server daemon. Put one worker per line: first the queue connection, then any options. By default, it's unset.

```yaml
FORGE_QUEUE_WORKERS: |
  redis --queue=default,emails --tries=3 --daemon
  database --queue=reports --timeout=300 --daemon
```

| Option | Default | Meaning |
|---|---|---|
| `--daemon` | off | Run `queue:work`. Without it, Harbor runs `queue:listen`. |
| `--queue=` | the connection's default | The queues to work, separated by commas |
| `--numprocs=` | `1` | How many worker processes to run |
| `--php_version=` | `php` | The PHP binary, for example `php8.3` |
| `--timeout=`, `--sleep=`, `--delay=`, `--tries=`, `--memory=` | `--sleep` is `3`, the rest unset | Passed to the worker command |
| `--environment=` | | Passed to the worker as `--environment` |
| `--directory=` | the site directory | The working directory |
| `--stopwaitsecs=` | `10` | Seconds Supervisor waits for a graceful stop |
| `--force` | off | Run even in maintenance mode |

The first line above becomes `php artisan queue:work redis --queue=default,emails --sleep=3 --tries=3`. Like daemons, workers are created only with a new site and removed on teardown. If you use Horizon, run it with [FORGE_DAEMONS](#forge-daemons) instead of queue workers.

###### [FORGE_AUTO_SOURCE_REQUIRED](#forge-auto-source-required) {#forge-auto-source-required}
A flag to determine if environment variables should be auto-sourced during deployment. By default, it's set to false. Enable this if your deployment process requires environment variables to be sourced automatically.

```yaml
FORGE_AUTO_SOURCE_REQUIRED: true
```

###### [FORGE_DB_CREATION_REQUIRED](#forge-db-creation-required) {#forge-db-creation-required}
Indicate if Harbor should [create a database](https://laravel.com/forge/docs/resources/databases) on the Forge server during provisioning. By default, it's set to false.

Use this with [FORGE_DB_IMPORT_SQL](#forge-db-import-sql) or [FORGE_DB_SEED](#forge-db-seed) so the preview has its own database. See [Database Import and Seeding](/docs/features/database-import-and-seeding).

```yaml
FORGE_DB_CREATION_REQUIRED: true
```

###### [FORGE_DB_NAME](#forge-db-name) {#forge-db-name}
If present, replaces the username/database name created automatically by formatting the branch name.

```yaml
FORGE_DB_NAME: custom_db_name
```

###### [FORGE_DB_IMPORT_SQL](#forge-db-import-sql) {#forge-db-import-sql}
A SQL dump Harbor imports into the preview database **before** the first [deployment](https://laravel.com/forge/docs/sites/deployments) of a new site. Harbor's default is unset (`null`) - no import.

Set this to either:

- An **absolute path** to a dump already on the Forge server (for example `/home/forge/dumps/preview.sql`)
- An **`https://` URL** (case-insensitive) that the **Forge server** downloads (for example an S3 or other pre-signed URL)

`http://` values are **not** treated as URLs. Harbor reads them as a path on the server, the same as `/home/forge/dumps/preview.sql`.

Harbor does not copy the dump from your GitHub Actions runner. The Forge [site command](https://laravel.com/forge/docs/sites/commands) runs as the site user (usually `forge`, or the isolated user when you enable [user isolation](https://laravel.com/forge/docs/sites/user-isolation)).

For a server path, use an absolute path. On a new site the site root does not yet contain your repository. Harbor reads `.gz` with `gunzip <`, `.zip` with `unzip -p`, and anything else with `cat`.

When the value starts with `https://`, Harbor runs **one** site command that:

1. Downloads the dump with `curl -fsSL --retry 3` into a temporary directory (`mktemp -d`)
2. Chooses the format from the **URL path's** file extension (query string and fragment are ignored for this): `.gz` (`gunzip <`), `.zip` (`unzip -p`), and any other extension or no extension as plain SQL (`cat`)
3. Imports into [MySQL, MariaDB, or PostgreSQL](https://laravel.com/forge/docs/resources/databases) using the same database client as a server path
4. Removes the temporary directory (an `EXIT` trap runs even if a step fails)

Harbor imports into the database named by [FORGE_DB_NAME](#forge-db-name), or the formatted branch name if that is unset.

On a **new** site, Harbor waits for Forge to finish creating the database user (about 60 seconds of retries in one site command) before importing. On an **existing** site, Harbor reads `DB_USERNAME`, `DB_PASSWORD`, `DB_HOST`, and `DB_PORT` from the site `.env` - only when you also set [FORGE_DB_IMPORT_ON_DEPLOYMENT](#forge-db-import-on-deployment).

A missing file, failed download (for example HTTP 404), missing credentials, a user that is not ready in time, or a failed import logs a warning and **continues** provisioning. Forge stops a site command after 5 minutes, so a slow download plus a large import may not finish.

Harbor strips the query string and fragment from `https://` URLs in **its own** log output, so a pre-signed URL's signature is not printed in CI logs. Forge still stores the full site command text in [command history](https://laravel.com/forge/docs/sites/commands#command-history) - a signed URL appears there, just like the database password already does. Put a signed URL in a GitHub Actions secret, because GitHub prints the step's environment in the step header and masks only values that come from secrets.

Requires the `site:manage-commands` token scope. Full walkthrough: [Database Import and Seeding](/docs/features/database-import-and-seeding).

```yaml
FORGE_DB_CREATION_REQUIRED: true
FORGE_DB_IMPORT_SQL: /home/forge/dumps/preview.sql
```

```yaml
FORGE_DB_IMPORT_SQL: ${{ secrets.PREVIEW_DUMP_URL }}
```

###### [FORGE_DB_IMPORT_ON_DEPLOYMENT](#forge-db-import-on-deployment) {#forge-db-import-on-deployment}
When `true`, Harbor imports [FORGE_DB_IMPORT_SQL](#forge-db-import-sql) on every provision run, not only when the site is first created. Harbor's default is `false`.

Use this when the dump URL (or the file on the server) should refresh an existing preview. On an existing site, Harbor reads `DB_USERNAME`, `DB_PASSWORD`, `DB_HOST`, and `DB_PORT` from the site [`.env`](https://laravel.com/forge/docs/sites/environment-variables) (`site:manage-environment`). Without this flag, a later `harbor provision` on the same preview does not re-import.

The dump is loaded into the existing database, so it must drop its tables before it creates them. `mysqldump` does this by default. For Postgres, create the dump with `pg_dump --clean --if-exists`: without it, the first `CREATE TABLE` stops the import and nothing is refreshed.

```yaml
FORGE_DB_IMPORT_SQL: ${{ secrets.PREVIEW_DUMP_URL }}
FORGE_DB_IMPORT_ON_DEPLOYMENT: true
```

###### [FORGE_DB_SEED](#forge-db-seed) {#forge-db-seed}
Run `php artisan db:seed --force` **once** on a new site, after the first deployment finishes. Harbor's default is `false`.

Accepted values:

- Boolean-like `true` / `false` / `1` / `0` / `yes` / `no` / `on` / `off` (case-insensitive) - `true` runs the default seeder
- A seeder class name in `database/seeders`, for example `DemoSeeder` - runs `--class=<SeederClass>`

Harbor uses the site's [PHP version](https://laravel.com/forge/docs/servers/php) binary (`PHP 8.5` or `php85` becomes `php8.5`). The command is a Forge [site command](https://laravel.com/forge/docs/sites/commands) from the site's root directory, so it runs after Composer and migrations in your [deploy script](https://laravel.com/forge/docs/sites/deployments#deploy-script) have already completed.

If the first deployment fails or times out, Harbor skips the seed and the provision fails (see [FORGE_WAIT_ON_DEPLOY](#forge-wait-on-deploy)). If only the seed command fails, Harbor logs a warning and **continues** provisioning. Seeding never runs again on later deploys of the same site.

Requires the `site:manage-commands` token scope. If your seeders use factories, do not pass `--no-dev` to `composer install` in the deploy script - Faker must be on the server.

```yaml
FORGE_DB_SEED: true
```

```yaml
FORGE_DB_SEED: DemoSeeder
```

###### [FORGE_SSL_REQUIRED](#forge-ssl-required) {#forge-ssl-required}
Whether Harbor should request a Let's Encrypt certificate for a **custom-domain** site. Harbor's default is `false`. See Forge's [domains and certificates](https://laravel.com/forge/docs/sites/domains) docs for Let's Encrypt and custom certificates.

Forge's [on-forge.com domains](https://laravel.com/forge/docs/sites/domains#forge-domains) already serve HTTPS through Cloudflare, so Harbor skips Let's Encrypt when it is using an on-forge domain - even if you set `FORGE_SSL_REQUIRED=true`. Harbor still writes `APP_URL` in the site `.env` to the suffixed https URL.

For custom domains, set this to `true` so Harbor requests a certificate, uses `https://` in the site link, and writes that https URL to `APP_URL`. You need DNS for that host (typically [a wildcard record](https://en.wikipedia.org/wiki/Wildcard_DNS_record) pointing at your Forge server).

```yaml
FORGE_SSL_REQUIRED: true
```

###### [FORGE_QUICK_DEPLOY](#forge-quick-deploy) {#forge-quick-deploy}
This flag maps to Forge's [Push to deploy](https://laravel.com/forge/docs/sites/deployments#push-to-deploy) setting (`push_to_deploy` on site create). Harbor's default is `false`. Forge itself enables push to deploy by default for new GitHub, GitLab, and Bitbucket sites; set this to `true` only if you want Harbor preview sites to redeploy on every push to the configured branch.

```yaml
FORGE_QUICK_DEPLOY: true
```

**Caution**: If you intend to enable this feature on your site, ensure the harbor-deploy workflow does not get triggered when updating your pull request or branch.

###### [FORGE_WAIT_ON_SSL](#forge-wait-on-ssl) {#forge-wait-on-ssl}
A flag to pause the provisioning process until the SSL setup completes. By default, it's set to true, ensuring that the provisioning doesn't proceed until the SSL is fully set up.

```yaml
FORGE_WAIT_ON_SSL: true
```

###### [FORGE_WAIT_ON_DEPLOY](#forge-wait-on-deploy) {#forge-wait-on-deploy}
This flag pauses the provisioning process until the site deployment completes. By default, it's true, ensuring a smooth and complete deployment before any subsequent steps.

Harbor follows the real deployment that it started, not the site status. If that deployment fails or times out, Harbor prints the deployment output, or a link to the site in Forge if the output can't be fetched. The other steps still run, but `provision` then exits with code 1 and does not print "Provisioning complete!". On a new site with pull request comments turned on, the comment also notes that the deployment failed.

When [FORGE_DB_SEED](#forge-db-seed) is set on a **new** site, Harbor always waits for that first deployment to finish (so seeders run after Composer and migrations), even if you set this to `false`. See [Database Import and Seeding](/docs/features/database-import-and-seeding#seed-after-the-first-deploy).

```yaml
FORGE_WAIT_ON_DEPLOY: true
```

###### [FORGE_TIMEOUT_SECONDS](#forge-timeout-seconds) {#forge-timeout-seconds}
This flag indicates how much time should be allowed for the deployment process. Defaults to 180 seconds.

This timeout covers every deployment wait, including the wait for the first deployment before [FORGE_DB_SEED](#forge-db-seed) runs. Forge itself limits a [deployment](https://laravel.com/forge/docs/sites/deployments) to 10 minutes and a [site command](https://laravel.com/forge/docs/sites/commands) to 5 minutes.

```yaml
FORGE_TIMEOUT_SECONDS: 180
```

###### [FORGE_RATE_LIMIT_RETRIES](#forge-rate-limit-retries) {#forge-rate-limit-retries}
How many times Harbor sends a request again after Forge answers `429 Too Many Requests`. Defaults to `3`. Set `0` to turn retrying off, so Harbor stops on the first 429. A blank value keeps the default. A negative value or a value that is not a number is rejected.

Before each retry, Harbor waits the number of seconds in the `Retry-After` header that Forge sends, or 60 seconds if the header is missing. Only 429 is retried. Other errors behave as before. If the request is still rate limited after the last retry, it fails.

```yaml
FORGE_RATE_LIMIT_RETRIES: 3
```

**Caution**: There is no overall time limit. Each rate-limited request can wait for minutes. Harbor waits before every retry, so with the default of 3 and a 60-second wait, one request waits 3 minutes. A longer `Retry-After` means a longer wait.

###### [FORGE_ENVIRONMENT_URL](#forge-environment-url) {#forge-environment-url}
Optional. Overrides the site URL Harbor publishes (pull request comments, Slack, and `APP_URL` when Harbor sets it). When omitted, Harbor uses the suffixed `https://` on-forge URL, or `http(s)://` plus the site name for custom domains based on [FORGE_SSL_REQUIRED](#forge-ssl-required).

```yaml
FORGE_ENVIRONMENT_URL: https://custom-url.test
```

###### [AUTH_PASSWORD](#auth-password) {#auth-password}
Optional. Setting it makes Harbor add one Forge security rule over the whole site, so visitors must log in. The password must not contain spaces. See [Password Protection](/docs/features/password-protection) for when the login is posted and how to change or remove it.

```yaml
AUTH_PASSWORD: ${{ secrets.PREVIEW_PASSWORD }}
```

###### [AUTH_USERNAME](#auth-username) {#auth-username}
Optional. The username for [password protection](/docs/features/password-protection). Defaults to `preview`. It needs [AUTH_PASSWORD](#auth-password).

```yaml
AUTH_USERNAME: preview
```
