<?php

use Illuminate\Support\Facades\Schedule;

// Copia diaria a las 02:00. Configura el scheduler del entorno para ejecutar schedule:run cada minuto.
Schedule::command('database:backup')->dailyAt('02:00')->withoutOverlapping();
