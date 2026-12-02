<div>
    @include('partials.messages')

    <div class="carte">
        <h2 class="text-lg font-semibold">Mon matériel</h2>
        @php($pasBons = $materiels->where('etat', \App\Enums\Etat::PasBon)->count())
        <p class="discret">{{ $materiels->count() }} article(s)@if ($pasBons) · {{ $pasBons }} pas en bon état @endif</p>
        @if ($materiels->count() > 5 || $q !== '')
            <input class="mt-2" type="search" wire:model.live.debounce.400ms="q" placeholder="Rechercher dans mon matériel…" aria-label="Rechercher">
        @endif
    </div>

    @includeIf('livewire.mon-materiel.transferts-recus')

    @forelse ($materiels as $m)
        <div class="carte" wire:key="mm{{ $m->id }}">
            @include('partials.materiel-resume', ['m' => $m])

            <div class="mt-2 flex flex-wrap gap-2">
                @include('partials.changement-etat', ['m' => $m])
            </div>

            @includeIf('livewire.mon-materiel.justification', ['m' => $m])
            @includeIf('livewire.mon-materiel.transfert', ['m' => $m])

            @if ($m->affectations->isNotEmpty())
                <details class="discret mt-2">
                    <summary class="cursor-pointer">Historique</summary>
                    @foreach ($m->affectations as $a)
                        <div>{{ $a->created_at->timezone(config('app.timezone'))->format('d/m/Y') }} : {{ $a->de?->name ?? 'non affecté' }} → {{ $a->a?->name ?? 'non affecté' }} (par {{ $a->auteur->name }})</div>
                    @endforeach
                </details>
            @endif
        </div>
    @empty
        <div class="carte discret">Aucun matériel ne vous est affecté pour l’instant.</div>
    @endforelse

    @includeIf('livewire.mon-materiel.mes-transferts')
</div>
