<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('transactions:expire')->everyMinute();
Schedule::command('transactions:poll-pending')->everyMinute();
