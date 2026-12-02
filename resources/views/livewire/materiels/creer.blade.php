<div class="pb-24 md:pb-0">
    <x-onglets-materiel actif="materiels.create" />

    <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
        <div>
            <h1 class="titre-page">Ajouter du matériel</h1>
            <p class="discret flex items-center gap-1"><x-icone nom="lieu" classe="size-4 text-primaire" /> {{ $centre->nom }} · saisie en série : le formulaire reste ouvert après chaque enregistrement.</p>
        </div>
    </div>

    @include('partials.messages')
    @if ($dernier)
        <p class="discret -mt-1 mb-3">Dernier enregistré : <a class="font-medium text-primaire underline" href="{{ route('materiels.show', $dernier) }}">{{ $dernier->designation }} × {{ $dernier->quantite }}</a></p>
    @endif

    <form wire:submit="enregistrer" id="form-ajout">
        <section class="carte">
            <h2 class="titre-section">Article</h2>
            <div class="grid gap-x-4 sm:grid-cols-[1fr_2fr]">
                <div>
                    <label for="type">Type</label>
                    <select id="type" wire:model.live="type">
                        @foreach ($types as $t) <option value="{{ $t->value }}">{{ $t->libelle() }}</option> @endforeach
                    </select>
                </div>
                <div class="relative">
                    <label for="designation">Désignation <span class="font-normal">(suggestions dès 3 lettres)</span></label>
                    <input id="designation" wire:model.live.debounce.250ms="designation" autocomplete="off" required>
                    @if ($this->suggestions)
                        <div class="absolute z-10 mt-1 max-h-60 w-full overflow-auto rounded-lg border border-bordure bg-carte py-1 shadow-lg" role="listbox">
                            @foreach ($this->suggestions as $s)
                                <button type="button" class="block w-full px-3 py-2 text-left text-sm hover:bg-doux" wire:click="choisirSuggestion(@js($s))" wire:key="s-{{ $loop->index }}">{{ $s }}</button>
                            @endforeach
                        </div>
                    @endif
                    @error('designation') <div class="erreur">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label for="sous-cat">Type d’article (sous-catégorie) {!! $type === 'immobilier' ? '<span class="font-normal">(facultatif)</span>' : '' !!}</label>
                    <select id="sous-cat" wire:model.live="sous_categorie_id">
                        <option value="">— Choisir —</option>
                        @foreach ($sousCategories as $s) <option value="{{ $s->id }}">{{ $s->nom }} ({{ $s->code }})</option> @endforeach
                    </select>
                    @error('sous_categorie_id') <div class="erreur">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label for="categorie">Catégorie {!! $type === 'immobilier' ? '<span class="font-normal">(facultatif)</span>' : '' !!}</label>
                    <select id="categorie" wire:model="categorie_id">
                        <option value="">— Choisir —</option>
                        @foreach ($categories as $c) <option value="{{ $c->id }}">{{ $c->nom }} ({{ $c->code }})</option> @endforeach
                    </select>
                    @error('categorie_id') <div class="erreur">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label for="reference">Référence <span class="font-normal">(n° de série, modèle — facultatif)</span></label>
                    <input id="reference" wire:model="reference" autocomplete="off">
                    @error('reference') <div class="erreur">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label for="quantite">Quantité</label>
                    <input id="quantite" type="number" min="1" inputmode="numeric" wire:model="quantite" required>
                    @error('quantite') <div class="erreur">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label for="etat">État</label>
                    <select id="etat" wire:model="etat">
                        @foreach ($etats as $e) <option value="{{ $e->value }}">{{ $e->libelle() }}</option> @endforeach
                    </select>
                </div>
            </div>
        </section>

        <section class="carte">
            <h2 class="titre-section">Emplacement et responsable</h2>
            <p class="discret">Ces champs, ainsi que le type et la catégorie, sont conservés d’un article à l’autre.</p>
            <div class="grid gap-x-4 sm:grid-cols-2">
                <div>
                    <label for="emplacement">Emplacement <span class="font-normal">{{ $type === 'immobilier' ? '(facultatif pour l’immobilier)' : '' }}</span></label>
                    <div class="flex gap-2">
                        <select id="emplacement" wire:model="emplacement_id">
                            <option value="">— Choisir —</option>
                            @foreach ($emplacements as $e) <option value="{{ $e->id }}">{{ $e->nom }}</option> @endforeach
                        </select>
                        <button type="button" class="btn flex-none px-2.5" wire:click="$toggle('ajoutEmplacement')" title="Ajouter un emplacement" aria-label="Ajouter un emplacement"><x-icone nom="plus" classe="size-4" /></button>
                    </div>
                    @if ($ajoutEmplacement)
                        <div class="mt-2 flex gap-2">
                            <input wire:model="nouvelEmplacement" placeholder="Nouvel emplacement de {{ $centre->nom }}" aria-label="Nom du nouvel emplacement" wire:keydown.enter.prevent="ajouterEmplacement">
                            <button type="button" class="btn flex-none" wire:click="ajouterEmplacement">Ajouter</button>
                        </div>
                        @error('nom') <div class="erreur">{{ $message }}</div> @enderror
                    @endif
                    @error('emplacement_id') <div class="erreur">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label for="responsable">Responsable</label>
                    <select id="responsable" wire:model="responsable_id">
                        <option value="">— Non affecté —</option>
                        @foreach ($utilisateurs as $u) <option value="{{ $u->id }}">{{ $u->name }}</option> @endforeach
                    </select>
                    @error('responsable_id') <div class="erreur">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label for="date">Date d’acquisition</label>
                    <input id="date" type="date" wire:model="date_acquisition" max="{{ now()->toDateString() }}">
                    @error('date_acquisition') <div class="erreur">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label>Enregistré par</label>
                    <input value="{{ auth()->user()->name }}" disabled class="bg-fond! text-discret!">
                </div>
            </div>
        </section>

        <section class="carte">
            <h2 class="titre-section">Observations et photo</h2>
            <label for="observations">Observations <span class="font-normal">(facultatif)</span></label>
            <textarea id="observations" wire:model="observations" rows="2"></textarea>

            <label for="photos">Photo <span class="font-normal">(choisissez-en plusieurs, puis touchez celle à garder)</span></label>
            <input id="photos" type="file" accept="image/jpeg,image/png,image/webp" multiple wire:model="photos">
            <div wire:loading wire:target="photos" class="discret mt-1">Envoi des photos…</div>
            @error('photos.*') <div class="erreur">{{ $message }}</div> @enderror
            @if ($photos)
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach ($photos as $i => $p)
                        <button type="button" wire:click="$set('photoChoisie', {{ $i }})" wire:key="p{{ $i }}"
                                class="relative rounded-xl border-4 {{ $photoChoisie === $i ? 'border-primaire' : 'border-transparent opacity-70' }}"
                                aria-label="Garder la photo {{ $i + 1 }}" aria-pressed="{{ $photoChoisie === $i ? 'true' : 'false' }}">
                            <img src="{{ $p->temporaryUrl() }}" alt="" class="size-24 rounded-lg object-cover">
                            @if ($photoChoisie === $i)
                                <span class="absolute right-1 top-1 flex size-6 items-center justify-center rounded-full bg-primaire text-sur-primaire"><x-icone nom="ok" classe="size-4" /></span>
                            @endif
                        </button>
                    @endforeach
                </div>
            @endif
        </section>
    </form>

    {{-- Actions : barre fixe en bas sur téléphone --}}
    <div class="fixed inset-x-0 bottom-0 z-20 border-t border-bordure bg-carte/95 px-4 pt-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] backdrop-blur md:static md:border-0 md:bg-transparent md:p-0">
        <div class="mx-auto flex max-w-6xl gap-2">
            <button class="btn-primaire flex-1 md:flex-none" type="submit" form="form-ajout" wire:loading.attr="disabled" wire:target="enregistrer">
                <x-icone nom="ok" classe="size-4" /> Enregistrer
            </button>
            <a class="btn" href="{{ route('materiels.index') }}">Terminer</a>
        </div>
    </div>
</div>
