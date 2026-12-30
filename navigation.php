<?php

return [
    'Introduction'    => 'docs/introduction',
    'Prerequisites'   => 'docs/prerequisites',
    'Getting Started' => [
        'url' => 'docs/getting-started',
        'children' => [
            'Provisioning Your Site' => 'docs/provision',
            'Tearing Down The Site'  => 'docs/teardown',
            'Harbor Configuration'   => 'docs/configuration',
        ],
    ],
    'Examples' => [
        'children' => [
            'Use Harbor With Laravel' => 'docs/harbor-with-laravel'
        ]
    ],
    'Guides' => [
        'children' => [
            'Preview Domains' => 'docs/preview-domains',
            'Troubleshooting Deployments' => 'docs/troubleshooting-deployments',
        ]
    ],
    'Upgrade Guide' => [
        'children' => [
            'Upgrading to v2' => 'docs/upgrade-to-v2',
        ]
    ],
    'Features' => [
        'children' => [
            'Password Protection' => 'docs/features/password-protection',
            'Slack Announcement Notifications' => 'docs/features/slack-announcement-notifications',
            'Announcement Comments (GitHub / GitLab)' => 'docs/features/announcement-comments',
            'Inertia SSR Support' => 'docs/features/enable-inertia-ssr',
            'Git Providers (GitHub / GitLab / Custom)' => 'docs/features/git-providers',
            'Database Import and Seeding' => 'docs/features/database-import-and-seeding',
            'Queues and Horizon' => 'docs/features/queues-and-horizon',
        ]
    ]
];
