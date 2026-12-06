<?php

namespace App\Support;

use Sentry\Event;

final class ScrubSentryEvent
{
    /** Keep exception types and stack locations. Free text may contain SQL bindings or request data. */
    public static function beforeSend(Event $event): Event
    {
        foreach ($event->getExceptions() as $exception) {
            $exception->setValue('[Filtered]');

            foreach ($exception->getStacktrace()?->getFrames() ?? [] as $frame) {
                $frame->setVars([])->setPreContext([])->setContextLine(null)->setPostContext([]);
            }
        }

        return Event::createEvent($event->getId())
            ->setLevel($event->getLevel())
            ->setTimestamp($event->getTimestamp())
            ->setRelease($event->getRelease())
            ->setEnvironment($event->getEnvironment())
            ->setExceptions($event->getExceptions());
    }
}
