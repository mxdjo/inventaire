<div>
    @include('partials.messages')

    <div class="carte">
        <div class="flex flex-col gap-4 sm:flex-row">
            @if ($m->photo_path)
                <a href="{{ route('materiels.photo', $m) }}" target="_blank" class="flex-none">
                    <img src="{{ route('materiels.photo', [$m, 'vignette' => 1]) }}" alt="Photo de {{ $m->designation }}" class="w-full rounded-lg object-cover sm:size-48">
                </a>
            @endif
            <div class="min-w-0 flex-1">
                <h2 class="text-lg font-semibold">{{ $m->designation }} × {{ $m->quantite }}</h2>
                <div class="mt-1">
                    @if ($m->code) <span class="puce font-mono">{{ $m->code }}</span> @endif
                    <span class="puce">{{ $m->centre->nom }}</span>
                    <span class="puce">{{ $m->type->libelle() }}</span>
                    <span class="{{ $m->etat === \App\Enums\Etat::Bon ? 'text-ok' : 'text-ko' }} font-semibold">{{ $m->etat === \App\Enums\Etat::Bon ? 'Bon état' : 'Pas bon' }}</span>
                </div>
                <dl class="mt-2 grid grid-cols-[auto_1fr] gap-x-3 text-sm">
                    <dt class="text-discret">Emplacement</dt><dd>{{ $m->emplacement }}</dd>
                    <dt class="text-discret">Responsable</dt><dd>{{ $m->responsable?->name ?? 'Non affecté' }}</dd>
                    <dt class="text-discret">Acquisition</dt><dd>{{ $m->date_acquisition?->format('d/m/Y') ?? '—' }}</dd>
                    <dt class="text-discret">Enregistré</dt><dd>par {{ $m->auteur->name }} le {{ $m->created_at->timezone(config('app.timezone'))->format('d/m/Y à H:i') }}</dd>
                    @if ($m->observations)<dt class="text-discret">Observations</dt><dd>{{ $m->observations }}</dd>@endif
                </dl>
                @if (Route::has('materiels.qr'))
                    <img src="{{ route('materiels.qr', $m) }}" alt="QR code de l’article" class="mt-3 size-28 rounded bg-white p-1">
                @endif
            </div>
        </div>

        <div class="mt-3 flex flex-wrap gap-2">
            @include('partials.changement-etat', ['m' => $m])

            @can('update', $m)
                @if ($m->designationModifiable() && ! $renommage)
                    <button class="btn" wire:click="ouvrirRenommage">✏️ Modifier le nom (encore {{ $m->minutesRestantesPourRenommer() }} min)</button>
                @endif
                @unless ($edition)
                    <button class="btn" wire:click="ouvrirEdition">Corriger les informations</button>
                @endunless
            @endcan
        </div>

        @can('affecter', $m)
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <label for="affecter" class="m-0">Responsable :</label>
                <select id="affecter" class="sm:w-72!" wire:change="affecter($event.target.value)">
                    <option value="">— Non affecté —</option>
                    @foreach ($utilisateurs as $u)
                        <option value="{{ $u->id }}" @selected($m->responsable_id === $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
        @endcan

        @if ($renommage)
            <form class="mt-3 flex flex-wrap gap-2" wire:submit="renommer">
                <input class="flex-1" wire:model="nouveauNom" aria-label="Nouvelle désignation" required>
                <button class="btn-primaire" type="submit">Enregistrer</button>
                <button class="btn" type="button" wire:click="$set('renommage', false)">Annuler</button>
                @error('designation') <div class="erreur w-full">{{ $message }}</div> @enderror
            </form>
        @endif

        @if ($edition)
            <form class="mt-3 border-t border-bordure pt-2" wire:submit="modifier">
                <div class="grid gap-x-3 sm:grid-cols-2">
                    <div>
                        <label for="e-type">Type</label>
                        <select id="e-type" wire:model="form.type">
                            @foreach ($types as $t) <option value="{{ $t->value }}">{{ $t->libelle() }}</option> @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="e-emp">Emplacement</label>
                        <input id="e-emp" wire:model="form.emplacement">
                        @error('emplacement') <div class="erreur">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label for="e-qte">Quantité</label>
                        <input id="e-qte" type="number" min="1" wire:model="form.quantite">
                        @error('quantite') <div class="erreur">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label for="e-date">Date d’acquisition</label>
                        <input id="e-date" type="date" wire:model="form.date_acquisition">
                        @error('date_acquisition') <div class="erreur">{{ $message }}</div> @enderror
                    </div>
                </div>
                <label for="e-obs">Observations</label>
                <textarea id="e-obs" wire:model="form.observations" rows="2"></textarea>
                <label for="e-photo">Remplacer la photo</label>
                <input id="e-photo" type="file" accept="image/jpeg,image/png,image/webp" wire:model="photo">
                @error('photo') <div class="erreur">{{ $message }}</div> @enderror
                <p class="mt-3 flex gap-2">
                    <button class="btn-primaire" type="submit">Enregistrer</button>
                    <button class="btn" type="button" wire:click="$set('edition', false)">Annuler</button>
                </p>
            </form>
        @endif

        @include('livewire.mon-materiel.transfert', ['m' => $m])

        @can('delete', $m)
            <div class="mt-3 border-t border-bordure pt-3">
                @if ($aConfirmer === 'suppression')
                    <label for="motif">Motif de la suppression (facultatif)</label>
                    <input id="motif" wire:model="motifSuppression">
                    <p class="mt-2 flex gap-2">
                        <button class="btn-danger" wire:click="supprimer">Confirmer la suppression ?</button>
                        <button class="btn" wire:click="annulerConfirmation">Annuler</button>
                    </p>
                @else
                    <button class="btn-danger" wire:click="demanderConfirmation('suppression')">Supprimer</button>
                @endif
            </div>
        @endcan
    </div>

    @if ($m->affectations->isNotEmpty())
        <details class="carte">
            <summary class="cursor-pointer font-semibold">Historique des affectations ({{ $m->affectations->count() }})</summary>
            @foreach ($m->affectations as $a)
                <div class="discret border-t border-bordure py-1">
                    {{ $a->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }} :
                    {{ $a->de?->name ?? 'non affecté' }} → {{ $a->a?->name ?? 'non affecté' }}
                    ({{ ['creation' => 'à la création', 'manuelle' => 'affectation', 'transfert' => 'transfert accepté'][$a->origine] ?? $a->origine }}, par {{ $a->auteur->name }})
                </div>
            @endforeach
        </details>
    @endif

    @if ($transferts->isNotEmpty())
        <details class="carte">
            <summary class="cursor-pointer font-semibold">Transferts ({{ $transferts->count() }})</summary>
            @foreach ($transferts as $t)
                <div class="discret border-t border-bordure py-1">
                    {{ $t->demande_at->timezone(config('app.timezone'))->format('d/m/Y') }} : {{ $t->expediteur->name }} → {{ $t->destinataire->name }}
                    · <b>{{ $t->statut->libelle() }}</b>@if ($t->raison_invalidite) · {{ $t->raison_invalidite }}@endif
                </div>
            @endforeach
        </details>
    @endif

    <details class="carte" open>
        <summary class="cursor-pointer font-semibold">Journal des changements ({{ $journal->count() }})</summary>
        @forelse ($journal as $l)
            @include('partials.journal-ligne', ['l' => $l])
        @empty
            <p class="discret">Aucun évènement.</p>
        @endforelse
    </details>
</div>
