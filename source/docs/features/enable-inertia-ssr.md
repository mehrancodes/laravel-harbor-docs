---
title: Enable Inertia.js SSR via Harbor
description: Enable Server-Side Rendering for Inertia.js applications using Harbor 
extends: _layouts.documentation
section: content
---

# Enabling Inertia.js SSR

### [Overview](#overview) {#overview}
This documentation page provides instructions on enabling Server-Side Rendering (SSR) for Inertia.js applications using Harbor. SSR enhances the performance and SEO capabilities of your Inertia.js applications by rendering pages on the server-side before sending them to the client.

#### [Add Environment Variable For Provision](#add-environment-variable-for-provision) {#add-environment-variable-for-provision}
In your GitHub workflow file (`.github/workflows/harbor-deploy.yml`), add the following environment variable:

```yaml
env:
 INERTIA_SSR_ENABLED: true
```

This environment variable instructs Harbor to enable SSR for your Inertia.js application.

#### [PHP Version](#php-version) {#php-version}
When Harbor creates the site, it starts a Forge [background process](https://laravel.com/forge/docs/resources/background-processes) with `{php} artisan inertia:start-ssr` and appends `{php} artisan inertia:stop-ssr` to the [deploy script](https://laravel.com/forge/docs/sites/deployments#deploy-script). `{php}` is the site's [PHP version](/docs/configuration#forge-php-version) binary (for example `php8.4`), from the version Forge reports for the site, or `FORGE_PHP_VERSION` if the site has none. If Harbor cannot determine a version, it uses `php`.

Harbor does this only for a newly created site. An existing preview keeps whatever daemon it already has. [Teardown](/docs/teardown) removes a daemon started with either `php artisan inertia:start-ssr` or the versioned binary.

#### [Update Teardown Workflow](#update-teardown-workflow) {#update-teardown-workflow}
Ensure that when tearing down the preview environment, you include the `INERTIA_SSR_ENABLED=true` environment variable in your `harbor-cleanup.yml` workflow.
