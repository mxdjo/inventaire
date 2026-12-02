<div>
    @include('partials.messages')
    @if ($dernier)
        <p class="discret -mt-2 mb-3">Dernier enregistré : <a class="underline" href="{{ route('materiels.show', $dernier) }}">{{ $dernier->designation }} × {{ $dernier->quantite }}</a></p>
    @endif

    <form class="carte" wire:submit="enregistrer">
        <h2 class="mb-1 text-lg font-semibold">Nouveau matériel</h2>
        <p><span class="puce">📍 {{ $centre->nom }}</span></p>

        <div class="grid gap-x-3 sm:grid-cols-2">
            <div>
                <label for="type">Type</label>
                <select id="type" wire:model="type">
                    @foreach ($types as $t) <option value="{{ $t->value }}">{{ $t->libelle() }}</option> @endforeach
                </select>
            </div>

            <div class="relative">
                <label for="designation">Désignation (suggestions dès 3 lettres)</label>
                <input id="designation" wire:model.live.debounce.250ms="designation" autocomplete="off" required>
                @if ($this->suggestions)
                    <div class="absolute z-10 mt-0.5 max-h-56 w-full overflow-auto rounded-lg border border-bordure bg-carte shadow" role="listbox">
                        @foreach ($this->suggestions as $s)
                            <button type="button" class="block w-full border-b border-bordure px-3 py-2 text-left hover:bg-doux" wire:click="choisirSuggestion(@js($s))" wire:key="s-{{ $loop->index }}">{{ $s }}</button>
                        @endforeach
                    </div>
                @endif
                @error('designation') <div class="erreur">{{ $message }}</div> @enderror
            </div>

            <div>
                <label for="emplacement">Emplacement</label>
                <input id="emplacement" wire:model="emplacement" required>
                @error('emplacement') <div class="erreur">{{ $message }}</div> @enderror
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

            <div>
                <label for="date">Date d’acquisition</label>
                <input id="date" type="date" wire:model="date_acquisition" max="{{ now()->toDateString() }}">
                @error('date_acquisition') <div class="erreur">{{ $message }}</div> @enderror
            </div>

            <div>
                <label>Enregistré par</label>
                <input value="{{ auth()->user()->name }}" disabled>
            </div>
        </div>

        <label for="observations">Observations</label>
        <textarea id="observations" wire:model="observations" rows="3"></textarea>

        <label for="photos">Photo (choisissez-en plusieurs, puis touchez celle à garder)</label>
        <input id="photos" type="file" accept="image/jpeg,image/png,image/webp" multiple wire:model="photos">
        <div wire:loading wire:target="photos" class="discret">Envoi des photos…</div>
        @error('photos.*') <div class="erreur">{{ $message }}</div> @enderror
        @if ($photos)
            <div class="mt-2 flex flex-wrap gap-2">
                @foreach ($photos as $i => $p)
                    <button type="button" wire:click="$set('photoChoisie', {{ $i }})" wire:key="p{{ $i }}"
                            class="rounded-lg border-4 {{ $photoChoisie === $i ? 'border-primaire' : 'border-transparent' }}"
                            aria-label="Garder la photo {{ $i + 1 }}" aria-pressed="{{ $photoChoisie === $i ? 'true' : 'false' }}">
                        <img src="{{ $p->temporaryUrl() }}" alt="" class="size-20 rounded object-cover">
                    </button>
                @endforeach
            </div>
        @endif

        <p class="mt-4 flex flex-wrap gap-2">
            <button class="btn-primaire" type="submit" wire:loading.attr="disabled">Enregistrer</button>
            <a class="btn" href="{{ route('materiels.index') }}">Terminer</a>
        </p>
    </form>
</div>
