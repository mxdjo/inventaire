@props(['actif'])
{{-- Onglets de la section « Matériel » (administrateur). L'onglet actif est passé
     explicitement : dans Livewire, la route courante n'est pas fiable après une mise à jour. --}}
@php
    $onglets = [
        'materiels.index' => ['Liste', 'boite'],
        'materiels.create' => ['Ajouter', 'plus'],
        'affectations.index' => ['Affectations', 'lien'],
        'centres.gestion' => ['Centres', 'lieu'],
        'nomenclature' => ['Nomenclature', 'code'],
        'materiels.corbeille' => ['Corbeille', 'corbeille'],
    ];
@endphp
@if (auth()->user()->estAdmin())
    <nav class="-mx-4 mb-5 flex gap-1 overflow-x-auto border-b border-bordure px-4" aria-label="Section matériel">
        @foreach ($onglets as $route => [$libelle, $icone])
            @continue(! Route::has($route))
            @php($estActif = $route === $actif)
            <a href="{{ route($route) }}" @class([
                'flex flex-none items-center gap-1.5 border-b-2 px-3 py-2 text-sm font-medium transition',
                'border-primaire text-primaire' => $estActif,
                'border-transparent text-discret hover:text-texte' => ! $estActif,
            ]) @if ($estActif) aria-current="page" @endif>
                <x-icone :nom="$icone" classe="size-4" /> {{ $libelle }}
            </a>
        @endforeach
    </nav>
@endif
