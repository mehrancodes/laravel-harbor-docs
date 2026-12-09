---
htmlTitle: Laravel Harbor – Preview environments for pull requests on Laravel Forge
description: Harbor is a CLI that gives each pull request its own Laravel Forge site, on Forge's free on-forge.com domain (no custom domain needed), and removes it when the PR closes.
---
@extends('_layouts.main')

@section('body')
    <header class="text-center pt-8 pb-6 sm:py-10">
        <div class="flex justify-center items-center gap-2 sm:gap-6">
            <picture>
                <source srcset="/assets/images/logo-harbor.webp" type="image/webp">
                <img class="h-9 sm:h-24 w-auto" src="/assets/images/logo-harbor.png" width="300" height="200" alt="Laravel Harbor logo">
            </picture>
            <span class="text-2xl sm:text-5xl font-bold text-gray-900" aria-hidden="true">+</span>
            <a title="Visit Laravel Forge" class="flex items-center justify-center bg-teal-accent-100 p-2 rounded-lg w-24 sm:w-32 min-h-[44px]" href="https://laravel.com/forge">
                <span class="sr-only">Laravel Forge</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 109 21" width="109" height="21" class="h-5 sm:h-8 w-auto text-teal-800" aria-hidden="true"><path d="M38.971.659c2.062 0 3.013.37 3.595 1.11.846 1.11 1.322 3.33-.053 8.775s-2.907 7.613-4.335 8.776c-.952.74-2.115 1.11-4.176 1.11h-6.608c-2.062 0-3.066-.37-3.595-1.11-.846-1.11-1.322-3.33.106-8.776 1.374-5.445 2.96-7.612 4.388-8.775.952-.74 2.115-1.11 4.176-1.11h6.502zM29.35 15.619c.106.159.37.212 1.216.212h2.537c.846 0 1.163-.053 1.375-.212.264-.211.74-.74 1.797-5.075 1.11-4.335.899-4.863.74-5.075-.106-.159-.37-.211-1.216-.211h-2.485c-.846 0-1.163.053-1.374.211-.264.211-.74.74-1.797 5.075-1.163 4.388-.952 4.864-.793 5.075zm25.639-1.586c-.211-.264-.423-.37-1.692-.37h-2.485a.62.62 0 0 0-.581.476l-1.427 5.815a.62.62 0 0 1-.582.476h-5.128c-.264 0-.423-.212-.37-.476l4.705-18.82a.62.62 0 0 1 .582-.476h12.053c1.956 0 3.013.264 3.595 1.004.634.899.846 1.85.159 4.599-.899 3.701-2.273 4.758-4.652 5.234v.053c1.85.476 2.855 1.11 2.22 3.965l-.793 4.388c-.053.264-.317.529-.581.529h-5.234c-.212 0-.423-.159-.37-.423l.687-3.965c.211-1.427.106-1.692-.106-2.009zm-.37-4.652c1.11 0 1.427-.053 1.639-.211.37-.264.634-.74.899-1.903s.212-1.586 0-1.85c-.159-.159-.423-.211-1.533-.211h-2.749a.62.62 0 0 0-.581.476L51.5 8.958c-.053.264.106.476.37.476h2.749v-.053zM80.47.5c2.115 0 3.225.264 3.859 1.004.74.899 1.004 2.273.423 5.339a.62.62 0 0 1-.582.476h-4.916c-.264 0-.423-.211-.37-.423.212-1.216-.053-1.374-.212-1.586-.106-.159-.317-.211-1.216-.211h-2.537c-.899 0-1.163.053-1.374.211-.317.264-.899 1.163-1.85 5.181s-.793 4.969-.634 5.234c.106.159.37.211 1.269.211h2.696c.793 0 1.11-.053 1.322-.211.264-.211.793-.74 1.11-2.168l.053-.159h-3.806c-.264 0-.423-.211-.37-.476l.74-3.172a.62.62 0 0 1 .582-.476H83.8c.264 0 .423.211.37.476l-.476 1.956c-1.11 4.811-2.432 6.502-3.806 7.612-1.004.846-2.432 1.163-4.282 1.163h-6.608c-2.062 0-3.066-.37-3.648-1.163-.899-1.163-1.374-3.33-.053-8.828s2.855-7.718 4.282-8.828C70.531.87 71.694.5 73.756.5h6.714zm20.617 19.983H85.281c-.264 0-.423-.212-.37-.476L89.351.976A.62.62 0 0 1 89.933.5h18.396c.318 0 .476.317.265.634-.793 1.269-3.859 3.965-7.296 3.965h-6.396a.62.62 0 0 0-.581.476l-.476 2.115c-.053.264.106.476.37.476h8.616c.265 0 .423.211.371.476l-.741 3.33a.62.62 0 0 1-.581.476h-8.617a.62.62 0 0 0-.582.476l-.582 2.432c-.053.264.106.476.37.476h9.674c.265 0 .423.211.37.476l-.846 3.648c-.052.317-.317.529-.581.529zM25.121.659H3.446a.62.62 0 0 0-.582.476l-.529 1.903c-.053.211.053.37.211.476.846.264 5.392.37 4.705 2.908l-.159.687-1.85 6.925-.159.687c-.687 2.537-3.119 2.643-4.123 2.908-.211.053-.37.264-.423.476L.01 20.007c-.053.264.106.476.37.476h8.828a.62.62 0 0 0 .582-.476l1.586-6.132a.62.62 0 0 1 .582-.476h5.657a.62.62 0 0 0 .581-.476l.846-3.278c.053-.264-.106-.476-.37-.476h-5.656c-.264 0-.423-.211-.37-.476l.793-2.96a.62.62 0 0 1 .582-.476h8.511a.62.62 0 0 0 .581-.476l2.273-3.595c.106-.317 0-.529-.264-.529z" fill="currentColor"></path></svg>
            </a>
        </div>

        <h1 class="text-3xl sm:text-4xl md:text-5xl lg:text-6xl font-bold mt-6 sm:mt-8 mx-auto max-w-5xl text-gray-900 text-balance leading-tight">
            Preview every pull request on Laravel Forge
        </h1>

        <p class="text-sm sm:text-base mt-3 sm:mt-4 mx-auto max-w-2xl text-gray-800">
            Harbor is a CLI that gives each pull request its own Laravel Forge site, on Forge's free on-forge.com domain (no custom domain needed), and removes it when the PR closes.
        </p>

        <div class="flex flex-col sm:flex-row sm:justify-center gap-3 mt-6 sm:mt-8">
            <a href="/docs/introduction" title="{{ $page->siteName }} getting started" class="inline-flex items-center justify-center w-full sm:w-auto min-h-[44px] bg-gray-900 hover:bg-gray-800 text-white hover:text-white text-base sm:text-lg font-bold rounded-lg py-3 px-8">Get Started</a>
            <a href="https://github.com/mehrancodes/laravel-harbor" title="Source Code" class="inline-flex items-center justify-center w-full sm:w-auto min-h-[44px] border-2 border-gray-900 text-gray-900 hover:text-gray-900 text-base sm:text-lg font-bold rounded-lg py-3 px-8">Source Code</a>
        </div>
    </header>

    <section class="mx-auto max-w-3xl pb-8" aria-label="Project details">
        <ul class="grid grid-cols-2 gap-2 sm:grid-cols-4 sm:gap-3">
            <li>
                <a href="https://github.com/mehrancodes/laravel-harbor/blob/main/LICENSE" class="flex items-center justify-center gap-2 min-h-[44px] h-full rounded-lg border border-gray-200 bg-white px-2.5 sm:px-3 text-xs sm:text-sm font-medium text-gray-800 hover:text-gray-800 hover:border-teal-800">
                    <svg class="w-4 h-4 text-teal-accent-700 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v17.25m0 0c-1.472 0-2.882.265-4.185.75M12 20.25c1.472 0 2.882.265 4.185.75M18.75 4.97A48.416 48.416 0 0 0 12 4.5c-2.291 0-4.545.16-6.75.47m13.5 0c1.01.143 2.01.317 3 .52m-3-.52 2.62 10.726c.122.499-.106 1.028-.589 1.202a5.988 5.988 0 0 1-2.031.352 5.988 5.988 0 0 1-2.031-.352c-.483-.174-.711-.703-.59-1.202L18.75 4.971Zm-16.5.52c.99-.203 1.99-.377 3-.52m0 0 2.62 10.726c.122.499-.106 1.028-.589 1.202a5.989 5.989 0 0 1-2.031.352 5.989 5.989 0 0 1-2.031-.352c-.483-.174-.711-.703-.59-1.202L5.25 4.971Z" />
                    </svg>
                    <span>MIT license</span>
                </a>
            </li>
            <li>
                <a href="https://github.com/mehrancodes/laravel-harbor/releases/tag/{{ $page->harborRelease }}" class="flex items-center justify-center gap-2 min-h-[44px] h-full rounded-lg border border-gray-200 bg-white px-2.5 sm:px-3 text-xs sm:text-sm font-medium text-gray-800 hover:text-gray-800 hover:border-teal-800">
                    <svg class="w-4 h-4 text-teal-accent-700 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6Z" />
                    </svg>
                    <span>{{ $page->harborRelease }}</span>
                </a>
            </li>
            <li>
                <a href="https://github.com/mehrancodes/laravel-harbor" class="flex items-center justify-center gap-2 min-h-[44px] h-full rounded-lg border border-gray-200 bg-white px-2.5 sm:px-3 text-xs sm:text-sm font-medium text-gray-800 hover:text-gray-800 hover:border-teal-800">
                    <svg class="w-4 h-4 text-teal-accent-700 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z" />
                    </svg>
                    <span>{{ number_format($page->githubStars) }} stars</span>
                </a>
            </li>
            <li>
                <a href="https://laravel.com/forge/docs/api" class="flex items-center justify-center gap-2 min-h-[44px] h-full rounded-lg border border-gray-200 bg-white px-2.5 sm:px-3 text-xs sm:text-sm font-medium text-gray-800 hover:text-gray-800 hover:border-teal-800">
                    <svg class="w-4 h-4 text-teal-accent-700 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 7.5-9-5.25L3 7.5m18 0-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9" />
                    </svg>
                    <span>Forge API</span>
                </a>
            </li>
        </ul>
    </section>

    <section class="mx-auto w-full max-w-3xl pb-10 sm:pb-12" aria-labelledby="quick-start-heading">
        <h2 id="quick-start-heading" class="text-2xl sm:text-3xl font-bold text-gray-900 text-center mb-3">Quick start</h2>
        <p class="text-sm sm:text-base text-gray-700 text-center mb-5 text-pretty">
            Pin Harbor in GitHub Actions.
            Add your Forge API token, organization, and server, open a pull request, and Harbor creates a preview site, then removes it when the pull request closes.
            See the <a href="/docs/harbor-with-laravel">Laravel example</a> for the full workflow.
        </p>
        <div class="space-y-3">
            <div class="rounded-xl overflow-hidden shadow-lg bg-gray-900 text-left min-w-0">
                <div class="flex items-center gap-2 px-3 sm:px-4 min-h-[44px] bg-gray-800 text-gray-200 text-xs sm:text-sm font-medium">
                    <span class="hidden sm:inline-flex gap-1 shrink-0" aria-hidden="true">
                        <span class="w-2.5 h-2.5 rounded-full bg-red-400"></span>
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-400"></span>
                        <span class="w-2.5 h-2.5 rounded-full bg-green-400"></span>
                    </span>
                    <span class="truncate min-w-0" title=".github/workflows/harbor-deploy.yml">harbor-deploy.yml</span>
                    <button type="button" data-copy-target="#harbor-deploy-snippet" class="ml-auto shrink-0 inline-flex items-center justify-center min-h-[44px] min-w-[44px] sm:min-w-0 sm:px-3 rounded-md text-xs font-semibold text-white bg-transparent border-0 cursor-pointer hover:bg-gray-700 hover:text-white">
                        Copy
                    </button>
                </div>
                @verbatim
                <pre class="my-0 p-3 sm:p-4 leading-relaxed text-[11px] sm:text-sm overflow-x-auto max-w-full whitespace-pre" tabindex="0"><code id="harbor-deploy-snippet" class="language-yaml">name: harbor-deploy
