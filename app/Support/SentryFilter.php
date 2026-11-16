<?php

namespace App\Support;

use Sentry\Event;
use Sentry\EventHint;

class SentryFilter
{
    // Scanners post malformed notification payloads to /livewire-*/update, which ends in a TypeError
    // inside Filament's own collection. Dropped by message, so TypeErrors from our code still get through.
    public static function beforeSend(Event $event, ?EventHint $hint): ?Event
    {
        foreach ($event->getExceptions() as $exception) {
            if (str_starts_with($exception->getValue(), 'Filament\Notifications\Collection::')) {
                return null;
            }
        }

        return $event;
    }
}
