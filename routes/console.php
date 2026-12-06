<?php

use App\Events\ReverbSmokeTest;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

if (ReverbSmokeTest::enabled()) {
    Artisan::command('reverb:smoke', function (): void {
        $id = (string) Str::uuid();
        event(new ReverbSmokeTest($id));
        $this->line($id);
    })->purpose('Publish a synchronous private-channel smoke event and print its test ID');
}
