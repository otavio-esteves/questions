<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('questions:expire-exams')->everyMinute()->withoutOverlapping();
Schedule::command('questions:sync-recovery-ledger')->everyMinute()->withoutOverlapping();
Schedule::command('questions:resume-privacy')->hourly()->withoutOverlapping();
