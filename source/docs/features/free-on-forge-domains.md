---
title: Free on-forge.com domains
description: Provision Harbor preview sites on Forge's free on-forge.com domains without a custom domain or wildcard DNS.
extends: _layouts.documentation
section: content
---

# Free on-forge.com domains

### [Overview](#overview) {#overview}

Forge gives every site a free [on-forge.com domain](https://laravel.com/forge/docs/sites/domains#forge-domains), proxied through Cloudflare with HTTPS. Harbor can create preview sites in that mode so you do not need a custom domain, wildcard DNS, or Let's Encrypt.

This is available in Harbor **v2.1.2** and later (`composer global require mehrancodes/laravel-harbor:^2.0`).

### [When Harbor uses an on-forge domain](#when) {#when}

Harbor turns on-forge mode on when [FORGE_DOMAIN](/docs/configuration#forge-domain) is omitted, empty, or set to `on-forge.com` (case-insensitive after trimming). Any other value keeps custom-domain behavior unchanged.

| | Custom domain | On-forge |
|---|---|---|
| Enabled when | `FORGE_DOMAIN=example.com` | `FORGE_DOMAIN` unset/empty, or `FORGE_DOMAIN=on-forge.com` |
| Create payload | `domain_mode: custom`, `name: <label>.example.com` | `domain_mode: on-forge`, `name: <label>` |
| Label | [SUBDOMAIN_NAME](/docs/configuration#subdomain-name), or the slugged branch | same |
| Finding the site (re-provision / teardown) | exact `name` match | `name` equals the label or `<label>.on-forge.com` (custom-domain sites are not matched) |
| Site link / PR comment / Slack | `http(s)://` + site name, based on [FORGE_SSL_REQUIRED](/docs/configuration#forge-ssl-required) | the `https://` URL Forge returns (`url` attribute) |
| Let's Encrypt | if `FORGE_SSL_REQUIRED=true` | skipped (Cloudflare serves HTTPS) |
| `APP_URL` in the site `.env` | set when `FORGE_SSL_REQUIRED=true` | always set to the https link |

Forge's [create-site API](https://laravel.com/forge/docs/api-reference/sites/create-site) accepts `domain_mode` as `on-forge` or `custom`. Harbor sends only the label as `name` in on-forge mode; custom sites still send the full hostname.

### [Choose a distinctive label](#distinctive-label) {#distinctive-label}

The label is [SUBDOMAIN_NAME](/docs/configuration#subdomain-name) if you set it; otherwise Harbor slugs `FORGE_GIT_BRANCH` (and applies [FORGE_SUBDOMAIN_PATTERN](/docs/configuration#forge-subdomain-pattern) if you set one).

`on-forge.com` names are a shared Forge namespace. Harbor does not append a random suffix if the name is already taken, so a generic label such as `main` or `pr-1` can fail site creation. Use a distinctive `SUBDOMAIN_NAME`, for example your app name plus the pull request number:

```yaml
env:
  FORGE_TOKEN: ${{ secrets.FORGE_TOKEN }}
  FORGE_SERVER: ${{ secrets.FORGE_SERVER }}
  FORGE_ORGANIZATION: ${{ secrets.FORGE_ORGANIZATION }}
  FORGE_GIT_REPOSITORY: ${{ github.repository }}
  FORGE_GIT_BRANCH: ${{ github.head_ref }}
  SUBDOMAIN_NAME: myapp-pr-${{ github.event.number }}
```

You can omit `FORGE_DOMAIN` entirely, or set `FORGE_DOMAIN: on-forge.com`. Keep the same `SUBDOMAIN_NAME` (and the same `FORGE_DOMAIN` setting) in your teardown workflow so Harbor can find the site.

### [HTTPS, site links, and APP_URL](#https) {#https}

On-forge domains already receive free HTTPS. Harbor:

- Publishes the https URL Forge returns on the site (`url` attribute), replacing a leading `http://` with `https://` if needed. If Forge omits `url`, Harbor builds `https://<label>.on-forge.com`.
- Skips Let's Encrypt even when `FORGE_SSL_REQUIRED=true`. Harbor's default for that flag is still `false`; you do not need to enable it for on-forge HTTPS.
- Always writes `APP_URL` in the site `.env` to that https link.

[FORGE_ENVIRONMENT_URL](/docs/configuration#forge-environment-url) still overrides the published URL (comments, Slack, and `APP_URL`) when you set it.

For **custom domains**, Harbor still uses `http://` unless `FORGE_SSL_REQUIRED=true`, and it only sets `APP_URL` in that SSL case. Wildcard DNS is only required for custom-domain HTTPS.

### [Deploy script](#deploy-script) {#deploy-script}

On-forge mode does not change how Harbor deploys. If the first deploy needs Composer, set [FORGE_DEPLOY_SCRIPT](/docs/configuration#forge-deploy-script) — Forge's default deploy script for API-created sites may not include `composer install`. See Forge's [deploy script](https://laravel.com/forge/docs/sites/deployments#deploy-script) docs.

```yaml
FORGE_DEPLOY_SCRIPT: "cd $FORGE_SITE_PATH; git pull origin $FORGE_SITE_BRANCH; composer install;"
```

### [Custom domains](#custom-domains) {#custom-domains}

If you already point a domain at your Forge server, keep setting `FORGE_DOMAIN` to that host. Harbor's custom-domain create payload, site lookup, SSL, and `APP_URL` behavior are unchanged.

See [Harbor Configuration](/docs/configuration#forge-domain) for every related environment key.
