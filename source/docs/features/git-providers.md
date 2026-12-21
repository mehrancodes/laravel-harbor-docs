---
title: Git Providers (GitHub / GitLab / Custom)
description: Connect Harbor to GitHub, GitLab, self-hosted GitLab, or a custom git URL.
extends: _layouts.documentation
section: content
---

# Git Providers (GitHub / GitLab / Custom)

### [Two settings, two jobs](#two-settings) {#two-settings}

Harbor and Forge each talk to Git for a different reason:

| Setting | Who uses it | Job |
|---|---|---|
| `FORGE_GIT_PROVIDER` | **Forge** | How the preview site **clones** your repo |
| `FORGE_GIT_API_PROVIDER` | **Harbor** | Which Git API Harbor uses for **deploy keys** and **PR/MR comments** |

`FORGE_GIT_PROVIDER` is always set (default `github`).  
`FORGE_GIT_API_PROVIDER` is **optional**. When unset, Harbor reuses `FORGE_GIT_PROVIDER`. For `custom`, Harbor infers the API from a `github.com` or `gitlab.com` `FORGE_GIT_REPOSITORY_URL`.

You only need `FORGE_GIT_API_PROVIDER` when those two jobs diverge and Harbor cannot infer it - typically `custom` pointing at a self-hosted host (for example `git@gitlab.example.com:…`).

![How Harbor splits clone vs API](/assets/docs/git-provider-vs-api-provider.svg)

