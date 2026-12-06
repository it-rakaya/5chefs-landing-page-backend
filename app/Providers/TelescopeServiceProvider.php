<?php

namespace App\Providers;

use Illuminate\Support\Arr;
use Laravel\Telescope\EntryType;
use Laravel\Telescope\IncomingEntry;
use Laravel\Telescope\Telescope;
use Laravel\Telescope\TelescopeApplicationServiceProvider;

class TelescopeServiceProvider extends TelescopeApplicationServiceProvider
{
    public function register(): void
    {
        $this->loadMigrationsFrom(database_path('migrations/local'));

        Telescope::afterRecording(function (Telescope $telescope, IncomingEntry $entry): void {
            if (! in_array($entry->type, [EntryType::REQUEST, EntryType::CLIENT_REQUEST], true)) {
                return;
            }

            // Filament and Livewire can nest credentials inside serialized component state.
            foreach (['payload', 'session', 'response'] as $key) {
                if (array_key_exists($key, $entry->content)) {
                    $entry->content[$key] = '[Filtered]';
                }
            }
            $entry->content['uri'] = strtok($entry->content['uri'], '?');
            foreach (['headers', 'response_headers'] as $key) {
                $entry->content[$key] = Arr::only($entry->content[$key] ?? [], ['accept', 'content-type', 'content-length']);
            }
        });
    }
}
