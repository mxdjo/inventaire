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
                <h1 class="text-lg font-semibold">{{ $m->designation }} <span class="font-normal text-discret">× {{ $m->quantite }}</span></h1>
                <div class="mt-1 flex flex-wrap items-center gap-y-1">
                    @if ($m->code) <span class="puce font-mono text-sm">{{ $m->code }}</span> @else <span class="badge-warn">sans code</span> @endif
                    <span class="puce">{{ $m->type->libelle() }}</span>
                    <x-etat :etat="$m->etat" />
                </div>
                <dl class="mt-3 grid grid-cols-[auto_1fr] gap-x-4 gap-y-0.5 text-sm">
                    <dt class="text-discret">Centre</dt>
                    <dd>@if (auth()->user()->estAdmin() && Route::has('centres.show'))<a class="text-primaire hover:underline" href="{{ route('centres.show', $m->centre) }}">{{ $m->centre->nom }}</a>@else{{ $m->centre->nom }}@endif</dd>
                    <dt class="text-discret">Emplacement</dt>
                    <dd>@if ($m->emplacement && auth()->user()->estAdmin() && Route::has('emplacements.show'))<a class="text-primaire hover:underline" href="{{ route('emplacements.show', $m->emplacement) }}">{{ $m->nom_emplacement }} ({{ $m->emplacement->code }})</a>@else{{ $m->nom_emplacement ?: '—' }}@endif</dd>
                    <dt class="text-discret">Type d’article</dt><dd>{{ $m->sousCategorie ? $m->sousCategorie->nom.' ('.$m->sousCategorie->code.')' : '—' }}</dd>
                    <dt class="text-discret">Catégorie</dt><dd>{{ $m->categorie ? $m->categorie->nom.' ('.$m->categorie->code.')' : '—' }}</dd>
                    <dt class="text-discret">Référence</dt><dd>{{ $m->reference ?: '—' }}</dd>
                    @if ($m->anciens_codes)<dt class="text-discret">Anciens codes</dt><dd class="font-mono text-xs">{{ implode(' · ', $m->anciens_codes) }}</dd>@endif
                    <dt class="text-discret">Responsable</dt><dd>{{ $m->responsable?->name ?? 'Non affecté' }}</dd>
                    <dt class="text-discret">Acquisition</dt><dd>{{ $m->date_acquisition?->format('d/m/Y') ?? '—' }}</dd>
                    <dt class="text-discret">Enregistré</dt><dd>par {{ $m->auteur->name }} le {{ $m->created_at->timezone(config('app.timezone'))->format('d/m/Y à H:i') }}</dd>
                    @if ($m->observations)<dt class="text-discret">Observations</dt><dd>{{ $m->observations }}</dd>@endif
                </dl>
            </div>
        </div>

        <div class="mt-3 flex flex-wrap gap-2">
            @include('partials.changement-etat', ['m' => $m])

            @can('update', $m)
                @if ($m->designationModifiable() && ! $renommage)
                    <button class="btn" wire:click="ouvrirRenommage">✏️ Modifier le nom (encore {{ $m->minutesRestantesPourRenommer() }} min)</button>
                @endif
                @unless ($edition)
                    <button class="btn" wire:click="ouvrirEdition"><x-icone nom="crayon" classe="size-4" /> Corriger les informations</button>
                @endunless
                @if ($m->quantite > 1)
                    <button class="btn" wire:click="ouvrir('scission')" title="Détacher une partie du lot (autre salle, autre état…)"><x-icone nom="echange" classe="size-4" /> Scinder le lot</button>
                @endif
                <button class="btn" wire:click="ouvrir('centre')"><x-icone nom="lieu" classe="size-4" /> Changer de centre</button>
            @endcan
        </div>

        @if ($panneau === 'scission')
            <form class="mt-3 rounded-lg border border-bordure bg-fond p-3" wire:submit="scinder">
                <h2 class="titre-section">Scinder le lot</h2>
                <p class="discret">Une partie du lot devient une nouvelle ligne, avec son propre code. Utile quand une partie change de salle ou n’est plus en service.</p>
                <div class="grid gap-x-3 sm:grid-cols-2">
                    <div>
                        <label for="s-qte">Quantité à détacher (sur {{ $m->quantite }})</label>
                        <input id="s-qte" type="number" min="1" max="{{ $m->quantite - 1 }}" wire:model="scission.quantite">
                        @error('quantite') <div class="erreur">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label for="s-emp">Emplacement</label>
                        <select id="s-emp" wire:model="scission.emplacement_id">
                            <option value="">— Aucun —</option>
                            @foreach ($emplacements as $e) <option value="{{ $e->id }}">{{ $e->nom }}</option> @endforeach
                        </select>
                        @error('emplacement_id') <div class="erreur">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label for="s-etat">État</label>
                        <select id="s-etat" wire:model="scission.etat">
                            @foreach ($etats as $e) <option value="{{ $e->value }}">{{ $e->libelle() }}</option> @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="s-resp">Responsable</label>
                        <select id="s-resp" wire:model="scission.responsable_id">
                            <option value="">— Non affecté —</option>
                            @foreach ($utilisateurs as $u) <option value="{{ $u->id }}">{{ $u->name }}</option> @endforeach
                        </select>
                    </div>
                </div>
                <label for="s-obs">Observations <span class="font-normal">(facultatif)</span></label>
                <input id="s-obs" wire:model="scission.observations">
                <p class="mt-3 flex gap-2">
                    <button class="btn-primaire" type="submit">Créer la nouvelle ligne</button>
                    <button class="btn" type="button" wire:click="$set('panneau', null)">Annuler</button>
                </p>
            </form>
        @elseif ($panneau === 'centre')
            <form class="mt-3 rounded-lg border border-bordure bg-fond p-3" wire:submit="changerCentre">
                <h2 class="titre-section">Changer de centre</h2>
                <p class="discret">Seul un changement de centre modifie le code. L’ancien code ({{ $m->code ?? 'aucun' }}) reste consultable et ne sera jamais réutilisé.</p>
                <div class="grid gap-x-3 sm:grid-cols-2">
                    <div>
                        <label for="c-centre">Nouveau centre</label>
                        <select id="c-centre" wire:model.live="nouveauCentre">
                            <option value="">— Choisir —</option>
                            @foreach ($centres as $c) <option value="{{ $c->id }}">{{ $c->nom }}</option> @endforeach
                        </select>
                        @error('nouveauCentre') <div class="erreur">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label for="c-emp">Emplacement dans ce centre</label>
                        <select id="c-emp" wire:model="nouvelEmplacement" @disabled($nouveauCentre === '')>
                            <option value="">— Choisir —</option>
                            @foreach ($emplacementsDestination as $e) <option value="{{ $e->id }}">{{ $e->nom }}</option> @endforeach
                        </select>
                        @error('emplacement_id') <div class="erreur">{{ $message }}</div> @enderror
                    </div>
                </div>
                <p class="mt-3 flex gap-2">
                    <button class="btn-primaire" type="submit">Déplacer</button>
                    <button class="btn" type="button" wire:click="$set('panneau', null)">Annuler</button>
                </p>
            </form>
        @endif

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
                <p class="discret">Le code reste inchangé : il est figé à l’enregistrement.</p>
                <div class="grid gap-x-3 sm:grid-cols-2">
                    <div>
                        <label for="e-type">Type</label>
                        <select id="e-type" wire:model="form.type">
                            @foreach ($types as $t) <option value="{{ $t->value }}">{{ $t->libelle() }}</option> @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="e-sc">Type d’article</label>
                        <select id="e-sc" wire:model="form.sous_categorie_id">
                            <option value="">— Aucun —</option>
                            @foreach ($sousCategories as $s) <option value="{{ $s->id }}">{{ $s->nom }} ({{ $s->code }})</option> @endforeach
                        </select>
                        @error('sous_categorie_id') <div class="erreur">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label for="e-cat">Catégorie</label>
                        <select id="e-cat" wire:model="form.categorie_id">
                            <option value="">— Aucune —</option>
                            @foreach ($categories as $c) <option value="{{ $c->id }}">{{ $c->nom }} ({{ $c->code }})</option> @endforeach
                        </select>
                        @error('categorie_id') <div class="erreur">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label for="e-ref">Référence</label>
                        <input id="e-ref" wire:model="form.reference">
                    </div>
                    <div>
                        <label for="e-emp">Emplacement</label>
                        <select id="e-emp" wire:model="form.emplacement_id">
                            <option value="">— Aucun —</option>
                            @foreach ($emplacements as $e) <option value="{{ $e->id }}">{{ $e->nom }}</option> @endforeach
                        </select>
                        @error('emplacement_id') <div class="erreur">{{ $message }}</div> @enderror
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
