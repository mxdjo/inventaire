<div>
    <div class="carte">
        <h2 class="mb-1 text-lg font-semibold">Journal des changements</h2>
        <p class="discret">Toutes les actions sont enregistrées avec l’heure du serveur. Le journal ne peut être ni modifié ni effacé.</p>
        <div class="grid gap-x-3 sm:grid-cols-2">
            @if (auth()->user()->estAdmin())
                <div>
                    <label for="j-resp">Responsable</label>
                    <select id="j-resp" wire:model.live="responsable">
                        <option value="">Tous</option>
                        @foreach ($utilisateurs as $u) <option value="{{ $u->id }}">{{ $u->name }}</option> @endforeach
                    </select>
                </div>
            @endif
            <div>
                <label for="j-q">Recherche</label>
                <input id="j-q" type="search" wire:model.live.debounce.400ms="q" placeholder="article, code, action…">
            </div>
        </div>
        <label class="flex items-center gap-2">
            <input type="checkbox" wire:model.live="alertes">
            Alertes seulement (suppressions, passages en bon état par un responsable, absents ou endommagés)
        </label>
        <div class="mt-3 flex flex-wrap items-center gap-2">
            <span class="discret flex-1">{{ $entrees->total() }} évènement(s)</span>
            <a class="btn-primaire" href="{{ route('journal.export', $filtresExport) }}">⬇ Exporter en Excel</a>
        </div>
    </div>

    <div class="carte">
        @forelse ($entrees as $l)
            @include('partials.journal-ligne', ['l' => $l, 'afficherArticle' => true])
        @empty
            <p class="discret">Aucun évènement.</p>
        @endforelse
    </div>
    {{ $entrees->links() }}
</div>
