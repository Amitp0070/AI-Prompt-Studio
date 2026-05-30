<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// post:social used to generate a fixed-topic prompt every 5 minutes
// (288/day, no variety, ignoring user intent). It is now a tick that
// reads active Schedule rows whose post_time matches the current minute
// and dispatches one PostPromptJob per active social account of the
// schedule's owner. See app/Console/Commands/PostToSocial.php.
Schedule::command('post:social')->everyMinute()->withoutOverlapping();