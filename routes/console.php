<?php

use Illuminate\Support\Facades\Schedule;

// Dijalankan oleh kontainer "schedule:work" (lihat deploy/portainer/docker-compose.git.yml).
Schedule::command('devflow:daily')->dailyAt('00:10')->withoutOverlapping();
Schedule::command('devflow:daily')->dailyAt('07:00')->withoutOverlapping();   // lagi pagi hari untuk otomasi terlambat dan ringkasan email
