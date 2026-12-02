<div class="flex flex-col gap-5">
    <div class="flex flex-wrap items-end justify-between gap-2">
        <div>
            <h1 class="titre-page">Bonjour, {{ auth()->user()->name }}</h1>
            <p class="discret">Vue d’ensemble du patrimoine, tous centres confondus.</p>
        </div>
        <a class="btn" href="{{ route('materiels.export', ['centre' => '*']) }}"><x-icone nom="telecharger" classe="size-4" /> Exporter tout le matériel</a>
    </div>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-tuile libelle="Articles enregistrés" :valeur="$chiffres['articles']" icone="boite" :lien="route('materiels.index', ['centre' => '*'])" :detail="$chiffres['quantite'].' unité(s) au total, tous centres'" />
        <x-tuile libelle="À réparer ou vérifier" detail="Abîmés, en panne, hors service ou à vérifier" :valeur="$chiffres['pasBons']" icone="alerte" ton="ko" :lien="route('materiels.index', ['centre' => '*', 'etat' => 'a_traiter'])" />
        <x-tuile libelle="Sans responsable" detail="Articles à confier à une personne" :valeur="$chiffres['nonAffectes']" icone="utilisateur" ton="warn" :lien="route('materiels.index', ['centre' => '*', 'sans_responsable' => 1])" />
        <x-tuile libelle="Transferts en attente" detail="Le destinataire n’a pas encore répondu" :valeur="$chiffres['transferts']" icone="echange" :lien="route('transferts.index', ['statut' => 'en_attente'])" />
    </div>

    <div class="grid gap-5 lg:grid-cols-3">
        <section class="carte mb-0 lg:col-span-2">
            <div class="mb-3 flex items-center justify-between gap-2">
                <h2 class="titre-section">Inventaire en cours</h2>
                @if ($inventaire)
                    <a class="btn" href="{{ route('inventaires.show', $inventaire) }}">Ouvrir <x-icone nom="fleche-droite" classe="size-4" /></a>
                @endif
            </div>
            @if ($inventaire)
                <p class="font-medium">{{ $inventaire->nom }}</p>
                <p class="discret mb-4">
                    {{ $inventaire->perimetreLibelle() }}
                    @if ($inventaire->echeance) · échéance le {{ $inventaire->echeance->format('d/m/Y') }}
                        @if ($inventaire->echeance->isPast()) <span class="badge-ko ml-1">dépassée</span> @endif
                    @endif
                </p>
                <div class="space-y-3">
                    <x-progression libelle="Justifiés par les responsables" :fait="$stats['justifies']" :total="$stats['total']" />
                    <x-progression libelle="Vérifiés par l’équipe" :fait="$stats['verifies']" :total="$stats['total']" />
                </div>
                @if ($stats['ecarts'] || $stats['anomalies'])
                    <p class="mt-3 flex flex-wrap gap-1">
                        @if ($stats['ecarts']) <span class="badge-warn">{{ $stats['ecarts'] }} écart(s)</span> @endif
                        @if ($stats['anomalies']) <span class="badge-ko">{{ $stats['anomalies'] }} anomalie(s)</span> @endif
                    </p>
                @endif
            @else
                <p class="discret">Aucun inventaire n’est ouvert.</p>
                <a class="btn mt-3" href="{{ route('inventaires.index') }}"><x-icone nom="presse" classe="size-4" /> Ouvrir un inventaire</a>
            @endif
        </section>

        <section class="carte mb-0">
            <h2 class="titre-section mb-3">À traiter</h2>
            <ul class="space-y-2 text-sm">
                <li><a class="flex items-center justify-between rounded-lg px-2 py-1.5 hover:bg-doux" href="{{ route('journal.index', ['alertes' => 1]) }}">
                    <span class="flex items-center gap-2"><x-icone nom="alerte" classe="size-4 text-ko" /> Alertes (7 derniers jours)</span><b class="tabular-nums">{{ $chiffres['alertes'] }}</b></a></li>
                <li><a class="flex items-center justify-between rounded-lg px-2 py-1.5 hover:bg-doux" href="{{ route('nomenclature') }}">
                    <span class="flex items-center gap-2"><x-icone nom="code" classe="size-4 text-primaire" /> Articles sans code</span><b class="tabular-nums">{{ $chiffres['sansCode'] }}</b></a></li>
                <li><a class="flex items-center justify-between rounded-lg px-2 py-1.5 hover:bg-doux" href="{{ route('materiels.index', ['centre' => '*', 'sans_responsable' => 1]) }}">
                    <span class="flex items-center gap-2"><x-icone nom="utilisateur" classe="size-4 text-warn" /> Articles sans responsable</span><b class="tabular-nums">{{ $chiffres['nonAffectes'] }}</b></a></li>
            </ul>
        </section>
    </div>

    <div class="grid gap-5 lg:grid-cols-2">
        <section class="carte mb-0">
            <h2 class="titre-section mb-2">Par centre</h2>
            @if ($centres->isEmpty())
                <p class="discret">Aucun matériel enregistré pour l’instant.</p>
            @else
                <div class="-mx-4 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="text-left text-discret">
                            <tr class="border-b border-bordure"><th class="px-4 py-2 font-medium">Centre</th><th class="px-2 py-2 text-right font-medium">Articles</th><th class="px-2 py-2 text-right font-medium">À traiter</th><th class="px-4 py-2 text-right font-medium">Sans responsable</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($centres as $c)
                                <tr class="border-b border-bordure last:border-0">
                                    <td class="px-4 py-2"><a class="font-medium hover:text-primaire hover:underline" href="{{ route('materiels.index', ['centre' => $c['centre']->id]) }}">{{ $c['centre']->nom }}</a></td>
                                    <td class="px-2 py-2 text-right tabular-nums">{{ $c['articles'] }}</td>
                                    <td class="px-2 py-2 text-right tabular-nums {{ $c['pasBons'] ? 'text-ko font-medium' : '' }}">{{ $c['pasBons'] }}</td>
                                    <td class="px-4 py-2 text-right tabular-nums {{ $c['nonAffectes'] ? 'text-warn font-medium' : '' }}">{{ $c['nonAffectes'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            @if ($centresVides)
                <p class="discret mt-2"><a class="hover:underline" href="{{ route('centres.gestion') }}">{{ $centresVides }} autre(s) centre(s) sans matériel enregistré</a></p>
            @endif
        </section>

        <section class="carte mb-0">
            <div class="mb-1 flex items-center justify-between">
                <h2 class="titre-section">Dernières alertes</h2>
                <a class="btn-discret" href="{{ route('journal.index', ['alertes' => 1]) }}">Tout voir <x-icone nom="fleche-droite" classe="size-4" /></a>
            </div>
            @forelse ($alertes as $l)
                @include('partials.journal-ligne', ['l' => $l, 'afficherArticle' => true])
            @empty
                <p class="discret">Aucune alerte.</p>
            @endforelse
        </section>
    </div>
</div>
