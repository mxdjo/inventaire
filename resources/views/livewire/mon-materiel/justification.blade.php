{{-- Justification d'inventaire par le responsable de l'article. --}}
@php($derniere = $dernieresJustifications[$m->id] ?? null)
<div class="discret mt-2">
    Dernière justification :
    @if ($derniere)
        {{ $derniere->inventaire->nom }} · {{ $derniere->justification_statut->libelle() }} le {{ $derniere->justifie_at->timezone(config('app.timezone'))->format('d/m/Y') }}
        @if ($derniere->justification_commentaire) · {{ $derniere->justification_commentaire }} @endif
    @else
        aucune
    @endif
</div>
@if ($inventaireEnCours && $inventaireEnCours->couvre($m))
    @can('justifier', $m)
        <form class="mt-1 flex flex-wrap gap-2" wire:submit="justifier({{ $m->id }})">
            <select class="sm:w-40!" wire:model="justifStatut.{{ $m->id }}" aria-label="Statut">
                @foreach ($constats as $c) <option value="{{ $c->value }}">{{ $c->libelle() }}</option> @endforeach
            </select>
            <input class="flex-1" wire:model="justifCommentaire.{{ $m->id }}" placeholder="Justification / commentaire" aria-label="Commentaire">
            <button class="btn-primaire" type="submit">Justifier ({{ $inventaireEnCours->nom }})</button>
        </form>
    @endcan
@endif
