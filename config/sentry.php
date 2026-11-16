<?php

// Only overrides; sentry-laravel merges its own defaults (dsn, release, ...) under these keys.
return [
    // Public Livewire endpoint gets fuzzed by scanners; Livewire rejects these correctly, no need to report.
    'ignore_exceptions' => [
        Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException::class,
        Livewire\Features\SupportFileUploads\MissingFileUploadsTraitException::class,
    ],

    // Array callable, not a closure, so `config:cache` keeps working.
    'before_send' => [App\Support\SentryFilter::class, 'beforeSend'],
];
