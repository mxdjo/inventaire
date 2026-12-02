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
use App\Models\Emplacement;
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

    /**
     * Export du matériel. Périmètre au choix (administrateur) :
     *  - perimetre=tous          : tout le matériel, tous centres ;
     *  - perimetre=centre        : un centre (centre_id) ;
     *  - perimetre=responsable   : le matériel d'un responsable (responsable_id) ;
     *  - sans « perimetre »      : la liste affichée, avec ses filtres.
     * Un utilisateur non administrateur n'exporte jamais que son propre matériel.
     */
    public function materiels(Request $request): BinaryFileResponse
    {
        Gate::authorize('viewAny', Materiel::class);
        $user = $request->user();

        $filtres = match ($user->estAdmin() ? $request->query('perimetre') : null) {
            'tous' => ['centre' => '*'],
            'centre' => ['centre' => (string) Centre::findOrFail((int) $request->query('centre_id'))->id],
            'responsable' => ['centre' => '*', 'responsable' => (string) User::findOrFail((int) $request->query('responsable_id'))->id],
            'emplacement' => $this->filtresEmplacement((int) $request->query('emplacement_id')),
            default => [
                'centre' => (string) $request->query('centre', '*'),
                'type' => (string) $request->query('type', ''),
                'q' => (string) $request->query('q', ''),
                'etat' => (string) $request->query('etat', ''),
                'sans_responsable' => $request->boolean('sans_responsable'),
                'responsable' => $user->estAdmin() ? (string) $request->query('responsable', '') : '',
                'tri' => (string) $request->query('tri', 'recent'),
            ],
        };

        if (! $user->estAdmin()) {
            $perimetre = $user->name;
        } elseif (($filtres['emplacement'] ?? '') !== '') {
            $e = Emplacement::with('centre')->findOrFail((int) $filtres['emplacement']);
            $perimetre = $e->centre->code_court.'-'.$e->nom;
        } elseif (($filtres['responsable'] ?? '') !== '') {
            $perimetre = User::findOrFail((int) $filtres['responsable'])->name;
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

    /** @return array<string, string> */
    private function filtresEmplacement(int $id): array
    {
        $e = Emplacement::findOrFail($id);

        return ['centre' => (string) $e->centre_id, 'emplacement' => (string) $e->id];
    }

    /** Nom de fichier : {objet}-{périmètre}-{date}.xlsx, journalisé avant l'envoi. */
    protected function telecharger(Export $export, string $objet, string $perimetre): BinaryFileResponse
    {
        $nom = $objet.'-'.Str::slug($perimetre).'-'.now()->format('Y-m-d').'.xlsx';
        $this->journal->enregistrer(ActionJournal::Export, $nom);

        return Excel::download($export, $nom);
    }
}
