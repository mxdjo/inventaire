<div>
    <div class="carte">
        <h2 class="text-lg font-semibold">{{ auth()->user()->estAdmin() ? 'Transferts de matériel' : 'Mes transferts' }}</h2>
        <p class="discret">
            @foreach ($statuts as $s)
                {{ $s->libelle() }} : {{ $compteurs[$s->value] ?? 0 }}@if (! $loop->last) · @endif
            @endforeach
        </p>
        <div class="grid gap-x-3 sm:grid-cols-2">
            <div>
                <label for="t-statut">Statut</label>
                <select id="t-statut" wire:model.live="statut">
                    <option value="">Tous</option>
                    @foreach ($statuts as $s) <option value="{{ $s->value }}">{{ $s->libelle() }}</option> @endforeach
                </select>
            </div>
            @if (auth()->user()->estAdmin())
                <div>
                    <label for="t-pers">Personne (expéditeur ou destinataire)</label>
                    <select id="t-pers" wire:model.live="personne">
                        <option value="">Toutes</option>
                        @foreach ($utilisateurs as $u) <option value="{{ $u->id }}">{{ $u->name }}</option> @endforeach
                    </select>
                </div>
            @endif
        </div>
        <div class="mt-3 flex flex-wrap items-center gap-2">
            <span class="discret flex-1">{{ $transferts->total() }} transfert(s)</span>
            <a class="btn-primaire" href="{{ route('transferts.export', $filtresExport) }}">⬇ Exporter en Excel</a>
        </div>
    </div>

    <div class="carte">
        @forelse ($transferts as $t)
            <div class="border-t border-bordure py-2" wire:key="t{{ $t->id }}">
                <b>{{ $t->materiel->designation }}</b>
                @if ($t->materiel->code) <span class="puce font-mono">{{ $t->materiel->code }}</span> @endif
                <span class="puce">{{ $t->materiel->centre->nom }}</span>
                <span class="puce">{{ $t->statut->libelle() }}</span>
                <div class="discret">
                    {{ $t->expediteur->name }} → {{ $t->destinataire->name }}
                    · demandé le {{ $t->demande_at->timezone(config('app.timezone'))->format('d/m/Y') }} par {{ $t->demandeur->name }}
                    @if ($t->motif) · {{ $t->motif }} @endif
                </div>
                @if ($t->repondu_at)
                    <div class="discret">
                        Réponse le {{ $t->repondu_at->timezone(config('app.timezone'))->format('d/m/Y') }}
                        @if ($t->repondant) par {{ $t->repondant->name }} @endif
                        @if ($t->commentaire_reponse) · {{ $t->commentaire_reponse }} @endif
                        @if ($t->raison_invalidite) · {{ $t->raison_invalidite }} @endif
                    </div>
                @endif
            </div>
        @empty
            <p class="discret">Aucun transfert.</p>
        @endforelse
    </div>
    {{ $transferts->links() }}
</div>