on:
  pull_request:
    types: [opened, synchronize, reopened]
jobs:
  harbor-deploy:
    runs-on: ubuntu-latest
    steps:
      - name: Install Harbor via Composer
        run: composer global require mehrancodes/laravel-harbor:^2.2 -q
      - name: Start Provisioning
        env:
          FORGE_TOKEN: ${{ secrets.FORGE_TOKEN }}
          FORGE_ORGANIZATION: ${{ secrets.FORGE_ORGANIZATION }}
          FORGE_SERVER: ${{ secrets.FORGE_SERVER }}
          FORGE_GIT_REPOSITORY: ${{ github.repository }}
          FORGE_GIT_BRANCH: ${{ github.head_ref }}
          SUBDOMAIN_NAME: pr-${{ github.event.number }}
        run: harbor provision</code></pre>
                @endverbatim
            </div>
            <div class="rounded-xl overflow-hidden shadow-lg bg-gray-900 text-left min-w-0">
                <div class="flex items-center gap-2 px-3 sm:px-4 min-h-[44px] bg-gray-800 text-gray-200 text-xs sm:text-sm font-medium">
                    <span class="hidden sm:inline-flex gap-1 shrink-0" aria-hidden="true">
                        <span class="w-2.5 h-2.5 rounded-full bg-red-400"></span>
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-400"></span>
                        <span class="w-2.5 h-2.5 rounded-full bg-green-400"></span>
                    </span>
                    <span class="truncate min-w-0" title=".github/workflows/harbor-cleanup.yml">harbor-cleanup.yml</span>
                    <button type="button" data-copy-target="#harbor-cleanup-snippet" class="ml-auto shrink-0 inline-flex items-center justify-center min-h-[44px] min-w-[44px] sm:min-w-0 sm:px-3 rounded-md text-xs font-semibold text-white bg-transparent border-0 cursor-pointer hover:bg-gray-700 hover:text-white">
                        Copy
                    </button>
                </div>
                @verbatim
                <pre class="my-0 p-3 sm:p-4 leading-relaxed text-[11px] sm:text-sm overflow-x-auto max-w-full whitespace-pre" tabindex="0"><code id="harbor-cleanup-snippet" class="language-yaml">name: harbor-cleanup
