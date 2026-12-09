<?php

use Illuminate\Support\Str;

return [
    'baseUrl' => 'https://laravel-harbor.com',
    'production' => false,
    'siteName' => 'Laravel Harbor',
    'siteDescription' => 'Harbor is a CLI that gives each pull request its own Laravel Forge site, on Forge\'s free on-forge.com domain (no custom domain needed), and removes it when the PR closes.',
    'harborRelease' => 'v2.2.1',
    'githubStars' => 102,

    // Algolia DocSearch credentials
    'docsearchApiKey' => env('DOCSEARCH_KEY'),
    'docsearchIndexName' => env('DOCSEARCH_INDEX'),

    // navigation menu
    'navigation' => require_once('navigation.php'),

    // helpers
    'isActive' => function ($page, $path) {
        return Str::endsWith(trimPath($page->getPath()), trimPath($path));
    },
    'isActiveParent' => function ($page, $menuItem) {
        if (is_object($menuItem) && $menuItem->children) {
            return $menuItem->children->contains(function ($child) use ($page) {
                return trimPath($page->getPath()) == trimPath($child);
            });
        }
    },
    'url' => function ($page, $path) {
        return Str::startsWith($path, 'http') ? $path : '/' . trimPath($path);
    },
];