See also the [configuration reference](/docs/configuration#forge-git-provider).

### [Which case am I?](#which-case) {#which-case}

| Your situation | `FORGE_GIT_PROVIDER` | `FORGE_GIT_API_PROVIDER` |
|---|---|---|
| [1. GitHub, linked in Forge](#case-github) | `github` | not needed |
| [2. GitLab.com, linked in Forge](#case-gitlab) | `gitlab` | not needed |
| [3. Self-hosted GitLab, linked in Forge](#case-gitlab-custom) | `gitlab-custom` | not needed |
| [4. SSH clone URL, Harbor manages keys/comments](#case-custom-with-api) | `custom` | only for self-hosted hosts |
| [5. SSH clone URL, you add the key yourself](#case-custom-byo) | `custom` | not needed |
| [6. Bitbucket](#case-bitbucket) | `bitbucket` | not supported yet |

`FORGE_GIT_REPOSITORY` (`owner/repo` or `group/project`) is always required. Each case below lists the other env vars it needs.

Running Harbor from GitLab CI? The cases below show the Harbor settings only. For a complete `.gitlab-ci.yml`, see [GitLab CI](#gitlab-ci).

---

### [Case 1 - GitHub (native)](#case-github) {#case-github}

Forge’s GitHub integration clones the repo. Harbor can reuse `github` for the API, so leave `FORGE_GIT_API_PROVIDER` unset.

```yaml
FORGE_GIT_PROVIDER: github
FORGE_GIT_REPOSITORY: ${{ github.repository }}
FORGE_GIT_BRANCH: ${{ github.head_ref }}
```

Optional Harbor-managed deploy key (when Forge’s link is not enough):

```yaml
FORGE_DEPLOY_KEY: true
GIT_TOKEN: ${{ secrets.GIT_TOKEN }} # permission to manage repository deploy keys
```

Optional PR comments: see [Announcement Comments](/docs/features/announcement-comments).

---

### [Case 2 - GitLab.com (native)](#case-gitlab) {#case-gitlab}

Same pattern as GitHub: one provider covers clone and API.

```yaml
FORGE_GIT_PROVIDER: gitlab
FORGE_GIT_REPOSITORY: my-group/my-project
FORGE_GIT_BRANCH: $CI_MERGE_REQUEST_SOURCE_BRANCH_NAME
```

Optional:

```yaml
FORGE_DEPLOY_KEY: true
GIT_TOKEN: $GITLAB_TOKEN # masked CI/CD variable holding a PAT / project token with api scope
```

These snippets use GitLab CI/CD variables. For the full `.gitlab-ci.yml`, see [GitLab CI](#gitlab-ci).

---

### [Case 3 - Self-hosted GitLab already linked in Forge](#case-gitlab-custom) {#case-gitlab-custom}

Use Forge’s `gitlab-custom` source-control connection. Harbor can treat that as the API provider too.

```yaml
FORGE_GIT_PROVIDER: gitlab-custom
FORGE_GIT_REPOSITORY: my-group/my-project
FORGE_GIT_BRANCH: $CI_MERGE_REQUEST_SOURCE_BRANCH_NAME
```

If Harbor should register deploy keys or post MR comments against that instance:

```yaml
FORGE_DEPLOY_KEY: true
GIT_TOKEN: $GITLAB_TOKEN # masked CI/CD variable
GIT_API_URL: https://gitlab.example.com/api/v4
```

No `FORGE_GIT_API_PROVIDER` needed - it defaults to `gitlab-custom`.

---

### [Case 4 - Custom clone URL + Harbor Git API](#case-custom-with-api) {#case-custom-with-api}

**This is the main reason `FORGE_GIT_API_PROVIDER` exists.**

Forge clones with a full SSH URL (`custom`). For `github.com` and `gitlab.com` URLs Harbor infers the API automatically. For any other host, tell Harbor which API to use.

#### Self-hosted GitLab over SSH

```yaml
FORGE_GIT_PROVIDER: custom
FORGE_GIT_REPOSITORY: my-group/my-project
FORGE_GIT_REPOSITORY_URL: git@gitlab.example.com:my-group/my-project.git
FORGE_GIT_BRANCH: $CI_MERGE_REQUEST_SOURCE_BRANCH_NAME

# Harbor still talks to GitLab for deploy keys / MR comments:
FORGE_GIT_API_PROVIDER: gitlab
GIT_API_URL: https://gitlab.example.com/api/v4
GIT_TOKEN: $GITLAB_TOKEN # masked CI/CD variable
FORGE_DEPLOY_KEY: true
```

#### GitHub repo, but you force a custom SSH clone URL

This is the pre-v2 “GitHub custom” setup. It keeps working without changes: Harbor infers `github` from the `github.com` URL.

```yaml
FORGE_GIT_PROVIDER: custom
FORGE_GIT_REPOSITORY: my-org/my-repo
FORGE_GIT_REPOSITORY_URL: git@github.com:my-org/my-repo.git
FORGE_GIT_BRANCH: ${{ github.head_ref }}

GIT_TOKEN: ${{ secrets.GIT_TOKEN }} # must be allowed to manage deploy keys
FORGE_DEPLOY_KEY: true
```

When using a GitHub App token, the app needs **Administration: Read & write** on the repository to manage deploy keys; otherwise GitHub returns `403 Forbidden`.

---

### [Case 5 - Custom clone URL + BYO deploy key](#case-custom-byo) {#case-custom-byo}

Forge still needs `custom` + `FORGE_GIT_REPOSITORY_URL`. You attach the deploy key yourself, so Harbor does not need a Git API.

```yaml
FORGE_GIT_PROVIDER: custom
FORGE_GIT_REPOSITORY: my-group/my-project
FORGE_GIT_REPOSITORY_URL: git@gitlab.example.com:my-group/my-project.git
FORGE_GIT_BRANCH: $CI_MERGE_REQUEST_SOURCE_BRANCH_NAME
FORGE_DEPLOY_KEY: true
```

On GitLab CI, create `FORGE_DEPLOY_KEY_PUBLIC` and `FORGE_DEPLOY_KEY_PRIVATE` as **CI/CD variables** with exactly those names (Settings > CI/CD > Variables). Harbor reads them from the job environment, so you do not repeat them in `.gitlab-ci.yml`. Mark them **protected** if you only run previews from protected branches. GitLab cannot mask a multi-line value, so the private key cannot be masked.

Add the public key to the repo’s deploy keys before (or right after) the first provision. Leave `FORGE_GIT_API_PROVIDER` unset unless you also want Harbor to post comments (then set it + `GIT_TOKEN` as in case 4).

---

### [Case 6 - Bitbucket](#case-bitbucket) {#case-bitbucket}

```yaml
FORGE_GIT_PROVIDER: bitbucket
FORGE_GIT_REPOSITORY: my-workspace/my-repo
FORGE_GIT_BRANCH: ${{ github.head_ref }}
```

Harbor does not manage Bitbucket deploy keys or comments via API yet. Rely on Forge’s Bitbucket link or server SSH access.

---

### [GitLab CI](#gitlab-ci) {#gitlab-ci}

Cases 2 to 5 show which Harbor settings to use. This section puts them in a complete `.gitlab-ci.yml` that provisions a preview site for a **merge request** and tears it down again. It assumes [case 2](#case-gitlab) (GitLab.com linked in Forge). For self-hosted GitLab, swap in the settings from [case 3](#case-gitlab-custom) or [case 4](#case-custom-with-api).

GitLab CI does not use GitHub Actions expressions such as `${{ github.head_ref }}` or `${{ secrets.X }}`. In `.gitlab-ci.yml` you write `$VARIABLE`, and secrets live in **Settings > CI/CD > Variables**.

This example was tested end to end on a GitLab test project: provisioning created a preview site, Harbor posted the merge request comment, and teardown removed the site.

#### [1. Store the secrets as CI/CD variables](#gitlab-ci-variables) {#gitlab-ci-variables}

Add these in your project under **Settings > CI/CD > Variables**. Never write a token inline in `.gitlab-ci.yml`.

| Variable | Value | Notes |
|---|---|---|
| `FORGE_TOKEN` | Your Forge API token | Mask it |
| `FORGE_SERVER` | Forge server ID | |
| `FORGE_ORGANIZATION` | Forge organization slug | Required by Harbor v2 |
| `GITLAB_TOKEN` | GitLab personal or project access token with `api` scope | Only for [MR comments](#gitlab-ci-comments) or [deploy keys](#deploy-keys). Mask it |

Harbor reads `FORGE_TOKEN`, `FORGE_SERVER` and `FORGE_ORGANIZATION` straight from the job environment, so you do not repeat them in the YAML.

GitLab only passes **protected** variables to pipelines on protected branches and tags. Merge request pipelines from ordinary feature branches will not see a protected variable, so leave the box unchecked for these.

#### [2. Add the jobs](#gitlab-ci-jobs) {#gitlab-ci-jobs}

```yaml
stages:
  - deploy

variables:
  FORGE_GIT_PROVIDER: gitlab
  FORGE_GIT_REPOSITORY: $CI_MERGE_REQUEST_PROJECT_PATH
  FORGE_GIT_BRANCH: $CI_MERGE_REQUEST_SOURCE_BRANCH_NAME
  # One stable label per merge request: provision and teardown must use the same value.
  SUBDOMAIN_NAME: mr-$CI_MERGE_REQUEST_IID
  # Optional. $$ keeps a literal $ so Forge, not GitLab, expands it. See below.
  FORGE_DEPLOY_SCRIPT: "cd $$FORGE_SITE_PATH; git pull origin $$FORGE_SITE_BRANCH; composer install;"

.harbor:
  stage: deploy
  image: kirschbaumdevelopment/laravel-test-runner:8.3
  rules:
    # Merge request pipelines only, started by hand with the play button.
    - if: $CI_PIPELINE_SOURCE == "merge_request_event"
      when: manual
  before_script:
    - composer global require mehrancodes/laravel-harbor:^2.2 -q

harbor-provision:
  extends: .harbor
  script:
    - harbor provision

harbor-teardown:
  extends: .harbor
  script:
    - harbor teardown
```

What this does:

- **Merge request only.** The `rules:` entry makes both jobs exist only in merge request pipelines. That is also the only place `CI_MERGE_REQUEST_PROJECT_PATH`, `CI_MERGE_REQUEST_SOURCE_BRANCH_NAME` and `CI_MERGE_REQUEST_IID` are set.
- **Manual.** `when: manual` means nothing is provisioned until someone clicks play on `harbor-provision`. Remove it (keep the `if:`) to provision on every push to the merge request.
- **Same site on both jobs.** Harbor finds the site again from `FORGE_SERVER`, `FORGE_GIT_REPOSITORY`, `SUBDOMAIN_NAME` (or the branch name) and `FORGE_DOMAIN`. Keep those identical in both jobs, which is why they sit in the global `variables:` block. See [FORGE_DOMAIN](/docs/configuration#forge-domain).
- **Harbor v2 needs PHP 8.2 or newer**, so use a `laravel-test-runner` image tagged `8.2` or higher.

#### [The `$$` escaping](#gitlab-ci-escaping) {#gitlab-ci-escaping}

GitLab expands `$NAME` inside `variables:` before the job starts. A deploy script such as `git pull origin $FORGE_SITE_BRANCH` would lose `$FORGE_SITE_BRANCH` (GitLab has no such variable, so it becomes empty). Write `$$FORGE_SITE_BRANCH` instead. GitLab turns `$$` into a literal `$`, Harbor sends the script to Forge unchanged, and Forge fills in `$FORGE_SITE_BRANCH` when the site deploys.

The same applies to `$FORGE_SITE_PATH` and any other `$` you want to reach Forge untouched. See [FORGE_DEPLOY_SCRIPT](/docs/configuration#forge-deploy-script).

#### [3. Optional: comment on the merge request](#gitlab-ci-comments) {#gitlab-ci-comments}

To have Harbor post the site link on the merge request when it first creates the site, add these variables to the `harbor-provision` job:

```yaml
harbor-provision:
  extends: .harbor
  variables:
    GIT_COMMENT_ENABLED: "true"
    GIT_TOKEN: $GITLAB_TOKEN
    GIT_ISSUE_NUMBER: $CI_MERGE_REQUEST_IID
  script:
    - harbor provision
```

- Use `CI_MERGE_REQUEST_IID`, the project-scoped number in the merge request URL. Do **not** use `CI_MERGE_REQUEST_ID`, which is GitLab's global id and points at a different (or no) merge request.
- Quote `"true"`: GitLab variable values must be strings.
- With `GIT_COMMENT_ENABLED` on, Harbor fails validation if `GIT_TOKEN` or `GIT_ISSUE_NUMBER` is empty.
- The comment is posted once, when the site is first created. More details in [Announcement Comments](/docs/features/announcement-comments#gitlab-merge-requests).

#### [4. Optional: Harbor-managed deploy keys](#gitlab-ci-deploy-keys) {#gitlab-ci-deploy-keys}

If you set `FORGE_DEPLOY_KEY: "true"` (see [Deploy keys](#deploy-keys)), pass `GIT_TOKEN: $GITLAB_TOKEN` to **both** jobs. Provision uses it to register the key, and teardown uses it to remove the key again. Without a token on teardown, Harbor only prints a warning and the deploy key stays on the project until you remove it by hand.

#### [Cleaning up](#gitlab-ci-teardown) {#gitlab-ci-teardown}

`harbor-teardown` runs `harbor teardown` with the same variables as provision, so it finds and removes the same site and the extras Harbor set up for it (database user, daemons, scheduled job and, with a token, the deploy key). Run it by hand after the merge request is merged or closed. These jobs do not start teardown on their own when the merge request closes, unlike the GitHub Actions cleanup workflow.

---

### [Deploy keys](#deploy-keys) {#deploy-keys}

#### How Harbor manages deploy keys
When `FORGE_DEPLOY_KEY=true`:

1. Harbor generates an SSH keypair (or uses your BYO pair).
2. If a supported Git API is configured (`github` / `gitlab` / `gitlab-custom` via `FORGE_GIT_PROVIDER` or `FORGE_GIT_API_PROVIDER`) and `GIT_TOKEN` is set, Harbor adds the **public** key to the repository.
3. Harbor creates the Forge site with `public_deploy_key` and `private_deploy_key`.
4. On teardown, Harbor removes the matching key from the provider.

`FORGE_GITHUB_DEPLOY_KEY` still works but is **deprecated** - prefer `FORGE_DEPLOY_KEY`.

#### [BYO deploy keys](#byo-deploy-keys) {#byo-deploy-keys}
See [case 5](#case-custom-byo). If no API token is set, Harbor prints the public key and continues - you must add it yourself.

---

### [Troubleshooting](#troubleshooting) {#troubleshooting}

| Symptom | What to check |
|---|---|
| Validation error about `repository_url` | `FORGE_GIT_PROVIDER=custom` requires `FORGE_GIT_REPOSITORY_URL` |
| Site creates but clone / deploy fails | Deploy key on the repo, or Forge source-control link for that provider |
| Native `github` / `gitlab` fails | Connect the provider in Forge; confirm Forge can see the repo |
| Deploy key / comments skipped on `custom` | Self-hosted URL: set `FORGE_GIT_API_PROVIDER` to `github` or `gitlab`, plus `GIT_TOKEN` and `GIT_API_URL` |
| `403 Forbidden` registering the GitHub deploy key | `GIT_TOKEN` lacks deploy-key permission (GitHub App: **Administration: Read & write**) |
| Self-hosted API / deploy-key register fails | `GIT_API_URL` (include `/api/v4` for GitLab) and token scopes |
| Comments not posted | `GIT_COMMENT_ENABLED`, `GIT_TOKEN`, `GIT_ISSUE_NUMBER`, and a supported API provider - see [Announcement Comments](/docs/features/announcement-comments) |
