<div>
    <x-onglets-materiel actif="affectations.index" />

    @include('partials.messages')

    <div class="carte">
        <h2 class="mb-1 text-lg font-semibold">Voir le matériel de…</h2>
        <select wire:model.live="voirDe" aria-label="Personne">
            <option value="">— Choisir une personne —</option>
            @foreach ($utilisateurs as $u) <option value="{{ $u->id }}">{{ $u->name }}</option> @endforeach
        </select>
        @if ($personne)
            <p class="discret mt-2">{{ $materielDe->count() }} article(s) sous la responsabilité de {{ $personne->name }}
                @php($pasBons = $materielDe->reject(fn ($m) => $m->etat->enService())->count())
                @if ($pasBons) · {{ $pasBons }} à traiter @endif
            </p>
            @foreach ($materielDe as $m)
                <div class="border-t border-bordure py-2" wire:key="d{{ $m->id }}">
                    <a class="font-semibold hover:underline" href="{{ route('materiels.show', $m) }}">{{ $m->designation }}</a> × {{ $m->quantite }}
                    @if ($m->code) <span class="puce font-mono">{{ $m->code }}</span> @endif
                    <span class="discret">{{ $m->centre->nom }} · {{ $m->nom_emplacement ?: '—' }}</span>
                    <x-etat :etat="$m->etat" />
                </div>
            @endforeach
        @endif
    </div>

    <div class="carte">
        <h2 class="mb-1 text-lg font-semibold">Affecter du matériel · {{ $centre?->nom }}</h2>
        <p class="discret">Choisissez le responsable de chaque article. Les articles non affectés sont en premier.</p>
        <div class="mt-2 flex flex-wrap items-center gap-3">
            <input class="flex-1" type="search" wire:model.live.debounce.400ms="q" placeholder="Rechercher un article…" aria-label="Rechercher">
            <label class="m-0 flex items-center gap-2"><input type="checkbox" wire:model.live="nonAffectesSeulement"> Non affectés seulement</label>
        </div>

        @forelse ($materiels as $m)
            <div class="flex flex-wrap items-center gap-2 border-t border-bordure py-2" wire:key="a{{ $m->id }}">
                <div class="min-w-48 flex-1">
                    <a class="font-semibold hover:underline" href="{{ route('materiels.show', $m) }}">{{ $m->designation }}</a> × {{ $m->quantite }}
                    <span class="discret">{{ $m->nom_emplacement ?: '—' }}@if ($m->code) · {{ $m->code }}@endif</span>
                </div>
                <select class="sm:w-64!" wire:change="affecter({{ $m->id }}, $event.target.value)" aria-label="Responsable de {{ $m->designation }}">
                    <option value="">— Non affecté —</option>
                    @foreach ($utilisateurs as $u)
                        <option value="{{ $u->id }}" @selected($m->responsable_id === $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
        @empty
            <p class="discret mt-2">Aucun matériel dans ce centre.</p>
        @endforelse
        {{ $materiels->links() }}
    </div>
</div>
