@php($ouvert = $inventaire->estOuvert())
<div>
    @include('partials.messages')

    <div class="carte">
        <div class="flex flex-wrap items-center gap-2">
            <a class="btn" href="{{ route('inventaires.index') }}">← Retour</a>
            <h2 class="text-lg font-semibold">{{ $inventaire->nom }}</h2>
            <span class="puce">{{ $ouvert ? 'En cours' : 'Clôturé · figé' }}</span>
        </div>
        <p class="discret mt-2">
            {{ $inventaire->perimetreLibelle() }}
            @if ($inventaire->echeance) · échéance {{ $inventaire->echeance->format('d/m/Y') }} @endif
            · ouvert par {{ $inventaire->ouvreur->name }} le {{ $inventaire->ouvert_at->timezone(config('app.timezone'))->format('d/m/Y') }}
            @if ($inventaire->cloture_at) · clôturé par {{ $inventaire->clotureur?->name }} le {{ $inventaire->cloture_at->timezone(config('app.timezone'))->format('d/m/Y à H:i') }} @endif
            @if ($inventaire->separation_des_taches) · séparation des tâches active @endif
        </p>
        <p class="mt-1">
            Vérifiés par l’équipe : <b>{{ $stats['verifies'] }}/{{ $stats['total'] }}</b>
            · Justifiés par les responsables : <b>{{ $stats['justifies'] }}/{{ $stats['total'] }}</b>
            · Écarts : <b>{{ $stats['ecarts'] }}</b> · Anomalies : <b>{{ $stats['anomalies'] }}</b>
        </p>
        <div class="mt-3 flex flex-wrap gap-2">
            <a class="btn-primaire" href="{{ route('inventaires.export', $inventaire) }}">⬇ Rapport Excel</a>
            @if ($ouvert)
                @if ($aConfirmer === 'cloture')
                    <button class="btn-danger" wire:click="cloturer" wire:loading.attr="disabled">Confirmer la clôture (irréversible) ?</button>
                    <button class="btn" wire:click="annulerConfirmation">Annuler</button>
                @else
                    <button class="btn-danger" wire:click="demanderConfirmation('cloture')">Clôturer et figer l’inventaire</button>
                @endif
            @endif
        </div>
        <div class="mt-2 flex flex-wrap gap-4">
            <label class="m-0 flex items-center gap-2"><input type="checkbox" wire:model.live="nonVerifies"> Seulement les articles non vérifiés</label>
            <label class="m-0 flex items-center gap-2"><input type="checkbox" wire:model.live="ecartsSeulement"> Seulement les écarts</label>
        </div>
    </div>

    @forelse ($lignes as $r)
        @php($l = $r['ligne'])
        @php($id = $r['materiel_id'])
        <div class="carte" wire:key="l{{ $id }}">
            <b>{{ $r['designation'] }}</b> × {{ $r['quantite'] }}
            @if ($r['code']) <span class="puce font-mono">{{ $r['code'] }}</span> @endif
            @if ($l?->ecart) <span class="puce text-ko">⚠ Écart</span> @endif
            @if ($l) <span class="puce">{{ $l->resultat() }}</span> @endif
            <div class="discret">{{ $r['centre'] }} · {{ $r['emplacement'] }} · Responsable : {{ $r['responsable'] ?: '—' }} · {{ $ouvert ? 'État actuel' : 'État au gel' }} : {{ mb_strtolower($r['etat']) }}</div>
            <div class="discret">
                Justification :
                @if ($l?->justifie_at)
                    {{ $l->justification_statut->libelle() }} · {{ $l->justifiePar?->name }} le {{ $l->justifie_at->timezone(config('app.timezone'))->format('d/m/Y') }}
                    @if ($l->justification_commentaire) · {{ $l->justification_commentaire }} @endif
                @else aucune @endif
            </div>
            <div class="discret">
                Vérification :
                @if ($l?->verifie_at)
                    {{ $l->verification_statut->libelle() }} / {{ mb_strtolower($l->verification_etat->libelle()) }} · {{ $l->verifiePar?->name }} le {{ $l->verifie_at->timezone(config('app.timezone'))->format('d/m/Y') }}
                    @if ($l->verification_commentaire) · {{ $l->verification_commentaire }} @endif
                @else non vérifié @endif
            </div>

            @if ($ouvert && isset($materielsActuels[$id]))
                @if (isset($interdits[$id]))
                    <p class="discret mt-1">Séparation des tâches : vous avez enregistré ou affecté cet article, un autre administrateur doit le vérifier.</p>
                @else
                    <form class="mt-2 flex flex-wrap gap-2" wire:submit="verifier({{ $id }})">
                        <select class="sm:w-40!" wire:model="statut.{{ $id }}" aria-label="Statut constaté">
                            @foreach ($constats as $c) <option value="{{ $c->value }}">{{ $c->libelle() }}</option> @endforeach
                        </select>
                        <select class="sm:w-40!" wire:model="etat.{{ $id }}" aria-label="État constaté">
                            @foreach ($etats as $e)
                                <option value="{{ $e->value }}">État : {{ mb_strtolower($e->libelle()) }}</option>
                            @endforeach
                        </select>
                        <input class="flex-1" wire:model="commentaire.{{ $id }}" placeholder="Commentaire (obligatoire en cas d’anomalie)" aria-label="Commentaire">
                        <button class="btn-primaire" type="submit">Valider</button>
                    </form>
                @endif
            @endif
        </div>
    @empty
        <div class="carte discret">Aucun article à afficher.</div>
    @endforelse
    {{ $lignes->links() }}
</div>
