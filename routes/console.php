<?php

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

/*
| Sauvegardes automatiques (base + photos), chaque nuit, avec rotation.
| Le planificateur est lancé chaque minute par un timer systemd (voir deploy/).
*/
Schedule::command('backup:clean')->dailyAt('01:00')->timezone('Africa/Abidjan')
    ->onFailure(fn () => Log::error('Nettoyage des sauvegardes en échec.'));

Schedule::command('backup:run')->dailyAt('01:30')->timezone('Africa/Abidjan')
    ->onFailure(fn () => Log::critical('Sauvegarde automatique en ÉCHEC.'));

Schedule::command('backup:monitor')->dailyAt('07:00')->timezone('Africa/Abidjan')
    ->onFailure(fn () => Log::critical('Sauvegardes anciennes ou trop volumineuses : à vérifier.'));

// Test de restauration mensuel, dans une base temporaire supprimée ensuite.
Schedule::command('eck:tester-sauvegarde --sans-nouvelle-sauvegarde')->monthlyOn(1, '03:00')->timezone('Africa/Abidjan')
    ->onFailure(fn () => Log::critical('Test mensuel de restauration en ÉCHEC.'));
