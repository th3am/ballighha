<?php

return [
    'credentials' => env('FIREBASE_CREDENTIALS'),
    'github_repository' => env('MOBILE_GITHUB_REPOSITORY', 'th3am/ballighha'),
    'github_token' => env('MOBILE_GITHUB_TOKEN'),
    'release_checks' => (bool) env('MOBILE_RELEASE_CHECKS', false),
    'include_prereleases' => (bool) env('MOBILE_INCLUDE_PRERELEASES', true),
];
