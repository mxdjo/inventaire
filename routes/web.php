<?php

use App\Http\Controllers\ExportController;
use App\Http\Controllers\MotDePasseController;
use App\Http\Controllers\PhotoController;
use App\Livewire\Accueil\TableauDeBord;
use App\Livewire\Affectations\Index as Affectations;
use App\Livewire\Centres\Choix as ChoixCentre;
use App\Livewire\Centres\Gestion as GestionCentres;
use App\Livewire\Centres\Vue as VueCentre;
use App\Livewire\Emplacements\Vue as VueEmplacement;
use App\Livewire\Inventaires\Detail as DetailInventaire;
use App\Livewire\Inventaires\Index as Inventaires;
use App\Livewire\Journal\Index as Journal;
use App\Livewire\Materiels\Corbeille;
use App\Livewire\Materiels\Creer as CreerMateriel;
use App\Livewire\Materiels\Fiche as FicheMateriel;
use App\Livewire\Materiels\Index as ListeMateriels;
use App\Livewire\Membres\Index as MesMembres;
use App\Livewire\MonMateriel\Index as MonMateriel;
use App\Livewire\Nomenclature\Index as Nomenclature;
use App\Livewire\Transferts\Index as Transferts;
use App\Livewire\Utilisateurs\Index as Utilisateurs;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;

// Connexion et déconnexion (contrôleurs Fortify ; limitation « login » dans FortifyServiceProvider).
Route::get('/login', [AuthenticatedSessionController::class, 'create'])->middleware('guest')->name('login');
Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware(['guest', 'throttle:login'])->name('login.store');
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', TableauDeBord::class)->name('accueil');

    Route::view('/mot-de-passe', 'compte.mot-de-passe')->name('mot-de-passe.edit');
    Route::put('/mot-de-passe', [MotDePasseController::class, 'update'])->middleware('throttle:10,1')->name('mot-de-passe.update');

    Route::get('/centre', ChoixCentre::class)->name('centre.choix');
    Route::get('/centres', GestionCentres::class)->name('centres.gestion');
    Route::get('/centres/{centre}', VueCentre::class)->name('centres.show');
    Route::get('/emplacements/{emplacement}', VueEmplacement::class)->name('emplacements.show');
    Route::get('/utilisateurs', Utilisateurs::class)->name('utilisateurs.index');
    Route::get('/membres', MesMembres::class)->name('membres.index');

    Route::get('/materiels', ListeMateriels::class)->name('materiels.index');
    Route::get('/materiels/ajouter', CreerMateriel::class)->middleware('centre')->name('materiels.create');
    Route::get('/materiels/corbeille', Corbeille::class)->name('materiels.corbeille');
    Route::get('/materiels/{materiel}', FicheMateriel::class)->name('materiels.show');
    Route::get('/materiels/{materiel}/photo', PhotoController::class)->name('materiels.photo');

    Route::get('/nomenclature', Nomenclature::class)->name('nomenclature');

    Route::get('/mon-materiel', MonMateriel::class)->name('mon-materiel');
    Route::get('/affectations', Affectations::class)->middleware('centre')->name('affectations.index');

    Route::get('/inventaires', Inventaires::class)->name('inventaires.index');
    Route::get('/inventaires/{inventaire}', DetailInventaire::class)->name('inventaires.show');
    Route::get('/journal', Journal::class)->name('journal.index');
    Route::get('/transferts', Transferts::class)->name('transferts.index');

    // Exports : 30 par minute et par utilisateur.
    Route::middleware('throttle:30,1')->group(function () {
        Route::get('/exports/inventaires/{inventaire}', [ExportController::class, 'inventaire'])->name('inventaires.export');
        Route::get('/exports/journal', [ExportController::class, 'journal'])->name('journal.export');
        Route::get('/exports/transferts', [ExportController::class, 'transferts'])->name('transferts.export');
        Route::get('/exports/materiel', [ExportController::class, 'materiels'])->name('materiels.export');
    });
});
