---
title: Tearing down your preview site
description: Step-by-step guide on setting up GitHub Actions to automate site teardown after the pull request is merged.
extends: _layouts.documentation
section: content
---
# Automating site teardown when Pull Request is merged {#teardown}

## Introduction

Considering you already have set up your workflow for creating preview sites on new pull requests, this guide details how to automate the teardown of the site when you merge or close your pull request on GitHub using GitHub Actions.

## Creating the Workflow File

First, create the workflow file in your GitHub repository:

1. Go to the 'Actions' tab of your repository.
2. Choose to set up a workflow yourself.
3. This creates a new file under `.github/workflows/`. Name it `harbor-cleanup.yml`.

## Workflow Configuration
Now it's time to configure our workflow to get triggered when an existing pull request gets merged, or closed.
As you see, the only changes in the harbor-cleanup workflow is the pull request type we want our workflow to get triggered on,
as well as the `harbor teardown` command. It shares the harbor-deploy workflow's [concurrency group](/docs/provision#one-run-per-pull-request), so teardown waits if a provision is still running.

```yaml
name: harbor-cleanup
on:
  pull_request:
    types: [closed]
jobs:
  harbor-cleanup:
    if: |
      github.event.pull_request.draft == false &&
      contains(github.event.pull_request.title, '[harbor]')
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
        run: harbor teardown
```

### Steps to Configure the Workflow

1. Add the complete script into `harbor-cleanup.yml` in the `.github/workflows` directory.
2. Commit and push the changes to your GitHub repository.

## Running deployments

Since v2.6.1, `harbor teardown` waits for a running deployment to end before it deletes the site. It checks once when it starts and again right before the site is deleted, so you see "Waiting for any running deployment to end." twice.

Each wait lasts up to [FORGE_TIMEOUT_SECONDS](/docs/configuration#forge-timeout-seconds) (default 180). If the time runs out, Harbor prints a warning and carries on, and the site folder may be left on the server.

## Utilizing the Workflow

Consider the previous pull request we have created for provisioning the site, where the branch name was 'add-user-notification'.
After we are done with testing out our changes on the preview site, this workflow gets triggered when we merge or close the pull request.
Running the `harbor teardown` removes the previously created task scheduler, database, database user, and finally, the site for the related site on Forge.

Use the same [FORGE_DOMAIN](/docs/configuration#forge-domain) setting as provision (omit it, or set `on-forge.com`, for Forge's free on-forge.com domain). Pass the same `FORGE_SERVER`, `FORGE_GIT_REPOSITORY`, and label (`SUBDOMAIN_NAME` or `FORGE_GIT_BRANCH`) so Harbor can recompute the suffixed name (`<label>-<hash>`).