on:
  pull_request:
    types: [closed]
jobs:
  harbor-cleanup:
    runs-on: ubuntu-latest
    steps:
      - name: Install Harbor via Composer
        run: composer global require mehrancodes/laravel-harbor:^2.2 -q
      - name: Start Teardown
        env:
          FORGE_TOKEN: ${{ secrets.FORGE_TOKEN }}
          FORGE_ORGANIZATION: ${{ secrets.FORGE_ORGANIZATION }}
          FORGE_SERVER: ${{ secrets.FORGE_SERVER }}
          FORGE_GIT_REPOSITORY: ${{ github.repository }}
          FORGE_GIT_BRANCH: ${{ github.head_ref }}
          SUBDOMAIN_NAME: pr-${{ github.event.number }}
        run: harbor teardown</code></pre>
                @endverbatim
            </div>
        </div>
    </section>

    <section class="pt-8 pb-10 sm:pt-12 sm:pb-16 mx-auto max-w-3xl lg:max-w-screen-xl">
        <div class="max-w-xl mb-10 md:mx-auto sm:text-center lg:max-w-2xl md:mb-12">
            <div>
                <p class="inline-block px-3 py-px mb-4 text-xs font-semibold tracking-wider text-teal-900 uppercase rounded-full bg-teal-accent-400">
                    How it works
                </p>
            </div>
            <h2 class="max-w-lg mb-4 sm:mb-6 font-sans text-2xl sm:text-3xl font-bold leading-tight tracking-tight text-gray-900 md:text-4xl md:mx-auto">
                <span class="relative inline-block">
                    <svg viewBox="0 0 52 24" fill="currentColor" class="absolute top-0 left-0 z-0 hidden w-32 -mt-8 -ml-20 text-blue-gray-100 lg:w-32 lg:-ml-28 lg:-mt-10 sm:block" aria-hidden="true">
                        <defs>
                            <pattern id="b902cd03-49cc-4166-a0ae-4ca1c31cedba" x="0" y="0" width=".135" height=".30">
                                <circle cx="1" cy="1" r=".7"></circle>
                            </pattern>
                        </defs>
                        <rect fill="url(#b902cd03-49cc-4166-a0ae-4ca1c31cedba)" width="52" height="24"></rect>
                    </svg>
                    <span class="relative">How</span>
                </span>
                Harbor Works
            </h2>
            <p class="text-base text-gray-700 md:text-lg">
                From pull request to preview URL in four steps.
            </p>
        </div>

        <div class="relative max-w-2xl mx-auto">
            <div class="absolute left-4 top-4 bottom-4 w-px bg-gray-300" aria-hidden="true"></div>
            <ol class="m-0 p-0 list-none">
                <li class="relative flex items-start">
                    <div class="flex items-center justify-center w-8 h-8 text-xs font-medium border border-gray-400 rounded-full bg-gray-50 shrink-0 relative z-10">1</div>
                    <div class="flex flex-col pb-8 pl-4 sm:pb-10 sm:pl-5 sm:flex-row sm:items-center min-w-0">
                        <div class="sm:mr-5 shrink-0">
                            <div class="flex items-center justify-center w-12 h-12 my-2 rounded-full bg-indigo-50 sm:w-24 sm:h-24 sm:my-3">
                                <svg class="w-6 h-6 sm:w-10 sm:h-10 text-deep-purple-accent-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1 1 21.75 8.25Z" />
                                </svg>
                            </div>
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-base font-semibold mt-0 mb-2">Add Forge secrets</h3>
                            <p class="text-sm text-gray-700 my-0">
                                Store <code>FORGE_TOKEN</code>, <code>FORGE_ORGANIZATION</code>, and <code>FORGE_SERVER</code> as GitHub Actions secrets so Harbor can talk to the Forge API.
                            </p>
                        </div>
                    </div>
                </li>
                <li class="relative flex items-start">
                    <div class="flex items-center justify-center w-8 h-8 text-xs font-medium border border-gray-400 rounded-full bg-gray-50 shrink-0 relative z-10">2</div>
                    <div class="flex flex-col pb-8 pl-4 sm:pb-10 sm:pl-5 sm:flex-row sm:items-center min-w-0">
                        <div class="sm:mr-5 shrink-0">
                            <div class="flex items-center justify-center w-12 h-12 my-2 rounded-full bg-indigo-50 sm:w-24 sm:h-24 sm:my-3">
                                <svg class="w-6 h-6 sm:w-10 sm:h-10 text-deep-purple-accent-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                </svg>
                            </div>
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-base font-semibold mt-0 mb-2">Add the workflows</h3>
                            <p class="text-sm text-gray-700 my-0">
                                Add <code>harbor-deploy.yml</code> to run <code>harbor provision</code> when a pull request is opened or updated, and <code>harbor-cleanup.yml</code> to run <code>harbor teardown</code> when it closes.
                            </p>
                        </div>
                    </div>
                </li>
                <li class="relative flex items-start">
                    <div class="flex items-center justify-center w-8 h-8 text-xs font-medium border border-gray-400 rounded-full bg-gray-50 shrink-0 relative z-10">3</div>
                    <div class="flex flex-col pb-8 pl-4 sm:pb-10 sm:pl-5 sm:flex-row sm:items-center min-w-0">
                        <div class="sm:mr-5 shrink-0">
                            <div class="flex items-center justify-center w-12 h-12 my-2 rounded-full bg-indigo-50 sm:w-24 sm:h-24 sm:my-3">
                                <svg class="w-6 h-6 sm:w-10 sm:h-10 text-deep-purple-accent-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244" />
                                </svg>
                            </div>
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-base font-semibold mt-0 mb-2">Open a pull request</h3>
                            <p class="text-sm text-gray-700 my-0">
                                Harbor creates a site such as <span class="font-medium">pr-42-1a2b3c.on-forge.com</span> and can post that URL as a pull request comment.
                            </p>
                        </div>
                    </div>
                </li>
                <li class="relative flex items-start">
                    <div class="flex items-center justify-center w-8 h-8 text-xs font-medium border border-gray-400 rounded-full bg-gray-50 shrink-0 relative z-10">4</div>
                    <div class="flex flex-col pb-2 pl-4 sm:pb-4 sm:pl-5 sm:flex-row sm:items-center min-w-0">
                        <div class="sm:mr-5 shrink-0">
                            <div class="flex items-center justify-center w-12 h-12 my-2 rounded-full bg-indigo-50 sm:w-24 sm:h-24 sm:my-3">
                                <svg class="w-6 h-6 sm:w-10 sm:h-10 text-deep-purple-accent-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                </svg>
                            </div>
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-base font-semibold mt-0 mb-2">Merge or close</h3>
                            <p class="text-sm text-gray-700 my-0">
                                When the pull request is merged or closed, Harbor removes the preview site from your Forge server.
                            </p>
                        </div>
                    </div>
                </li>
            </ol>
        </div>
    </section>

    <section class="pb-10 sm:pb-16 mx-auto w-full max-w-3xl min-w-0" aria-labelledby="pr-comment-heading">
        <h2 id="pr-comment-heading" class="text-2xl sm:text-3xl font-bold text-gray-900 text-center mb-3 text-balance">The URL lands on the pull request</h2>
        <p class="text-sm sm:text-base text-gray-700 text-center mb-6">
            Harbor can comment on the PR with the environment URL so reviewers open the preview without leaving GitHub.
        </p>
        <figure class="mx-auto max-w-2xl min-w-0">
            <div class="rounded-xl border border-gray-200 bg-white shadow-md overflow-hidden text-left min-w-0">
                <div class="flex items-center gap-3 px-3 sm:px-4 py-3 bg-blue-50 border-b border-blue-100">
                    <div class="flex items-center justify-center w-8 h-8 rounded-full bg-gray-900 text-white text-sm font-bold shrink-0" aria-hidden="true">H</div>
                    <p class="my-0 text-sm text-gray-800 min-w-0">
                        <span class="font-semibold">laravel-harbor</span>
                        <span class="text-gray-700"> commented just now</span>
                    </p>
                </div>
                <div class="px-3 sm:px-5 py-4 sm:py-5 min-w-0">
                    <p class="mt-0 mb-3 text-base sm:text-lg font-semibold text-gray-900">Harbor Preview Environment Details</p>
                    <p class="my-3 text-sm text-gray-700">Hello! Here are the details of the preview environment for this pull request:</p>
                    <div class="my-4 rounded-lg border border-gray-200 overflow-hidden">
                        <p class="my-0 px-3 py-2 bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-700">Environment Url</p>
                        <p class="my-0 px-3 py-2 text-xs sm:text-sm font-medium text-blue-800 break-words">https://pr-42-1a2b3c.on-forge.com</p>
                    </div>
                    <p class="text-sm text-gray-700">You can access the website by clicking on the link above.</p>
                    <p class="mb-0 mt-4 sm:mt-6 text-sm italic text-gray-700">This comment was automatically generated by Laravel Harbor.</p>
                </div>
            </div>
            <figcaption class="sr-only">Illustrative Laravel Harbor pull request comment showing a sample on-forge.com environment URL, without credentials.</figcaption>
        </figure>
    </section>

    <section class="pt-6 pb-8 sm:pt-8 mx-auto max-w-3xl lg:max-w-screen-xl">
        <div class="max-w-xl mb-8 md:mx-auto sm:text-center lg:max-w-2xl md:mb-12">
            <h2 class="max-w-lg mb-4 sm:mb-6 font-sans text-2xl sm:text-3xl font-bold leading-tight tracking-tight text-gray-900 md:text-4xl md:mx-auto">
                <span class="relative inline-block">
                    <svg viewBox="0 0 52 24" fill="currentColor" class="absolute top-0 left-0 z-0 hidden w-32 -mt-8 -ml-20 text-blue-gray-100 lg:w-32 lg:-ml-28 lg:-mt-10 sm:block" aria-hidden="true">
                        <defs>
                            <pattern id="07690130-d013-42bc-83f4-90de7ac68f76" x="0" y="0" width=".135" height=".30">
                                <circle cx="1" cy="1" r=".7"></circle>
                            </pattern>
                        </defs>
                        <rect fill="url(#07690130-d013-42bc-83f4-90de7ac68f76)" width="52" height="24"></rect>
                    </svg>
                    <span class="relative">Built</span>
                </span>
                for Laravel <span class="text-teal-accent-700">Forge</span>
            </h2>
        </div>
        <div class="grid gap-8 md:gap-12 md:grid-cols-2">
            <div class="flex">
                <div class="mr-4 shrink-0">
                    <div class="flex items-center justify-center w-10 h-10 mb-3 rounded-full bg-indigo-50">
                        <svg class="w-6 h-6 text-deep-purple-accent-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 0 0 8.716-6.747M12 21a9.004 9.004 0 0 1-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 0 1 7.843 4.582M12 3a8.997 8.997 0 0 0-7.843 4.582m15.686 0A11.953 11.953 0 0 1 12 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0 1 21 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0 1 12 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 0 1 3 12c0-1.605.42-3.113 1.157-4.418" />
                        </svg>
                    </div>
                </div>
                <div>
                    <h3 class="mb-2 mt-0 text-base font-semibold leading-5">Free on-forge.com previews</h3>
                    <p class="text-sm text-gray-800 my-0">
                        Each pull request gets its own Forge site on Forge's free on-forge.com domain. No custom domain or wildcard DNS is required. Names look like pr-42-1a2b3c.on-forge.com.
                    </p>
                </div>
            </div>
            <div class="flex">
                <div class="mr-4 shrink-0">
                    <div class="flex items-center justify-center w-10 h-10 mb-3 rounded-full bg-indigo-50">
                        <svg class="w-6 h-6 text-deep-purple-accent-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                        </svg>
                    </div>
                </div>
                <div>
                    <h3 class="mb-2 mt-0 text-base font-semibold leading-5">Automatic cleanup</h3>
                    <p class="text-sm text-gray-800 my-0">
                        When the pull request is merged or closed, Harbor removes the preview site and the resources it created on your Forge server.
                    </p>
                </div>
            </div>
            <div class="flex">
                <div class="mr-4 shrink-0">
                    <div class="flex items-center justify-center w-10 h-10 mb-3 rounded-full bg-indigo-50">
                        <svg class="w-6 h-6 text-deep-purple-accent-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 0 1 .778-.332 48.294 48.294 0 0 0 5.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z" />
                        </svg>
                    </div>
                </div>
                <div>
                    <h3 class="mb-2 mt-0 text-base font-semibold leading-5">PR comments and Slack notifications</h3>
                    <p class="text-sm text-gray-800 my-0">
                        Harbor can post the preview URL as a pull request comment and send the same details to Slack so reviewers can open the site from their existing workflow.
                    </p>
                </div>
            </div>
            <div class="flex">
                <div class="mr-4 shrink-0">
                    <div class="flex items-center justify-center w-10 h-10 mb-3 rounded-full bg-indigo-50">
                        <svg class="w-6 h-6 text-deep-purple-accent-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m6.75 7.5 3 2.25-3 2.25m4.5 0h3m-9 8.25h13.5A2.25 2.25 0 0 0 21 18V6a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 6v12a2.25 2.25 0 0 0 2.25 2.25Z" />
                        </svg>
                    </div>
                </div>
                <div>
                    <h3 class="mb-2 mt-0 text-base font-semibold leading-5">Customizable deploys, env keys, and databases</h3>
                    <p class="text-sm text-gray-800 my-0">
                        Define your own deploy script, pass environment keys, and optionally create a database — the same options Harbor uses for Laravel apps.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <section class="py-10 sm:py-16 mx-auto max-w-3xl lg:max-w-screen-xl">
        <div class="max-w-xl sm:mx-auto lg:max-w-2xl">
            <div class="max-w-xl mb-8 md:mx-auto sm:text-center lg:max-w-2xl md:mb-12">
                <h2 class="max-w-lg mb-4 sm:mb-6 font-sans text-2xl sm:text-3xl font-bold leading-tight tracking-tight text-gray-900 lg:text-5xl md:mx-auto">
                    <span class="relative inline-block">
                        <svg viewBox="0 0 52 24" fill="currentColor" class="absolute top-0 left-0 z-0 hidden w-32 -mt-8 -ml-20 text-blue-gray-100 lg:w-32 lg:-ml-28 lg:-mt-10 sm:block" aria-hidden="true">
                            <defs>
                                <pattern id="70326c9b-4a0f-429b-9c76-792941e326d5" x="0" y="0" width=".135" height=".30">
                                    <circle cx="1" cy="1" r=".7"></circle>
                                </pattern>
                            </defs>
                            <rect fill="url(#70326c9b-4a0f-429b-9c76-792941e326d5)" width="52" height="24"></rect>
                        </svg>
                        <span class="relative">FAQs</span>
                    </span>
                </h2>
            </div>
        </div>
        <div class="max-w-screen-xl sm:mx-auto">
            <div class="grid grid-cols-1 gap-8 md:gap-12 md:grid-cols-2">
                <div class="space-y-8">
                    <div>
                        <h3 class="mb-4 mt-0 text-xl font-medium">
                            Do I need my own domain?
                        </h3>
                        <p class="text-gray-700">
                            No. Harbor uses Forge's free on-forge.com domain by default — no custom domain or wildcard DNS required. Site names look like <span class="font-medium">pr-42-1a2b3c.on-forge.com</span>. Set <code>FORGE_DOMAIN</code> only if you want a hostname on a domain you already point at the server.
                        </p>
                    </div>
                    <div>
                        <h3 class="mb-4 mt-0 text-xl font-medium">
                            What does it cost?
                        </h3>
                        <p class="text-gray-700">
                            Harbor is free and MIT-licensed. You pay for Laravel Forge and the server Harbor provisions onto.
                        </p>
                    </div>
                    <div>
                        <h3 class="mb-4 mt-0 text-xl font-medium">
                            Can I use Harbor for different project types?
                        </h3>
                        <p class="text-gray-700">
                            Yes. Harbor can provision Forge sites for Laravel applications and for Nuxt.js with SSR. You can adapt the deploy script and environment keys to the project.
                        </p>
                    </div>
                    <div>
                        <h3 class="mb-4 mt-0 text-xl font-medium">
                            Is Harbor secure for handling environment keys?
                        </h3>
                        <p class="text-gray-700">
                            Harbor does not encrypt secrets by itself. Store sensitive values in GitHub Actions secrets (or your CI equivalent) and pass them into the workflow so they are not committed to the repository.
                        </p>
                    </div>
                </div>
                <div class="space-y-8">
                    <div>
                        <h3 class="mb-4 mt-0 text-xl font-medium">
                            Can I define post-deployment tasks with Harbor?
                        </h3>
                        <p class="text-gray-700">
                            Yes. You can run custom commands after deploy and enable the Laravel task scheduler. Typical uses include migrations or cache clearing.
                        </p>
                    </div>
                    <div>
                        <h3 class="mb-4 mt-0 text-xl font-medium">
                            Can I use Harbor with other Git providers such as GitLab?
                        </h3>
                        <p class="text-gray-700">
                            Harbor is commonly run from GitHub Actions, and it works with any Git provider Laravel Forge supports. Configure the workflow for your provider; see <a href="/docs/features/git-providers">Git providers</a>.
                        </p>
                    </div>
                    <div>
                        <h3 class="mb-4 mt-0 text-xl font-medium">
                            Can I use Harbor locally to provision a site?
                        </h3>
                        <p class="text-gray-700">
                            Yes. Install Harbor on your machine and run provision or teardown from the command line against your Forge server.
                        </p>
                    </div>
                    <div>
                        <h3 class="mb-4 mt-0 text-xl font-medium">
                            Can I use Harbor for project demos?
                        </h3>
                        <p class="text-gray-700">
                            Yes. Harbor can provision a short-lived Forge site for a demo, then tear it down when you are done.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer class="pt-8 sm:pt-12 mx-auto max-w-3xl lg:max-w-screen-xl">
        <div class="text-center pt-5 pb-8 sm:pb-10 border-t">
            <p class="text-sm text-gray-700">
                &copy; <a href="https://laravel-harbor.com" title="{{ $page->siteName }}">{{ $page->siteName }}</a> {{ date('Y') }}.
            </p>
        </div>
    </footer>
@endsection
