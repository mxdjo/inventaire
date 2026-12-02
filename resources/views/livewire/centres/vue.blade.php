<div>
    <x-onglets-materiel actif="centres.gestion" />

    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <div>
            <a class="btn-discret -ml-2" href="{{ route('centres.gestion', ['centre' => $centre->id]) }}"><x-icone nom="fleche-gauche" classe="size-4" /> Centres</a>
            <h1 class="titre-page">{{ $centre->nom }} <span class="font-mono text-base text-discret">{{ $centre->code_court }}</span></h1>
            <p class="discret">{{ $stats['lignes'] }} ligne(s) · {{ $stats['unites'] }} unité(s) · {{ $emplacements->count() }} emplacement(s)</p>
        </div>
        <a class="btn" href="{{ route('materiels.export', ['perimetre' => 'centre', 'centre_id' => $centre->id]) }}"><x-icone nom="telecharger" classe="size-4" /> Exporter le centre</a>
    </div>

    <div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-tuile libelle="Lignes de matériel" detail="Un code par ligne" :valeur="$stats['lignes']" icone="boite" />
        <x-tuile libelle="Unités" detail="Articles au total" :valeur="$stats['unites']" icone="boite" />
        <x-tuile libelle="À réparer ou vérifier" detail="Abîmés, en panne, hors service…" :valeur="$stats['aTraiter']" icone="alerte" ton="ko" />
        <x-tuile libelle="Sans code" detail="Catégorie, type ou salle manquant" :valeur="$stats['sansCode']" icone="code" ton="warn" />
    </div>

    <div class="relative mb-3">
        <x-icone nom="recherche" classe="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-discret" />
        <input type="search" class="pl-9!" wire:model.live.debounce.400ms="q" placeholder="Rechercher dans ce centre…" aria-label="Rechercher">
    </div>

    @php($vides = $emplacements->filter(fn ($e) => ! $parEmplacement->has($e->id)))
    @foreach ($emplacements as $e)
        @continue(! $parEmplacement->has($e->id))
        @php($lignes = $parEmplacement->get($e->id))
        <section class="carte" wire:key="e{{ $e->id }}">
            <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                <a class="titre-section hover:text-primaire hover:underline" href="{{ route('emplacements.show', $e) }}">
                    <x-icone nom="lieu" classe="inline size-4 text-discret" /> {{ $e->nom }} <span class="font-mono text-xs text-discret">{{ $e->code }}</span>
                </a>
                <span class="discret">{{ $lignes->count() }} ligne(s) · {{ $lignes->sum('quantite') }} unité(s)</span>
            </div>
            @include('partials.tableau-materiel', ['lignes' => $lignes])
        </section>
    @endforeach

    @if ($q === '' && $vides->isNotEmpty())
        <section class="carte">
            <h2 class="titre-section">Emplacements sans matériel enregistré ({{ $vides->count() }})</h2>
            <p class="mt-2 flex flex-wrap gap-1.5">
                @foreach ($vides as $e)
                    <a class="puce hover:bg-bordure" href="{{ route('emplacements.show', $e) }}">{{ $e->nom }} <span class="font-mono text-discret">{{ $e->code }}</span></a>
                @endforeach
            </p>
        </section>
    @endif

    @if ($parEmplacement->has(0))
        <section class="carte">
            <h2 class="titre-section mb-2">Sans emplacement <span class="font-normal text-discret">(immobilier)</span></h2>
            @include('partials.tableau-materiel', ['lignes' => $parEmplacement->get(0)])
        </section>
    @endif
</div>
