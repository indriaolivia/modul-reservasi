<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('reservasi:proses-otomatis')->everyMinute();
