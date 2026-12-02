@props(['titre' => null, 'title' => null])
@php
    $titrePage = $titre ?? $title;
    $moi = auth()->user();
    // Navigation : seuls les écrans existants et autorisés pour le rôle sont affichés.
    $liens = [];
    if ($moi && ! $moi->doit_changer_mot_de_passe) {
        $liens = $moi->estAdmin()
            ? [
                'accueil' => ['Accueil', 'accueil'],
                'materiels.index' => ['Matériel', 'boite'],
                'affectations.index' => ['Affectations', 'lien'],
                'mon-materiel' => ['Mon matériel', 'utilisateur'],
                'inventaires.index' => ['Inventaires', 'presse'],
                'transferts.index' => ['Transferts', 'echange'],
                'journal.index' => ['Journal', 'journal'],
                'utilisateurs.index' => ['Utilisateurs', 'utilisateurs'],
            ]
            : [
                'accueil' => ['Accueil', 'accueil'],
                'mon-materiel' => ['Mon matériel', 'boite'],
                'transferts.index' => ['Mes transferts', 'echange'],
                'journal.index' => ['Journal', 'journal'],
            ];
        $liens = array_filter($liens, fn ($l, $route) => Route::has($route), ARRAY_FILTER_USE_BOTH);
    }
    $actif = fn (string $route) => request()->routeIs($route) || request()->routeIs(str_replace('.index', '.*', $route));
    $centre = $moi?->estAdmin() ? \App\Support\CentreDeTravail::actuel() : null;
    // Logo ECK : déposer public/images/logo.svg (ou .png) pour qu'il s'affiche.
    $logo = collect(['images/logo.svg', 'images/logo.png'])->first(fn ($f) => is_file(public_path($f)));
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1d6fb8">
    <title>{{ $titrePage ? $titrePage.' · ' : '' }}Inventaire du matériel ECK</title>
    @if ($logo) <link rel="icon" href="{{ asset($logo) }}"> @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen pb-[env(safe-area-inset-bottom)]">
