@php
    $pasBons = $materiels->reject(fn ($m) => $m->etat->enService())->count();
    $dansInventaire = $inventaireEnCours ? $materiels->filter(fn ($m) => $inventaireEnCours->couvre($m)) : collect();
    $aJustifier = $dansInventaire->reject(fn ($m) => $lignesEnCours[$m->id]?->justifie_at ?? false)->count();
@endphp
<div>
    <div class="mb-4">
        <h1 class="titre-page">Mon matériel</h1>
        <p class="discret">Le matériel placé sous votre responsabilité.</p>
    </div>

    @include('partials.messages')

    <div class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
        <x-tuile libelle="Mes articles" detail="Sous ma responsabilité" :valeur="$materiels->count()" icone="boite" />
        <x-tuile libelle="À réparer ou vérifier" detail="Abîmés, en panne, hors service…" :valeur="$pasBons" icone="alerte" ton="ko" />
        @if ($inventaireEnCours)
            <x-tuile libelle="À justifier" :valeur="$aJustifier" icone="presse" :ton="$aJustifier ? 'warn' : 'ok'" :detail="'Pour '.$inventaireEnCours->nom" />
        @endif
    </div>

    @include('livewire.mon-materiel.transferts-recus')

    @if ($materiels->count() > 5 || $q !== '')
        <div class="relative mb-3">
            <x-icone nom="recherche" classe="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-discret" />
            <input type="search" class="pl-9!" wire:model.live.debounce.400ms="q" placeholder="Rechercher dans mon matériel…" aria-label="Rechercher">
        </div>
    @endif

    @forelse ($materiels as $m)
        <article class="carte" wire:key="mm{{ $m->id }}">
            <div class="flex gap-3">
                @if ($m->photo_path)
                    <img src="{{ route('materiels.photo', [$m, 'vignette' => 1]) }}" alt="" loading="lazy" class="size-20 flex-none rounded-lg object-cover">
                @else
                    <span class="flex size-20 flex-none items-center justify-center rounded-lg bg-doux text-discret"><x-icone nom="photo" /></span>
                @endif
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <a class="font-semibold hover:text-primaire hover:underline" href="{{ route('materiels.show', $m) }}">{{ $m->designation }} <span class="font-normal text-discret">× {{ $m->quantite }}</span></a>
                        <x-etat :etat="$m->etat" class="mr-0" />
                    </div>
                    <p class="discret mt-0.5 flex items-center gap-1"><x-icone nom="lieu" classe="size-4 flex-none" /> {{ $m->nom_emplacement ?: '—' }} · {{ $m->centre->nom }}</p>
                    @if ($m->code) <span class="puce mt-1 font-mono">{{ $m->code }}</span> @endif
                    @if ($m->observations) <p class="discret mt-1">{{ $m->observations }}</p> @endif
                </div>
            </div>

            @include('livewire.mon-materiel.justification', ['m' => $m])

            <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-bordure pt-3">
                @include('partials.changement-etat', ['m' => $m])
                @include('livewire.mon-materiel.transfert', ['m' => $m])
            </div>

            @if ($m->affectations->isNotEmpty())
                <details class="mt-2 text-sm">
                    <summary class="cursor-pointer text-discret hover:text-texte">Historique des affectations</summary>
                    <ul class="mt-1 space-y-0.5 text-discret">
                        @foreach ($m->affectations as $a)
                            <li>{{ $a->created_at->timezone(config('app.timezone'))->format('d/m/Y') }} : {{ $a->de?->name ?? 'non affecté' }} → {{ $a->a?->name ?? 'non affecté' }} (par {{ $a->auteur->name }})</li>
                        @endforeach
                    </ul>
                </details>
            @endif
        </article>
    @empty
        <div class="carte py-10 text-center">
            <x-icone nom="boite" classe="mx-auto size-10 text-discret" />
            <p class="mt-2 font-medium">Aucun matériel ne vous est affecté pour l’instant.</p>
        </div>
    @endforelse

    @include('livewire.mon-materiel.mes-transferts')
</div>
