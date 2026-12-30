---
title: Troubleshooting Deployments
description: Common Forge errors behind a failed Harbor deployment, and what to check for each one.
extends: _layouts.documentation
section: content
---
# Troubleshooting Deployments {#troubleshooting-deployments}

When a deployment fails or times out, Harbor prints the deployment output, or a link to the site in Forge if the output can't be fetched. Find the error below. These errors come from Forge and your server.

If the deployment only needs more time, raise [FORGE_TIMEOUT_SECONDS](/docs/configuration#forge-timeout-seconds).

### [Tunnel or SSH failure](#tunnel-or-ssh-failure) {#tunnel-or-ssh-failure}

```text
Tunnel exited with a non-zero code [1].
```

It can come with a Git ref lock error, often with `is at <sha> but expected <sha>`:

```text
cannot lock ref 'refs/remotes/origin/<branch>' ... (unable to update local ref)
```

Check that the Forge SSH key is in both of these files:

- `/home/forge/.ssh/authorized_keys`
- `/root/.ssh/authorized_keys`

Forge may cut the path short (for example `/home/forge/.ssh/auth...`). It means the same `authorized_keys` file.

### [Composer or working directory failure](#composer-working-directory-failure) {#composer-working-directory-failure}

Composer may first fail to download a package and fall back to the source:

```text
Failed to download <package> from dist ... make sure the directory is writable and you have internet connectivity
Now trying to download from source
```

and then fail with:

```text
RuntimeException: The provided cwd "" does not exist.
Could not determine the current working directory
```

Check that:

- The deploy directory exists and the `forge` user can write to it.
- The server can reach GitHub.
- Git and Composer run from the release directory.

### [Composer autoload ParseError](#composer-autoload-parse-error) {#composer-autoload-parse-error}

Dependencies install, but the deployment fails during `Illuminate\Foundation\ComposerScripts::postAutoloadDump`:

```text
autoload_static.php ... [ParseError] syntax error, unexpected string content "/php"
```

A malformed PHP file or classmap entry is usually breaking autoload generation.

- Run `composer dump-autoload -o` on the server in the release directory.
- Open `vendor/composer/autoload_static.php` at the reported line and find the file it maps to.
- Check recently changed PHP files for parse errors.
- If needed, rebuild the dependencies with `rm -rf vendor && composer install`.

### [Project cleanup or clone failure](#project-cleanup-clone-failure) {#project-cleanup-clone-failure}

```text
rm: cannot remove '.../vendor/composer': Directory not empty
Couldn't clone repository?
```

Stale or in-use files usually block the cleanup before the clone.

- Check that no running process is holding files in the project directory.
- Delete `vendor` and temporary Composer directories, then retry.
- Make sure the `forge` user owns the directory and can write to it.
- Check that the Forge key still has read access to the repository on your Git provider.

### [Not a git repository](#not-a-git-repository) {#not-a-git-repository}

```text
Tunnel exited with a non-zero code [128].
fatal: not a git repository (or any of the parent directories): .git
```

The command ran outside the repository, or `.git` is missing or damaged.

- Check that the Forge site's deploy path points to the project directory.
- Check that the clone finished and `.git` exists there.
- Make sure the deploy script `cd`s to the repository root before any Git command.
- If `.git` is missing, clone the repository again into a clean directory.
