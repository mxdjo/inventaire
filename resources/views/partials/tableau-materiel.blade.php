{{-- Tableau compact d'articles (vues Centre et Emplacement). Variable : $lignes, $avecConstat (facultatif). --}}
<div class="-mx-4 overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="text-left text-discret">
            <tr class="border-b border-bordure">
                <th class="px-4 py-2 font-medium">Code</th>
                <th class="px-2 py-2 font-medium">Désignation</th>
                <th class="px-2 py-2 font-medium">Type d’article</th>
                <th class="px-2 py-2 text-right font-medium">Qté</th>
                <th class="px-2 py-2 font-medium">État</th>
                <th class="px-2 py-2 font-medium">Responsable</th>
                @if ($avecConstat ?? false) <th class="px-4 py-2 font-medium">Dernier constat</th> @endif
            </tr>
        </thead>
        <tbody>
            @foreach ($lignes as $m)
                <tr class="border-b border-bordure last:border-0 hover:bg-fond" wire:key="l{{ $m->id }}">
                    <td class="px-4 py-2 font-mono text-xs">{{ $m->code ?? '—' }}</td>
                    <td class="px-2 py-2">
                        <a class="font-medium hover:text-primaire hover:underline" href="{{ route('materiels.show', $m) }}">{{ $m->designation }}</a>
                        @if ($m->reference) <div class="text-xs text-discret">{{ $m->reference }}</div> @endif
                    </td>
                    <td class="px-2 py-2">{{ $m->sousCategorie->nom ?? '—' }}</td>
                    <td class="px-2 py-2 text-right tabular-nums">{{ $m->quantite }}</td>
                    <td class="px-2 py-2"><x-etat :etat="$m->etat" /></td>
                    <td class="px-2 py-2">{!! $m->responsable ? e($m->responsable->name) : '<span class="badge-warn">Non affecté</span>' !!}</td>
                    @if ($avecConstat ?? false)
                        @php($l = $m->derniereLigne)
                        <td class="px-4 py-2 text-xs">
                            @if ($l?->verification_statut)
                                <span @class(['badge-ok' => $l->resultat() === 'Conforme', 'badge-ko' => $l->resultat() !== 'Conforme'])>{{ $l->verification_statut->libelle() }}</span>
                                <span class="text-discret">vérifié · {{ $l->inventaire->nom }}</span>
                            @elseif ($l?->justification_statut)
                                <span @class(['puce', 'text-ko' => $l->justification_statut !== \App\Enums\StatutConstat::Present])>{{ $l->justification_statut->libelle() }}</span>
                                <span class="text-discret">déclaré · {{ $l->inventaire->nom }}</span>
                            @else
                                <span class="text-discret">jamais inventorié</span>
                            @endif
                        </td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
