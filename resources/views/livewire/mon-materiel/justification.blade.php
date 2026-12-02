{{-- Justification d'inventaire par le responsable de l'article. --}}
@php
    $ligne = $lignesEnCours[$m->id] ?? null;
    $derniere = $dernieresJustifications[$m->id] ?? null;
    $concerne = $inventaireEnCours && $inventaireEnCours->couvre($m);
@endphp
@if ($concerne)
    @can('justifier', $m)
        <div @class(['mt-3 rounded-lg p-3', 'bg-ok-doux' => $ligne?->justifie_at, 'bg-warn-doux' => ! $ligne?->justifie_at])>
            @if ($ligne?->justifie_at)
                <p class="flex items-center gap-2 text-sm font-medium text-ok">
                    <x-icone nom="ok" classe="size-4" /> Justifié pour « {{ $inventaireEnCours->nom }} » : {{ $ligne->justification_statut->libelle() }}
                    @if ($ligne->justification_commentaire) — {{ $ligne->justification_commentaire }} @endif
                </p>
                <p class="discret mt-1">Vous pouvez corriger votre justification ci-dessous.</p>
            @else
                <p class="flex items-center gap-2 text-sm font-medium text-warn"><x-icone nom="presse" classe="size-4" /> À justifier pour « {{ $inventaireEnCours->nom }} »</p>
            @endif
            <form class="mt-2 flex flex-wrap gap-2" wire:submit="justifier({{ $m->id }})">
                <select class="sm:w-40!" wire:model="justifStatut.{{ $m->id }}" aria-label="Statut">
                    @foreach ($constats as $c) <option value="{{ $c->value }}">{{ $c->libelle() }}</option> @endforeach
                </select>
                <input class="min-w-48 flex-1" wire:model="justifCommentaire.{{ $m->id }}" placeholder="Commentaire (obligatoire si absent ou endommagé)" aria-label="Commentaire">
                <button class="btn-primaire" type="submit">Justifier ({{ $inventaireEnCours->nom }})</button>
            </form>
        </div>
    @endcan
@elseif ($derniere)
    <p class="discret mt-2">
        Dernière justification : {{ $derniere->inventaire->nom }} · {{ $derniere->justification_statut->libelle() }} le {{ $derniere->justifie_at->timezone(config('app.timezone'))->format('d/m/Y') }}
    </p>
@endif
