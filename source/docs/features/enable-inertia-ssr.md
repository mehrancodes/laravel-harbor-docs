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
Harbor starts the SSR daemon and adds the `inertia:stop-ssr` line to the deploy script with the site's PHP binary, for example `php8.4 artisan inertia:start-ssr`. The version is the one Forge reports for the site, which you can set with [FORGE_PHP_VERSION](/docs/configuration#forge-php-version). Plain `php` is used only when no version is known.

Harbor creates the daemon only for newly made sites. A preview made by an older Harbor version keeps its old daemon, which runs plain `php`. Teardown removes both the old and the new daemon.

#### [Update Teardown Workflow](#update-teardown-workflow) {#update-teardown-workflow}
Ensure that when tearing down the preview environment, you include the `INERTIA_SSR_ENABLED=true` environment variable in your `harbor-cleanup.yml` workflow.