@auth
    <header class="sticky top-0 z-30 border-b border-bordure bg-carte/95 pt-[env(safe-area-inset-top)] backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center gap-3 px-4 py-2.5">
            {{-- Menu repliable (téléphone) --}}
            @if ($liens)
                <details class="group relative md:hidden">
                    <summary class="btn-discret list-none cursor-pointer [&::-webkit-details-marker]:hidden" aria-label="Menu">
                        <x-icone nom="menu" class="group-open:hidden" />
                        <x-icone nom="croix" class="hidden group-open:block" />
                    </summary>
                    <nav class="absolute left-0 top-full mt-2 w-64 rounded-xl border border-bordure bg-carte p-2 shadow-lg" aria-label="Navigation principale">
                        @foreach ($liens as $route => [$libelle, $icone])
                            <a href="{{ route($route) }}" @class(['flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium', 'bg-doux text-primaire' => $actif($route), 'hover:bg-doux' => ! $actif($route)])>
                                <x-icone :nom="$icone" /> {{ $libelle }}
                            </a>
                        @endforeach
                    </nav>
                </details>
            @endif

            <a href="{{ route('accueil') }}" class="flex min-w-0 items-center gap-2.5">
                @if ($logo)
                    <img src="{{ asset($logo) }}" alt="ECK" class="h-9 w-auto">
                @else
                    <span class="flex size-9 flex-none items-center justify-center rounded-lg bg-primaire text-sm font-bold text-sur-primaire">ECK</span>
                @endif
                <span class="truncate font-semibold leading-tight">Inventaire<span class="hidden sm:inline"> du matériel</span></span>
            </a>

            <div class="ml-auto flex min-w-0 items-center gap-1.5">
                @if ($moi->estAdmin() && ! $moi->doit_changer_mot_de_passe)
                    <a class="btn min-w-0 px-2.5 sm:max-w-64 sm:px-3.5" href="{{ route('centre.choix', ['retour' => '/'.ltrim(request()->path(), '/')]) }}" title="Centre de travail : {{ $centre?->nom ?? 'aucun' }} (changer)" aria-label="Centre de travail : {{ $centre?->nom ?? 'aucun' }}. Changer">
                        <x-icone nom="lieu" classe="size-4 flex-none text-primaire" />
                        <span class="hidden truncate sm:inline">{{ $centre?->nom ?? 'Choisir un centre' }}</span>
                    </a>
                @endif

                {{-- Menu du compte --}}
                <details class="relative">
                    <summary class="btn-discret list-none cursor-pointer [&::-webkit-details-marker]:hidden" aria-label="Mon compte">
                        <span class="flex size-8 items-center justify-center rounded-full bg-doux text-sm font-semibold text-primaire">{{ mb_strtoupper(mb_substr($moi->name, 0, 1)) }}</span>
                        <span class="hidden max-w-36 truncate lg:inline">{{ $moi->name }}</span>
                    </summary>
                    <div class="absolute right-0 top-full mt-2 w-64 rounded-xl border border-bordure bg-carte p-2 shadow-lg">
                        <div class="px-3 py-2">
                            <div class="font-semibold">{{ $moi->name }}</div>
                            <div class="discret">{{ $moi->role->libelle() }}</div>
                        </div>
                        <hr class="my-1 border-bordure">
                        @unless ($moi->doit_changer_mot_de_passe)
                            <a href="{{ route('mot-de-passe.edit') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm hover:bg-doux"><x-icone nom="cle" /> Mot de passe</a>
                            @if ($moi->estAdmin() && Route::has('materiels.corbeille'))
                                <a href="{{ route('materiels.corbeille') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm hover:bg-doux"><x-icone nom="corbeille" /> Corbeille</a>
                            @endif
                            @if ($moi->estAdmin() && Route::has('codes.generer'))
                                <a href="{{ route('codes.generer') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm hover:bg-doux"><x-icone nom="code" /> Codes des articles</a>
                            @endif
                        @endunless
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm text-ko hover:bg-ko-doux" type="submit"><x-icone nom="sortie" /> Déconnexion</button>
                        </form>
                    </div>
                </details>
            </div>
        </div>

        {{-- Navigation principale (ordinateur) --}}
        @if ($liens)
            <nav class="mx-auto hidden max-w-6xl gap-1 overflow-x-auto px-4 md:flex" aria-label="Navigation principale">
                @foreach ($liens as $route => [$libelle, $icone])
                    <a href="{{ route($route) }}" @class([
                        'flex flex-none items-center gap-2 border-b-2 px-3 py-2.5 text-sm font-medium transition',
                        'border-primaire text-primaire' => $actif($route),
                        'border-transparent text-discret hover:text-texte hover:border-bordure-fort' => ! $actif($route),
                    ]) @if ($actif($route)) aria-current="page" @endif>
                        <x-icone :nom="$icone" classe="size-4" /> {{ $libelle }}
                    </a>
                @endforeach
                @if ($moi->estAdmin() && Route::has('materiels.create'))
                    <a href="{{ route('materiels.create') }}" class="btn-primaire my-1.5 ml-auto flex-none"><x-icone nom="plus" classe="size-4" /> Ajouter du matériel</a>
                @endif
            </nav>
        @endif
    </header>

    {{-- Ajout rapide sur téléphone --}}
    @if ($moi->estAdmin() && ! $moi->doit_changer_mot_de_passe && Route::has('materiels.create') && ! request()->routeIs('materiels.create'))
        <a href="{{ route('materiels.create') }}" class="btn-primaire fixed bottom-[calc(1rem+env(safe-area-inset-bottom))] right-4 z-20 size-14 rounded-full p-0 shadow-lg md:hidden" aria-label="Ajouter du matériel">
            <x-icone nom="plus" classe="size-6" />
        </a>
    @endif
@endauth

<main class="mx-auto min-w-0 max-w-6xl px-4 py-5">
    @if (session('statut'))
        <div class="carte flex items-center gap-2 border-ok bg-ok-doux text-ok" role="status"><x-icone nom="ok" /> {{ session('statut') }}</div>
    @endif

    {{ $slot }}
</main>
</body>
</html>
