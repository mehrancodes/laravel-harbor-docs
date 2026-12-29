---
title: Announcement Comments on Site Provision (GitHub / GitLab)
description: Automatically receive site information as a comment on GitHub pull requests or GitLab merge requests when provisioning is completed
extends: _layouts.documentation
section: content
---

# Announcement Comments on Site Provision

### [Overview](#overview) {#overview}
When a preview site is first created, Harbor can post site information (URL, credentials, and related details) as a comment on the associated pull or merge request. This keeps reviewers and QA in the loop without leaving the Git provider.

To enable comments, set `GIT_COMMENT_ENABLED=true` and provide `GIT_TOKEN` plus `GIT_ISSUE_NUMBER` (the PR or MR number Harbor should comment on). Harbor resolves the Git API from `FORGE_GIT_API_PROVIDER` or, if unset, `FORGE_GIT_PROVIDER`. Supported API providers are `github`, `gitlab`, and `gitlab-custom`.

If no token is configured or the provider is unsupported (for example `custom` with a self-hosted URL and no `FORGE_GIT_API_PROVIDER`), Harbor logs a warning and skips the comment - provisioning still completes.

---

### [GitHub pull requests](#github-pull-requests) {#github-pull-requests}

Harbor posts to `POST /repos/{repo}/issues/{number}/comments` using the GitHub REST API.

#### [Workflow configuration](#github-workflow-configuration) {#github-workflow-configuration}
Add these environment variables to your harbor-deploy workflow (for example `harbor-deploy.yml`):

```yaml
FORGE_GIT_PROVIDER: github
GIT_COMMENT_ENABLED: true
GIT_TOKEN: ${{ github.token }}
GIT_ISSUE_NUMBER: ${{ github.event.number }}
```

`github.token` is sufficient for commenting on the workflow's own pull request. For cross-repo or elevated permissions, use a personal access token or GitHub App token stored in secrets instead.

![Harbor site info comment on pull requests](/assets/docs/harbor-site-info-comment-on-pull-requests.png)

---

### [GitLab merge requests](#gitlab-merge-requests) {#gitlab-merge-requests}

Harbor posts to `POST /projects/{repo}/merge_requests/{iid}/notes` using the GitLab REST API. Use the merge request **iid** (the project-scoped number shown in the MR URL), not the global merge request id.

#### [Workflow configuration](#gitlab-workflow-configuration) {#gitlab-workflow-configuration}
Create a GitLab personal access token with **`api`** scope and store it as a masked CI/CD variable (for example `GITLAB_TOKEN`). Then add these variables to your Harbor job in `.gitlab-ci.yml` (full example: [GitLab CI](/docs/features/git-providers#gitlab-ci)):

```yaml
FORGE_GIT_PROVIDER: gitlab
GIT_COMMENT_ENABLED: "true"
GIT_TOKEN: $GITLAB_TOKEN
GIT_ISSUE_NUMBER: $CI_MERGE_REQUEST_IID
```

For self-hosted GitLab where Forge clones via `custom`, point Harbor at the GitLab API explicitly:

```yaml
FORGE_GIT_PROVIDER: custom
FORGE_GIT_REPOSITORY_URL: git@gitlab.example.com:my-group/my-project.git
FORGE_GIT_API_PROVIDER: gitlab
GIT_API_URL: https://gitlab.example.com/api/v4
GIT_COMMENT_ENABLED: "true"
GIT_TOKEN: $GITLAB_TOKEN
GIT_ISSUE_NUMBER: $CI_MERGE_REQUEST_IID
```

`CI_MERGE_REQUEST_IID` is only set in merge request pipelines. The value must be the MR **iid**, not the global id (`CI_MERGE_REQUEST_ID`).

---

### [Shared notes](#shared-notes) {#shared-notes}

- **First create only** - Announcement comments are sent only when the site is first created. Subsequent pushes to the same pull or merge request do not trigger another comment.
- **Site login** - With [Password Protection](/docs/features/password-protection) on, the comment can also show the preview's username and password in plain text.
- **Site URL** - The comment's Environment Url is the created site's URL. On Forge's free `on-forge.com` domain that includes Harbor's stable hash suffix - see [FORGE_DOMAIN](/docs/configuration#forge-domain).

- **Supported API providers** - Comments require a supported Git API provider: `github`, `gitlab`, or `gitlab-custom`. With `FORGE_GIT_PROVIDER=custom`, Harbor infers the API from a `github.com` / `gitlab.com` repository URL; set `FORGE_GIT_API_PROVIDER` for self-hosted hosts.
- **Self-hosted GitLab** - When using `custom` with GitLab APIs, set `FORGE_GIT_API_PROVIDER=gitlab` (or `gitlab-custom` when appropriate) and `GIT_API_URL` to your instance base API URL (include `/api/v4` for GitLab).
- **Manual / unsupported providers** - If Harbor cannot reach a supported Git API (no token, or provider not supported), it warns and skips the comment without failing provision.

See also [Git Providers](/docs/features/git-providers) for provider setup and [Configuration](/docs/configuration#git-comment-enabled) for all related environment keys.
