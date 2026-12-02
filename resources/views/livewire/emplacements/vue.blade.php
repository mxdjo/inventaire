<div>
    <x-onglets-materiel actif="centres.gestion" />

    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <div>
            <a class="btn-discret -ml-2" href="{{ route('centres.show', $emplacement->centre) }}"><x-icone nom="fleche-gauche" classe="size-4" /> {{ $emplacement->centre->nom }}</a>
            <h1 class="titre-page">{{ $emplacement->nom }} <span class="font-mono text-base text-discret">{{ $emplacement->code }}</span></h1>
            <p class="discret">{{ $lignes->count() }} ligne(s) · {{ $lignes->sum('quantite') }} unité(s)
                @if ($manquants) · <span class="font-medium text-ko">{{ $manquants }} article(s) déclaré(s) absent(s) au dernier inventaire</span> @endif
            </p>
        </div>
        <a class="btn" href="{{ route('materiels.export', ['perimetre' => 'emplacement', 'emplacement_id' => $emplacement->id]) }}"><x-icone nom="telecharger" classe="size-4" /> Exporter cet emplacement</a>
    </div>

    <section class="carte">
        @if ($lignes->isEmpty())
            <p class="discret py-6 text-center">Aucun matériel enregistré dans cet emplacement.</p>
        @else
            @include('partials.tableau-materiel', ['lignes' => $lignes, 'avecConstat' => true])
        @endif
    </section>
</div>
