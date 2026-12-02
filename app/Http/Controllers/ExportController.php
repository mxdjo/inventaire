<?php

namespace App\Http\Controllers;

use App\Enums\ActionJournal;
use App\Exports\InventaireExport;
use App\Exports\JournalExport;
use App\Exports\MaterielsExport;
use App\Exports\TransfertsExport;
use App\Livewire\Journal\Index as ListeJournal;
use App\Livewire\Materiels\Index as ListeMateriels;
use App\Livewire\Transferts\Index as ListeTransferts;
use App\Models\Centre;
use App\Models\Inventaire;
use App\Models\Materiel;
use App\Models\User;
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
            'etat' => (string) $request->query('etat', ''),
            'sans_responsable' => $request->boolean('sans_responsable'),
            'tri' => (string) $request->query('tri', 'recent'),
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

    public function journal(Request $request): BinaryFileResponse
    {
        $user = $request->user();
        $filtres = [
            'responsable' => $user->estAdmin() ? (string) $request->query('responsable', '') : '',
            'alertes' => $request->boolean('alertes'),
            'q' => (string) $request->query('q', ''),
        ];

        if (! $user->estAdmin()) {
            $perimetre = $user->name;
        } elseif ($filtres['responsable'] !== '') {
            $perimetre = User::withTrashed()->findOrFail((int) $filtres['responsable'])->name;
        } else {
            $perimetre = 'tous';
        }
        if ($filtres['alertes']) {
            $perimetre .= '-alertes';
        }

        return $this->telecharger(new JournalExport(ListeJournal::requete($user, $filtres)), 'journal', $perimetre);
    }

    public function transferts(Request $request): BinaryFileResponse
    {
        $user = $request->user();
        $filtres = [
            'statut' => (string) $request->query('statut', ''),
            'personne' => $user->estAdmin() ? (string) $request->query('personne', '') : '',
        ];

        if (! $user->estAdmin()) {
            $perimetre = $user->name;
        } elseif ($filtres['personne'] !== '') {
            $perimetre = User::withTrashed()->findOrFail((int) $filtres['personne'])->name;
        } else {
            $perimetre = 'tous';
        }
        if ($filtres['statut'] !== '') {
            $perimetre .= '-'.$filtres['statut'];
        }

        return $this->telecharger(new TransfertsExport(ListeTransferts::requete($user, $filtres)), 'transferts', $perimetre);
    }

    public function inventaire(Inventaire $inventaire): BinaryFileResponse
    {
        Gate::authorize('view', $inventaire);

        return $this->telecharger(new InventaireExport($inventaire), 'inventaire', $inventaire->nom);
    }

    /** Nom de fichier : {objet}-{périmètre}-{date}.xlsx, journalisé avant l'envoi. */
    protected function telecharger(Export $export, string $objet, string $perimetre): BinaryFileResponse
    {
        $nom = $objet.'-'.Str::slug($perimetre).'-'.now()->format('Y-m-d').'.xlsx';
        $this->journal->enregistrer(ActionJournal::Export, $nom);

        return Excel::download($export, $nom);
    }
}
