<div>
    <x-onglets-materiel actif="materiels.corbeille" />

    @include('partials.messages')
    <div class="carte">
        <h2 class="text-lg font-semibold">Corbeille</h2>
        <p class="discret">Les articles supprimés restent ici, avec leur historique. Ils n’apparaissent plus dans les listes ni dans les inventaires.</p>
    </div>
    @forelse ($materiels as $m)
        <div class="carte flex flex-wrap items-center gap-2" wire:key="c{{ $m->id }}">
            <div class="flex-1">
                <b>{{ $m->designation }}</b> × {{ $m->quantite }} @if ($m->code) <span class="puce font-mono">{{ $m->code }}</span> @endif
                <div class="discret">{{ $m->centre->nom }} · {{ $m->nom_emplacement ?: '—' }} · supprimé le {{ $m->deleted_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</div>
            </div>
            <button class="btn" wire:click="restaurer({{ $m->id }})">Restaurer</button>
        </div>
    @empty
        <div class="carte discret">La corbeille est vide.</div>
    @endforelse
    {{ $materiels->links() }}
</div>
