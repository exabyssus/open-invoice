<?php

use App\Support\SentryFilter;
use Livewire\Features\SupportFileUploads\MissingFileUploadsTraitException;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Sentry\Event;
use Sentry\ExceptionDataBag;

function sentryEventWith(string $message): Event
{
    $event = Event::createEvent();
    $event->setExceptions([new ExceptionDataBag(new TypeError($message))]);

    return $event;
}

it('drops the scanner TypeError from Filament notifications', function () {
    $event = sentryEventWith('Filament\Notifications\Collection::{closure}(): Argument #1 ($notification) must be of type array, int given');

    expect(SentryFilter::beforeSend($event, null))->toBeNull();
});

it('keeps other TypeErrors', function () {
    $event = sentryEventWith('App\Foo::bar(): Argument #1 must be of type array, int given');

    expect(SentryFilter::beforeSend($event, null))->toBe($event);
});

it('ignores the Livewire scanner exceptions', function () {
    expect(config('sentry.ignore_exceptions'))->toContain(
        CannotUpdateLockedPropertyException::class,
        MissingFileUploadsTraitException::class,
    );
});
