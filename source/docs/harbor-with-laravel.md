---
title: Use Harbor with Laravel
description: Previewing a Laravel Project with Harbor 
extends: _layouts.documentation
section: content
---
# Previewing a Laravel Project with Harbor

The goal of this example is to show you how to automate the site provisioning and deployment on staging servers for your Laravel projects using the Laravel Forge. We use GitHub Action workflows to trigger the Harbor when we create or merge a Pull Request with our new changes to automatically create the site on the server.

Feel free to take a look at this example on the [harbor-laravel-sample](https://github.com/mehrancodes/harbor-laravel-sample) repository.

![Harbor site info comment on pull requests](/assets/docs/harbor-site-info-comment-on-pull-requests.png)

### [Get Laravel Forge ready](#prepare-laravel-forge-server) {#prepare-laravel-forge-server}

Let's start by making sure your Laravel Forge server is ready for site provisioning. Using Harbor, a robust wrapper for Laravel Forge, simplifies your site creation process. For your server's prerequisites, see [Prerequisites](/docs/prerequisites). Forge's own guides for [creating servers](https://laravel.com/forge/docs/servers/the-basics) and [creating sites](https://laravel.com/forge/docs/sites/the-basics) are also useful background.

### [Setting up the project for deployment](#setting-up-the-project-for-deployment) {#setting-up-the-project-for-deployment}

Once you've got Laravel Forge set up, you're ready to get your Laravel project up and running quickly. It's pretty easy to customize the Harbor site creation and deployment process. Harbor lets us easily configure it via the environment keys it uses to provision our site. Required keys include the Forge API token, server ID, and organization slug (`FORGE_ORGANIZATION`). A custom domain is not required - Harbor can use Forge's free [on-forge.com domains](/docs/configuration#forge-domain). Other optional keys help with challenges you might run into during provision.

Let’s start by adding our first GitHub workflow. For our Laravel project, we'd add a new file called `harbor-deploy.yml` under `.github/workflows/`. Know more about [GitHub workflows.](https://docs.github.com/en/actions/using-workflows)

```yaml
name: harbor-deploy
on:
  pull_request:
    types: [opened, edited, reopened, synchronize, ready_for_review]
jobs:
  harbor-deploy:
    if: |
      github.event.pull_request.draft == false &&
      (
          (
              contains(github.event.pull_request.title, '[harbor]') &&
              contains(fromJson('["opened", "reopened", "synchronize", "ready_for_review"]'), github.event.action)
          ) ||
          (
              github.event.action == 'edited' &&
              contains(github.event.pull_request.title, '[harbor]') &&
              github.event.changes.title.from &&
              !contains(github.event.changes.title.from, '[harbor]')
          )
      )
    concurrency:
      group: harbor-${{ github.event.pull_request.number }}
      cancel-in-progress: false
    runs-on: ubuntu-latest
    container:
      image: kirschbaumdevelopment/laravel-test-runner:8.3
    steps:
      - name: Install Harbor via Composer
        run: composer global require mehrancodes/laravel-harbor:^2.2 -q
      - name: Start Provisioning
        env:
            FORGE_TOKEN: ${{ secrets.FORGE_TOKEN }}
            FORGE_SERVER: ${{ secrets.FORGE_SERVER }}
            FORGE_ORGANIZATION: ${{ secrets.FORGE_ORGANIZATION }}
            FORGE_GIT_REPOSITORY: ${{ github.repository }}
            FORGE_GIT_BRANCH: ${{ github.head_ref }}
            SUBDOMAIN_NAME: pr-${{ github.event.number }}
        run: harbor provision
```

Adding **"[harbor]"** to the title of a pull request lets us create a site when we create a new pull request or edit an existing one. It also handles deploying new changes coming to our pull request. You can trigger the workflow however you want.

Harbor knows which Forge server to create sites on. With `FORGE_DOMAIN` omitted, it uses Forge's free [on-forge.com domain](/docs/configuration#forge-domain) - the easy way to start, with no custom domain or wildcard DNS. Harbor always suffixes the label with a stable hash, so pull request 11 becomes `https://pr-11-1a2b3c.on-forge.com`. Harbor also writes `APP_URL` in the site `.env` to that suffixed https URL.

The **label** is [SUBDOMAIN_NAME](/docs/configuration#subdomain-name) if you set it, otherwise the slugged [FORGE_GIT_BRANCH](/docs/configuration#forge-git-branch). You can also shorten the branch with [FORGE_SUBDOMAIN_PATTERN](/docs/configuration#forge-subdomain-pattern). This example sets `SUBDOMAIN_NAME` to `pr-` plus the pull request number so provision and teardown share the same label.

To use a **custom domain** you already point at the server instead, add [FORGE_DOMAIN](/docs/configuration#forge-domain):

```yaml
    ...
    FORGE_GIT_BRANCH: ${{ github.head_ref }}
    FORGE_DOMAIN: laravel-harbor.com
    SUBDOMAIN_NAME: pr-${{ github.event.number }}
```

That would create **pr-11.laravel-harbor.com**. Custom domains are not hash-suffixed.

If you don't want to use the default PHP version used by the Laravel Forge, you could define your own. To do so, set [FORGE_PHP_VERSION](/docs/configuration#forge-php-version) to a version that is already installed on your Forge server.

```yaml
FORGE_PHP_VERSION: php83
```

Harbor uses the site's PHP binary (for example `php8.3`) for the [scheduler job](/docs/configuration#forge-job-scheduler), the [seeder](/docs/configuration#forge-db-seed), and [Inertia SSR](/docs/features/enable-inertia-ssr) if you enable it. If you omit this key, Forge still assigns the server's default PHP version to the site, and Harbor uses that — it does not fall back to plain `php` just because the key is missing.

If your Laravel app lives in a subdirectory of the repository (for example a [monorepo](https://laravel.com/forge/docs/changelog)), set [FORGE_ROOT_DIRECTORY](/docs/configuration#forge-root-directory) so Forge uses that path as the application root when it creates the site. [FORGE_DIRECTORY](/docs/configuration#forge-directory) remains the web directory Nginx serves (Harbor default `/public`):

```yaml
FORGE_ROOT_DIRECTORY: /apps/api
```

If you'd like to specify some environment keys for your Laravel project, Harbor makes it easy with [FORGE_ENV_KEYS](/docs/configuration#forge-env-keys). Separate keys with a semicolon, a newline, or both. Quote values that contain spaces (write `APP_NAME="My App"`, not `APP_NAME=My App`). `APP_DEBUG=0` is kept; an empty unquoted value such as `APP_KEY=` is dropped. By default Harbor overwrites matching keys on every provision; set [FORGE_ENV_KEEP_EXISTING](/docs/configuration#forge-env-keep-existing) to `true` if you edit values in Forge and want those edits kept on later runs.

```yaml
FORGE_ENV_KEYS: "GOOGLE_API=${{ secrets.GOOGLE_API }}; SMS_API=${{ secrets.SMS_API }}"
```

A YAML block is easier when you have several keys or a multiline value:

```yaml
FORGE_ENV_KEYS: |
  APP_NAME="My App"
  APP_DEBUG=0
  GOOGLE_API=${{ secrets.GOOGLE_API }}
```

Let's tell Harbor to create a database for our project and update our database credentials environment keys. Enable the job scheduler, and pass a custom deploy script (Forge's default script for API-created sites may not include `composer install`):

```yaml
FORGE_JOB_SCHEDULER: true
FORGE_DB_CREATION_REQUIRED: true
FORGE_DEPLOY_SCRIPT: "cd $FORGE_SITE_PATH; git pull origin $FORGE_SITE_BRANCH; composer install;"
```

To load a SQL dump before the first deploy, set [FORGE_DB_IMPORT_SQL](/docs/configuration#forge-db-import-sql) to a file already on the server, or to an `https://` URL the Forge server downloads (S3 and other pre-signed URLs). To run `php artisan db:seed --force` once after that deploy, set [FORGE_DB_SEED](/docs/configuration#forge-db-seed). See [Database Import and Seeding](/docs/features/database-import-and-seeding):

```yaml
FORGE_DB_IMPORT_SQL: ${{ secrets.PREVIEW_DUMP_URL }}
FORGE_DB_SEED: true
```

On-forge sites already serve HTTPS through Cloudflare, so you do not need [FORGE_SSL_REQUIRED](/docs/configuration#forge-ssl-required) there - Harbor skips Let's Encrypt and still sets `APP_URL` to the suffixed https URL. Set `FORGE_SSL_REQUIRED: true` only for a **custom domain**, and only after you have [wildcard DNS](https://en.wikipedia.org/wiki/Wildcard_DNS_record) pointing at your Forge server.

Last but not least, you might want to tell Harbor to send you the site's link and database info in your pull request when it's done.

```yaml
GIT_COMMENT_ENABLED: true
GIT_TOKEN: ${{ github.token }}
GIT_ISSUE_NUMBER: ${{ github.event.number }}
```

After you add **"[harbor]"** to your pull request, the `harbor-deploy` workflow should be triggered to provision the site, and update it every time you commit a new change.

The `concurrency` group keeps it to one Harbor run per pull request, so quick successive pushes queue up instead of racing to create the same site. See [One Run per Pull Request](/docs/provision#one-run-per-pull-request).

## [Start tearing down the site](#start-tearing-down-the-site) {#start-tearing-down-the-site}

Once the quality assurance for the new changes got done, it’s time to merge the pull request, and of course, erase the site we made for the pull request. Let’s add a new workflow named `harbor-cleanup.yml` under `.github/workflows/` to tell Harbor make this process automated for us!

```yaml
name: harbor-cleanup
on:
  pull_request:
    types: [closed, edited]
jobs:
  harbor-cleanup:
    if: |
      github.event.pull_request.draft == false &&
      (
          (
              contains(github.event.pull_request.title, '[harbor]') &&
              github.event.action == 'closed'
          ) ||
          (
              github.event.action == 'edited' &&
              contains(github.event.changes.title.from, '[harbor]') &&
              !contains(github.event.pull_request.title, '[harbor]')
          )
      )
    concurrency:
      group: harbor-${{ github.event.pull_request.number }}
      cancel-in-progress: false
    runs-on: ubuntu-latest
    container:
      image: kirschbaumdevelopment/laravel-test-runner:8.3
    steps:
      - name: Install Harbor
        run: composer global require mehrancodes/laravel-harbor:^2.2 -q
      - name: Start Teardown
        env:
          FORGE_TOKEN: ${{ secrets.FORGE_TOKEN }}
          FORGE_SERVER: ${{ secrets.FORGE_SERVER }}
          FORGE_ORGANIZATION: ${{ secrets.FORGE_ORGANIZATION }}
          FORGE_GIT_REPOSITORY: ${{ github.repository }}
          FORGE_GIT_BRANCH: ${{ github.head_ref }}
          SUBDOMAIN_NAME: pr-${{ github.event.number }}
        run: harbor teardown
```

As you may have noticed, the workflow is almost the same as the `harbor-deploy.yml` workflow, but it only runs when we close or merge a pull request that contains the **"[harbor]"** in the title. Use the same `SUBDOMAIN_NAME` (and the same `FORGE_DOMAIN` setting, if any) so Harbor can find the site to tear down.

In summary, Harbor is your go-to tool for effortlessly previewing Laravel projects. This tutorial has provided a step-by-step guide on server setup, project configuration, and teardown. However, our exploration doesn't end here. We're committed to covering a variety of examples beyond Laravel projects.

If you have a specific use case in mind, feel free to open an issue on the Harbor GitHub repository. Your input shapes our content, ensuring it remains relevant and valuable to the development community.

Stay tuned for more tutorials, tips, and examples as we navigate the ever-evolving world of web development. Happy coding!
