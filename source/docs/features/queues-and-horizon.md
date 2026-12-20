---
title: Queues and Horizon
description: Run Laravel Horizon or queue workers for preview sites, and keep previews that share one Forge server and one Redis from mixing their jobs.
extends: _layouts.documentation
section: content
---

# Queues and Horizon

### [Overview](#overview) {#overview}

Harbor can start background processes for each preview site:

- [FORGE_DAEMONS](/docs/configuration#forge-daemons) creates any long-running command as a Forge daemon, such as `php artisan horizon`.
- [FORGE_QUEUE_WORKERS](/docs/configuration#forge-queue-workers) creates plain Laravel queue workers.

Harbor creates both only when it creates the site, running as the site's user from the site's directory. [Teardown](/docs/teardown) removes them.

Previews usually share one Forge server, and so one Redis. Unless each preview uses its own Redis keys, previews pick up each other's jobs, read each other's cache, and restart each other's Horizon. The recipe below keeps them apart.

---

### [Run Horizon on each preview](#run-horizon-on-each-preview) {#run-horizon-on-each-preview}

Give each preview its own key prefixes through [FORGE_ENV_KEYS](/docs/configuration#forge-env-keys), and start Horizon as a daemon:

```yaml
FORGE_ENV_KEYS: |
  QUEUE_CONNECTION=redis
  CACHE_STORE=redis
  REDIS_PREFIX=myapp_pr_${{ github.event.number }}_
  HORIZON_PREFIX=myapp_pr_${{ github.event.number }}_horizon:
  CACHE_PREFIX=myapp_pr_${{ github.event.number }}_cache_
FORGE_DAEMONS: |
  php artisan horizon --stopwaitsecs=3600
```

Replace `myapp` with a short name for your app, so that two apps on the same server never share a prefix. The pull request number keeps each preview's prefix unique and the same across pushes.

Then restart Horizon at the end of your [deploy script](/docs/configuration#forge-deploy-script), so it picks up new code:

```bash
$FORGE_PHP artisan horizon:terminate
```

Supervisor starts Horizon again straight away. On the very first deploy Horizon isn't running yet, and the command just reports that there's nothing to terminate.

Set `--stopwaitsecs` longer than your longest job, so a running job can finish when Horizon restarts. If your Horizon config lists environments, make sure the preview's `APP_ENV` matches one of them, or Horizon starts no workers.

---

### [What each prefix does](#what-each-prefix-does) {#what-each-prefix-does}

| Variable | Isolates | Laravel's default |
|---|---|---|
| `REDIS_PREFIX` | Every key Laravel writes to Redis: queued jobs, and the Redis cache and sessions | Built from `APP_NAME`, so previews of the same app share it |
| `HORIZON_PREFIX` | Horizon's own data: supervisors, job lists, metrics and failed jobs | Built from `APP_NAME` |
| `CACHE_PREFIX` | Cache keys in any store, including a shared Memcached | Built from `APP_NAME` |

`HORIZON_PREFIX` matters even when the queues are already separate. `horizon:terminate` stops every Horizon that is registered under its prefix on the same machine. With a shared prefix, deploying one preview restarts the Horizon of every other preview on the server.

`CACHE_PREFIX` also keeps `queue:restart` and `horizon:terminate` signals, which Laravel stores in the cache, from reaching other previews. With a Redis cache, `REDIS_PREFIX` already does this; `CACHE_PREFIX` covers other cache stores.

---

### [Why not a Redis database per preview?](#why-not-a-redis-database-per-preview) {#why-not-a-redis-database-per-preview}

You can also give each preview its own Redis database with `REDIS_DB`, but prefixes scale better:

- Redis has 16 databases by default, so you would need to raise `databases` in `redis.conf` as previews grow.
- A database number worked out from the pull request number, for example with a modulo, can give two open pull requests the same database.

Prefixes have neither limit, and they need no change on the server.

---

### [Plain queue workers](#plain-queue-workers) {#plain-queue-workers}

If you don't use Horizon, let Harbor create the workers:

```yaml
FORGE_ENV_KEYS: |
  QUEUE_CONNECTION=redis
  REDIS_PREFIX=myapp_pr_${{ github.event.number }}_
FORGE_QUEUE_WORKERS: |
  redis --queue=default --tries=3 --daemon
```

Add `$FORGE_PHP artisan queue:restart` to your deploy script so the workers pick up new code. See [FORGE_QUEUE_WORKERS](/docs/configuration#forge-queue-workers) for every option.

---

### [Notes](#notes) {#notes}

- **Quote commands that have their own options.** Harbor reads every `--` option on a `FORGE_DAEMONS` line as its own, such as `--processes`. Write `"php artisan queue:work redis --tries=3" --processes=2`.
- **Newlines and semicolons both separate `FORGE_ENV_KEYS` entries.** You can mix them. Quote a value that contains a `;` or spans lines. See [FORGE_ENV_KEYS](/docs/configuration#forge-env-keys).
- **Pick the PHP binary.** `php` is the server's default PHP. If the site runs another version, use it in the command, such as `php8.3 artisan horizon`.
- **Token scopes:** `server:create-daemons` to create daemons and workers, and `server:delete-daemons` to remove them on teardown.
