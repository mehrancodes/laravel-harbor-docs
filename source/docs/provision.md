---
title: Automating Pull Request Provisioning with GitHub Actions and Harbor
description: Step-by-step guide on setting up GitHub Actions to automate pull request provisioning with Harbor, streamlining deployment and testing processes.
extends: _layouts.documentation
section: content
---
# Automating Pull Request Provisioning with GitHub Actions {#provisioning}

As we are documenting the Harbor CLI, we picked GitHub as our preview environment because it is also used a lot by developers, but we are also working on supporting other platforms.   

## Creating the Workflow File

First, create the workflow file in your GitHub repository:

1. Go to the 'Actions' tab of your repository.
2. Choose to set up a workflow yourself.
3. This creates a new file under `.github/workflows/`. Name it `harbor-deploy.yml`.

## Workflow Configuration
Now let's start with this simple workflow ready for a Laravel project.
Assuming we have some changes in a branch named `add-user-notification`, we want to have a preview environment ready for us after we created a pull request for it. 

```yaml
name: harbor-deploy
on:
  pull_request:
    types: [opened, edited, reopened, synchronize, ready_for_review]
jobs:
  harbor-deploy:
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
      - name: Install Harbor via Composer
        run: composer global require mehrancodes/laravel-harbor:^2.2 -q
      - name: Start Provisioning
        env:
            FORGE_TOKEN: ${{ secrets.FORGE_TOKEN }}
            FORGE_SERVER: ${{ secrets.FORGE_SERVER }}
            FORGE_ORGANIZATION: ${{ secrets.FORGE_ORGANIZATION }}
            FORGE_GIT_REPOSITORY: ${{ github.repository }}
            FORGE_GIT_BRANCH: ${{ github.head_ref }}
        run: harbor provision
```

### Detailed Breakdown of the Workflow Script

#### Conditional Execution Block

```yaml
harbor-deploy:
  if: |
    github.event.pull_request.draft == false &&
    contains(github.event.pull_request.title, '[harbor]')
```

- **Conditions**: Runs for non-draft pull requests with `[harbor]` in the title.

#### [One Run per Pull Request](#one-run-per-pull-request) {#one-run-per-pull-request}

```yaml
concurrency:
  group: harbor-${{ github.event.pull_request.number }}
  cancel-in-progress: false
```

- **Why**: GitHub can start two runs for the same pull request at once - for example quick successive pushes, or reopening a pull request after pushing to it. Both runs then try to create the same site, and the second fails with `site: The site must be installed before it can be deployed.`
- **How it works**: Runs in the same group queue up instead of overlapping. Use the same group in your [harbor-cleanup workflow](/docs/teardown) so teardown waits for a running provision.
- **Keep `cancel-in-progress: false`**: cancelling a provision halfway can leave a half-created site behind.

#### Harbor Installation Step

```yaml
- name: Install Harbor via Composer
  run: composer global require mehrancodes/laravel-harbor:^2.2 -q
```

- **Command Details**: Installs Harbor globally on the runner using Composer.

#### Start Provisioning Step

```yaml
- name: Start Provisioning
  env:
      FORGE_TOKEN: ${{ secrets.FORGE_TOKEN }}
      FORGE_SERVER: ${{ secrets.FORGE_SERVER }}
      FORGE_ORGANIZATION: ${{ secrets.FORGE_ORGANIZATION }}
      FORGE_GIT_REPOSITORY: ${{ github.repository }}
      FORGE_GIT_BRANCH: ${{ github.head_ref }}
  run: harbor provision
```

- **Environment Variables**: Sets up necessary variables for Harbor provisioning. `FORGE_DOMAIN` is optional - omit it (or set `on-forge.com`) to use Forge's free [on-forge.com domain](/docs/configuration#forge-domain). Set [FORGE_DOMAIN](/docs/configuration#forge-domain) to a host you already point at the server when you want a custom domain instead.
- **Command**: Executes `harbor provision`.
- **Password protection**: The preview is public by default. To require a login, see [Password Protection](/docs/features/password-protection).


### Steps to Configure the Workflow

1. Add the complete script into `harbor-deploy.yml` in the `.github/workflows` directory.
2. Commit and push the changes to your GitHub repository.

## Utilizing the Workflow

Once set up, the workflow automatically runs based on the defined triggers. Monitor progress in the 'Actions' tab.
Given the workflow above, after the GitHub Action is done running, we expect a site on your Forge server at `https://add-user-notification-<hash>.on-forge.com` - Harbor always suffixes the on-forge label with a stable hash. See [FORGE_DOMAIN](/docs/configuration#forge-domain).

To use a custom domain instead, set `FORGE_DOMAIN` to that host. Custom domains are not hash-suffixed.

## Troubleshooting

If issues arise:

- Check the workflow YAML file's format and location.
- Confirm that `FORGE_TOKEN`, `FORGE_SERVER`, and `FORGE_ORGANIZATION` are correctly configured as GitHub secrets.
- Review error messages or logs in the 'Actions' tab.
