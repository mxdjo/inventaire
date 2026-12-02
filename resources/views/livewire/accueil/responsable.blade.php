<div class="flex flex-col gap-5">
    <div>
        <h1 class="titre-page">Bonjour, {{ auth()->user()->name }}</h1>
        <p class="discret">Le matériel placé sous votre responsabilité.</p>
    </div>

    @if ($chiffres['transfertsRecus'])
        <a href="{{ route('mon-materiel') }}" class="carte mb-0 flex items-center gap-3 border-primaire bg-doux">
            <x-icone nom="echange" classe="size-6 flex-none text-primaire" />
            <span class="flex-1"><b>{{ $chiffres['transfertsRecus'] }} transfert(s)</b> attendent votre réponse.</span>
            <x-icone nom="fleche-droite" classe="size-5 text-primaire" />
        </a>
    @endif

    @if ($inventaire && $aJustifier > 0)
        <a href="{{ route('mon-materiel') }}" class="carte mb-0 flex items-center gap-3 border-warn bg-warn-doux">
            <x-icone nom="presse" classe="size-6 flex-none text-warn" />
            <span class="flex-1"><b>{{ $inventaire->nom }}</b> : {{ $aJustifier }} article(s) à justifier{{ $inventaire->echeance ? ' avant le '.$inventaire->echeance->format('d/m/Y') : '' }}.</span>
            <x-icone nom="fleche-droite" classe="size-5 text-warn" />
        </a>
    @elseif ($inventaire)
        <div class="carte mb-0 flex items-center gap-3 border-ok bg-ok-doux text-ok">
            <x-icone nom="ok" classe="size-6 flex-none" /> Tous vos articles sont justifiés pour « {{ $inventaire->nom }} ».
        </div>
    @endif

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-3">
        <x-tuile libelle="Mes articles" detail="Sous ma responsabilité" :valeur="$chiffres['articles']" icone="boite" :lien="route('mon-materiel')" />
        <x-tuile libelle="À réparer ou vérifier" detail="Abîmés, en panne, hors service…" :valeur="$chiffres['pasBons']" icone="alerte" ton="ko" :lien="route('mon-materiel')" />
        <x-tuile libelle="Mes transferts envoyés" detail="En attente d’une réponse" :valeur="$chiffres['transfertsEnvoyes']" icone="echange" :lien="route('transferts.index')" />
    </div>

    <section class="carte mb-0">
        <div class="mb-1 flex items-center justify-between">
            <h2 class="titre-section">Derniers événements</h2>
            <a class="btn-discret" href="{{ route('journal.index') }}">Tout voir <x-icone nom="fleche-droite" classe="size-4" /></a>
        </div>
        @forelse ($evenements as $l)
            @include('partials.journal-ligne', ['l' => $l, 'afficherArticle' => true])
        @empty
            <p class="discret">Aucun événement pour l’instant.</p>
        @endforelse
    </section>
</div>
