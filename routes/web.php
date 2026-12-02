<?php

use App\Livewire\Centres\Choix as ChoixCentre;
use App\Livewire\Utilisateurs\Index as Utilisateurs;
use Illuminate\Support\Facades\Route;

// Connexion, déconnexion et PUT /user/password sont fournis par Fortify.

Route::middleware('auth')->group(function () {
    Route::view('/', 'accueil')->name('accueil');
    Route::view('/mot-de-passe', 'compte.mot-de-passe')->name('mot-de-passe.edit');

    Route::get('/centre', ChoixCentre::class)->name('centre.choix');
    Route::get('/utilisateurs', Utilisateurs::class)->name('utilisateurs.index');
});
