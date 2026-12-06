<?php

use App\Events\ReverbSmokeTest;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

if (ReverbSmokeTest::enabled()) {
    Broadcast::channel('reverb.smoke', fn (User $user): bool => $user->can(User::PANEL_PERMISSION), ['guards' => ['web']]);
}
