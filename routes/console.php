<?php

use Illuminate\Support\Facades\Schedule;

// Jalankan scheduler di server: * * * * * php artisan schedule:run
Schedule::command('tickets:auto-close')->dailyAt('01:00');
