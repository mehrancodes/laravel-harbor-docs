---
title: Preview domains
description: Learn when Harbor uses Forge's free on-forge.com preview domains and when to configure your own domain.
extends: _layouts.documentation
section: content
---
# Preview domains {#preview-domains}

## Forge's free preview domains

If `FORGE_DOMAIN` is unset, empty, or set to `on-forge.com` (case-insensitively), Harbor asks Forge to create each preview site on Forge's free `on-forge.com` domain. Harbor trims whitespace around the value. It uses `SUBDOMAIN_NAME` as the label when set; otherwise, it derives the label from the branch name. For example, `SUBDOMAIN_NAME: pr-42` produces a URL like `https://pr-42-1a2b3c.on-forge.com`.

The suffix is always added to the on-forge site name. Forge names are shared globally, so Harbor appends a stable six-character hash to the lowercased label. The hash is based on the Forge server, repository, and label, which keeps the URL stable when the same preview is provisioned again. The example hash above is illustrative.

## When to use your own domain

Use your own domain when previews need to live under a domain you control, for example to match an existing preview environment or use your own DNS and certificates. Set `FORGE_DOMAIN` to the domain suffix, such as `preview.example.com`:

```yaml
FORGE_DOMAIN: preview.example.com
```

Harbor combines that domain with the preview label, such as `pr-42.preview.example.com`. Custom-domain sites do not get the stable suffix used for on-forge.com names. Point DNS for that host, typically a wildcard record, at your Forge server. For HTTPS, set `FORGE_SSL_REQUIRED=true`. See the [FORGE_DOMAIN configuration](/docs/configuration#forge-domain), [FORGE_SSL_REQUIRED configuration](/docs/configuration#forge-ssl-required), and [Forge's domains documentation](https://laravel.com/forge/docs/sites/domains) for setup details.

## Coming from v1?

If you previously set `FORGE_DOMAIN` in v1, you can keep using your custom domain by retaining that setting. Remove it to use Forge's free preview domain instead.
