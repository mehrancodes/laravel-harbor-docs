---
title: Getting Started
description: Getting started with Jigsaw's docs starter template is as easy as 1, 2, 3.
extends: _layouts.documentation
section: content
---

# Getting Started {#getting-started}

This guide details how to automate the provisioning of pull requests on GitHub using GitHub Actions, focusing on Harbor for environment provisioning. It's ideal for projects needing automated deployment or testing environments for each pull request.

## Prerequisites

Before starting, ensure you have:

1. **GitHub Repository**: Your project should be hosted in a GitHub repository.
2. **GitHub Actions**: GitHub Actions must be enabled for your repository.
3. **Configured Secrets**: `FORGE_TOKEN`, `FORGE_SERVER`, and `FORGE_ORGANIZATION` should be set up in your GitHub repository settings. See [Prerequisites](/docs/prerequisites) and [Harbor Configuration](/docs/configuration#forge-organization). A custom domain is optional — Harbor can use Forge's [free on-forge.com domains](/docs/features/free-on-forge-domains). Upgrading from v1? See [Upgrading to v2](/docs/upgrade-to-v2).
