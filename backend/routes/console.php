<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('workflows:dispatch')->everyMinute()->withoutOverlapping();
Schedule::command('payments:reconcile')->hourly()->withoutOverlapping();
Schedule::command('care:monitor')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('gsc:sync')->dailyAt('04:00')->withoutOverlapping();

Schedule::command('queue:prune-failed --hours=168')->daily();
Schedule::command('sanctum:prune-expired --hours=24')->daily();
