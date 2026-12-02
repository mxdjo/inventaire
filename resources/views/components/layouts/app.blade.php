@props(['titre' => null, 'title' => null])
@php
    $titrePage = $titre ?? $title;
    $moi = auth()->user();
    // Navigation : seuls les écrans existants et autorisés pour le rôle sont affichés.
    $liens = [];
    if ($moi && ! $moi->doit_changer_mot_de_passe) {
        $liens = $moi->estAdmin()
            ? [
                'materiels.index' => 'Matériel',
                'materiels.create' => '+ Ajouter du matériel',
                'affectations.index' => 'Affectations',
                'mon-materiel' => 'Mon matériel',
                'inventaires.index' => 'Inventaires',
                'journal.index' => 'Journal',
                'transferts.index' => 'Transferts',
                'utilisateurs.index' => 'Utilisateurs',
                'materiels.corbeille' => 'Corbeille',
            ]
            : [
                'mon-materiel' => 'Mon matériel',
                'transferts.index' => 'Mes transferts',
                'journal.index' => 'Journal',
            ];
        $liens = array_filter($liens, fn ($l, $route) => Route::has($route), ARRAY_FILTER_USE_BOTH);
    }
    $centre = $moi?->estAdmin() ? \App\Support\CentreDeTravail::actuel() : null;
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $titrePage ? $titrePage.' · ' : '' }}Inventaire du matériel ECK</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="pt-[env(safe-area-inset-top)] pb-[env(safe-area-inset-bottom)]">
<div class="mx-auto max-w-5xl p-4">
    @auth
        <header class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <h1 class="text-xl font-semibold"><a href="{{ route('accueil') }}">Inventaire du matériel ECK</a></h1>
            <div class="flex flex-wrap items-center gap-2">
                @if ($moi->estAdmin() && ! $moi->doit_changer_mot_de_passe)
                    <a class="btn" href="{{ route('centre.choix', ['retour' => '/'.ltrim(request()->path(), '/')]) }}">
                        📍 {{ $centre?->nom ?? 'Choisir un centre' }} · Changer
                    </a>
                @endif
                <span class="discret">{{ $moi->name }} ({{ $moi->estAdmin() ? 'administrateur' : 'responsable' }})</span>
                @unless ($moi->doit_changer_mot_de_passe)
                    <a class="btn" href="{{ route('mot-de-passe.edit') }}">Mot de passe</a>
                @endunless
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn" type="submit">Déconnexion</button>
                </form>
            </div>
        </header>

        @if ($liens)
            <nav class="mb-3 flex flex-wrap gap-2" aria-label="Navigation principale">
                @foreach ($liens as $route => $libelle)
                    <a href="{{ route($route) }}"
                       @class([
                           'btn',
                           'btn-primaire' => $route === 'materiels.create',
                           'bg-doux! border-primaire!' => request()->routeIs($route) && $route !== 'materiels.create',
                       ])>{{ $libelle }}</a>
                @endforeach
            </nav>
        @endif
    @endauth

    @if (session('statut'))
        <div class="carte border-ok text-ok" role="status">{{ session('statut') }}</div>
    @endif

    {{ $slot }}
</div>
</body>
</html>
