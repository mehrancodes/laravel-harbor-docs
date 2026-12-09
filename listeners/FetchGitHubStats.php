<?php

namespace App\Listeners;

use TightenCo\Jigsaw\Jigsaw;

class FetchGitHubStats
{
    public function handle(Jigsaw $jigsaw)
    {
        $stars = (int) $jigsaw->getConfig('githubStars');
        $release = (string) $jigsaw->getConfig('harborRelease');

        $context = stream_context_create([
            'http' => [
                'timeout' => 3,
                'header' => "User-Agent: LaravelHarborDocs\r\nAccept: application/vnd.github+json\r\n",
            ],
        ]);

        $repo = $this->fetchJson('https://api.github.com/repos/mehrancodes/laravel-harbor', $context);
        if (! empty($repo['stargazers_count'])) {
            $stars = (int) $repo['stargazers_count'];
        }

        $latest = $this->fetchJson('https://api.github.com/repos/mehrancodes/laravel-harbor/releases/latest', $context);
        if (! empty($latest['tag_name'])) {
            $release = (string) $latest['tag_name'];
        }

        $jigsaw->setConfig('githubStars', $stars);
        $jigsaw->setConfig('harborRelease', $release);
    }

    protected function fetchJson(string $url, $context): array
    {
        $body = @file_get_contents($url, false, $context);

        if ($body === false) {
            return [];
        }

        $decoded = json_decode($body, true);

        return is_array($decoded) ? $decoded : [];
    }
}
