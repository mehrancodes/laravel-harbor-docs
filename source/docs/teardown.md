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
3. This creates a new file under `.github/workflows/`. Name it `preview-teardown.yml`.

## Workflow Configuration
Now it's time to configure our workflow to get triggered when an existing pull request gets merged, or closed.
As you see, the only changes in the teardown workflow is the pull request type we want our workflow to get triggered on,
as well as the `harbor teardown` command. It shares the provision workflow's [concurrency group](/docs/provision#one-run-per-pull-request), so teardown waits if a provision is still running.

```yaml
name: preview-teardown
on:
  pull_request:
    types: [closed]
jobs:
  harbor-teardown:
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
        run: composer global require mehrancodes/laravel-harbor:^2.0 -q
      - name: Start Teardown
        env:
          FORGE_TOKEN: ${{ secrets.FORGE_TOKEN }}
          FORGE_SERVER: ${{ secrets.FORGE_SERVER }}
          FORGE_ORGANIZATION: ${{ secrets.FORGE_ORGANIZATION }}
          FORGE_GIT_REPOSITORY: ${{ github.repository }}
          FORGE_GIT_BRANCH: ${{ github.head_ref }}
          SUBDOMAIN_NAME: myapp-pr-${{ github.event.number }}
        run: harbor teardown
```

### Steps to Configure the Workflow

1. Add the complete script into `preview-teardown.yml` in the `.github/workflows` directory.
2. Commit and push the changes to your GitHub repository.

## Utilizing the Workflow

Consider the previous pull request we have created for provisioning the site, where the branch name was 'add-user-notification'.
After we are done with testing out our changes on the preview site, this workflow gets triggered when we merge or close the pull request.
Running the `harbor teardown` removes the previously created task scheduler, database, database user, and finally, the site for the related site on Forge.

Use the same [SUBDOMAIN_NAME](/docs/configuration#subdomain-name) (and the same [FORGE_DOMAIN](/docs/configuration#forge-domain) setting) as provision. Harbor finds an on-forge site by the label or `<label>.on-forge.com`. `FORGE_DOMAIN` is optional — omit it when the preview used Forge's [free on-forge.com domain](/docs/features/free-on-forge-domains).