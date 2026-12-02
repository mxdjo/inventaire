<?php

namespace App\Http\Controllers;

use App\Enums\ActionJournal;
use App\Exports\MaterielsExport;
use App\Livewire\Materiels\Index as ListeMateriels;
use App\Models\Centre;
use App\Models\Materiel;
use App\Services\Journal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Exports Excel. Chaque export vérifie les droits, ne contient que ce que
 * l'utilisateur a le droit de voir, et est journalisé.
 */
class ExportController extends Controller
{
    public function __construct(private Journal $journal) {}

    public function materiels(Request $request): BinaryFileResponse
    {
        Gate::authorize('viewAny', Materiel::class);

        $filtres = [
            'centre' => (string) $request->query('centre', '*'),
            'type' => (string) $request->query('type', ''),
            'q' => (string) $request->query('q', ''),
        ];
        $user = $request->user();

        if (! $user->estAdmin()) {
            $perimetre = $user->name;
        } elseif ($filtres['centre'] === '*') {
            $perimetre = 'tous-centres';
        } else {
            $perimetre = Centre::findOrFail((int) $filtres['centre'])->nom;
        }

        return $this->telecharger(new MaterielsExport(ListeMateriels::requete($filtres)), 'materiel', $perimetre);
    }

    /** Nom de fichier : {objet}-{périmètre}-{date}.xlsx, journalisé avant l'envoi. */
    protected function telecharger(Export $export, string $objet, string $perimetre): BinaryFileResponse
    {
        $nom = $objet.'-'.Str::slug($perimetre).'-'.now()->format('Y-m-d').'.xlsx';
        $this->journal->enregistrer(ActionJournal::Export, $nom);

        return Excel::download($export, $nom);
    }
}
