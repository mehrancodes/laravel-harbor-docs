<!DOCTYPE html>
<html lang="en">
<head>
    @php
        $seoTitle = $page->htmlTitle ?? ($page->siteName . ($page->title ? ' | ' . $page->title : ''));
        $seoDescription = $page->description ?? $page->siteDescription;
        $ogImage = rtrim($page->baseUrl, '/') . '/assets/images/og-image.png';
    @endphp
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="description" content="{{ $seoDescription }}">

    <meta property="og:site_name" content="{{ $page->siteName }}"/>
    <meta property="og:title" content="{{ $seoTitle }}"/>
    <meta property="og:description" content="{{ $seoDescription }}"/>
    <meta property="og:url" content="{{ $page->getUrl() }}"/>
    <meta property="og:image" content="{{ $ogImage }}"/>
    <meta property="og:image:width" content="1200"/>
    <meta property="og:image:height" content="630"/>
    <meta property="og:type" content="website"/>

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seoTitle }}">
    <meta name="twitter:description" content="{{ $seoDescription }}">
    <meta name="twitter:image" content="{{ $ogImage }}">
    <meta name="twitter:image:alt" content="{{ $page->siteName }}">

    @if ($page->docsearchApiKey && $page->docsearchIndexName)
        <meta name="generator" content="tighten_jigsaw_doc">
    @endif

    <title>{{ $seoTitle }}</title>

    <link rel="canonical" href="{{ $page->getUrl() }}">
    <link rel="home" href="{{ $page->baseUrl }}">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="/assets/images/favicon-32.png">
    <link rel="apple-touch-icon" href="/assets/images/apple-touch-icon.png">

    @stack('meta')

    @if ($page->production)
        <!-- Insert analytics code here -->
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @viteRefresh()
    <link rel="stylesheet" href="{{ vite('source/_assets/sass/main.scss') }}">

    @if ($page->docsearchApiKey && $page->docsearchIndexName)
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/docsearch.js@2/dist/cdn/docsearch.min.css" />
    @endif
</head>

<body class="flex flex-col justify-between min-h-screen bg-gray-50 text-gray-800 leading-normal font-sans">
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-gray-200" role="banner">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
            <a href="/" title="{{ $page->siteName }} home" class="inline-flex items-center gap-2 min-h-[44px] min-w-0 text-gray-900 hover:text-gray-900">
                <picture>
                    <source srcset="/assets/images/logo-harbor.webp" type="image/webp">
                    <img class="h-8 w-auto shrink-0" src="/assets/images/logo-harbor.png" width="300" height="200" alt="{{ $page->siteName }} logo">
                </picture>
                <span class="font-semibold truncate sm:hidden">Harbor</span>
                <span class="hidden sm:inline font-semibold">{{ $page->siteName }}</span>
            </a>

            <nav class="hidden md:flex items-center gap-6" aria-label="Primary">
                <a href="/docs/introduction" class="inline-flex items-center min-h-[44px] px-2 text-gray-800 hover:text-teal-accent-700">Docs</a>
                <a href="https://github.com/mehrancodes/laravel-harbor" class="inline-flex items-center min-h-[44px] px-2 text-gray-800 hover:text-teal-accent-700">GitHub</a>
                <a href="/docs/introduction" class="inline-flex items-center justify-center min-h-[44px] bg-gray-900 hover:bg-gray-800 text-white hover:text-white text-sm font-bold rounded-lg py-2 px-4">Get Started</a>
            </nav>

            <details class="md:hidden relative shrink-0">
                <summary class="flex items-center justify-center w-11 h-11 rounded-lg border border-gray-300 bg-white cursor-pointer list-none [&::-webkit-details-marker]:hidden" aria-label="Open menu">
                    <svg class="w-5 h-5 text-gray-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16" />
                    </svg>
                </summary>
                <nav class="absolute right-0 mt-2 w-52 rounded-lg border border-gray-200 bg-white shadow-lg p-2 flex flex-col gap-1" aria-label="Mobile">
                    <a href="/docs/introduction" class="flex items-center min-h-[44px] px-3 rounded-md text-gray-800 hover:bg-gray-100">Docs</a>
                    <a href="https://github.com/mehrancodes/laravel-harbor" class="flex items-center min-h-[44px] px-3 rounded-md text-gray-800 hover:bg-gray-100">GitHub</a>
                    <a href="/docs/introduction" class="flex items-center justify-center min-h-[44px] px-3 rounded-md bg-gray-900 text-white hover:bg-gray-800 hover:text-white">Get Started</a>
                </nav>
            </details>
        </div>
    </header>

    <main role="main" class="w-full flex-auto px-4 sm:px-6 min-w-0">
        @yield('body')
    </main>

    <script defer type="module" src="{{ vite('source/_assets/js/main.js') }}"></script>

    @stack('scripts')
</body>
</html>
