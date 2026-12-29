---
title: Password Protection
description: Put a username and password on a Harbor preview site with a Laravel Forge security rule, so visitors must log in.
extends: _layouts.documentation
section: content
---

# Password Protection

### [Overview](#overview) {#overview}

Preview sites are reachable by anyone who has the URL. Set `AUTH_PASSWORD` and Harbor adds one Forge security rule, named `Harbor preview login`, over the whole site, so visitors must log in first.

The feature is optional. Without `AUTH_PASSWORD`, Harbor adds no rule.

---

### [Turn it on](#turn-it-on) {#turn-it-on}

Store the password as a GitHub Actions secret (here `PREVIEW_PASSWORD`), then add it to the `env` section of your [provision workflow](/docs/provision):

```yaml
AUTH_PASSWORD: ${{ secrets.PREVIEW_PASSWORD }}
AUTH_USERNAME: preview # optional
```

| Key | Required | What it does |
|---|---|---|
| [AUTH_PASSWORD](/docs/configuration#auth-password) | To turn the feature on | The password. It must not contain spaces. |
| [AUTH_USERNAME](/docs/configuration#auth-username) | No | The username. Defaults to `preview`. |

Setting `AUTH_USERNAME` without `AUTH_PASSWORD` stops Harbor with an error naming `AUTH_PASSWORD`.

**Check the secret name.** If the secret is missing or empty, and `AUTH_USERNAME` is not set, Harbor adds no rule and a new preview stays open.

**Caution**: If a generic `AUTH_PASSWORD` is already set in your CI, every preview gets locked behind it. Check for it before you use this name.

---

### [When the site is protected](#when-the-site-is-protected) {#when-the-site-is-protected}

Harbor adds the rule near the end of `harbor provision`, after the first deployment. A new preview is open until that step, and stays open if provisioning fails before it.

The rule covers the whole site. Anything else that calls the preview, such as a webhook from another service or an uptime check, has to send the login too.

---

### [Where to find the login](#where-to-find-the-login) {#where-to-find-the-login}

Harbor posts the login as **Site login** in the [announcement comment](/docs/features/announcement-comments) on your pull or merge request, but only when all of these are true:

- [GIT_COMMENT_ENABLED](/docs/configuration#git-comment-enabled) is `true` (it is `false` by default)
- The site is newly created
- Harbor created the rule in that run

Otherwise Harbor shows no login, so use the values you set. The [Slack announcement](/docs/features/slack-announcement-notifications) does not include it.

**The comment shows the password in plain text.** Anyone who can read the pull or merge request can read it, so don't reuse a password that protects anything else.

---

### [Change or remove the login](#change-or-remove-the-login) {#change-or-remove-the-login}

Harbor adds the rule only when the site has none named `Harbor preview login`. It never updates or removes an existing one:

- **Changing** `AUTH_PASSWORD` or `AUTH_USERNAME` does not update an existing preview. To apply the new login, delete the `Harbor preview login` rule in Forge, then run `harbor provision` again.
- **Removing** `AUTH_PASSWORD` does not unlock an existing preview. Delete the rule in Forge.
- **Adding** `AUTH_PASSWORD` to an existing preview protects it on the next run. The login is not posted to the pull or merge request.
