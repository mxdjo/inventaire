<div>
    <div class="carte">
        <div class="grid gap-x-3 sm:grid-cols-3">
            @if (auth()->user()->estAdmin())
                <div>
                    <label for="f-centre">Centre ECK</label>
                    <select id="f-centre" wire:model.live="centre">
                        <option value="">Mon centre ({{ $centreDeTravail?->nom ?? 'non choisi' }})</option>
                        <option value="*">Tous les centres</option>
                        @foreach ($centres as $c)
                            <option value="{{ $c->id }}">{{ $c->nom }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div>
                <label for="f-type">Type</label>
                <select id="f-type" wire:model.live="type">
                    <option value="">Tous</option>
                    @foreach ($types as $t)
                        <option value="{{ $t->value }}">{{ $t->libelle() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="f-q">Recherche</label>
                <input id="f-q" type="search" wire:model.live.debounce.400ms="q" placeholder="désignation, code, emplacement…">
            </div>
        </div>
        <div class="mt-3 flex flex-wrap items-center gap-2">
            <span class="discret flex-1">{{ $materiels->total() }} article(s)</span>
            <a class="btn-primaire" href="{{ route('materiels.export', $filtres) }}">⬇ Exporter en Excel</a>
            @if (auth()->user()->estAdmin() && Route::has('codes.generer'))
                <a class="btn" href="{{ route('codes.generer') }}">Codes et étiquettes</a>
            @endif
        </div>
    </div>

    @forelse ($materiels as $m)
        <div class="carte" wire:key="m{{ $m->id }}">
            @include('partials.materiel-resume', ['m' => $m])
            <div class="discret mt-1">Enregistré par {{ $m->auteur->name }} le {{ $m->created_at->timezone(config('app.timezone'))->format('d/m/Y') }}</div>
        </div>
    @empty
        <div class="carte discret">Aucun matériel pour ces critères.</div>
    @endforelse

    {{ $materiels->links() }}
</div>
