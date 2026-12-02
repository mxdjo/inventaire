@props(['titre' => null, 'title' => null])
@php
    $titrePage = $titre ?? $title;
    $moi = auth()->user();
    /*
     * Navigation principale : une entrée par grande section, sans doublon.
     * Les pages liées au matériel (ajout, affectations, codes, corbeille) sont
     * des onglets de la section « Matériel » (voir components/onglets-materiel).
     * Chaque entrée : [libellé, icône, motifs de routes qui la rendent active].
     */
    $liens = [];
    if ($moi && ! $moi->doit_changer_mot_de_passe) {
        $liens = $moi->estAdmin()
            ? [
                'accueil' => ['Accueil', 'accueil', ['accueil']],
                'materiels.index' => ['Matériel', 'boite', ['materiels.*', 'affectations.*', 'nomenclature', 'centres.*', 'emplacements.*']],
                'inventaires.index' => ['Inventaires', 'presse', ['inventaires.*']],
                'transferts.index' => ['Transferts', 'echange', ['transferts.*']],
                'journal.index' => ['Journal', 'journal', ['journal.*']],
                'utilisateurs.index' => ['Utilisateurs', 'utilisateurs', ['utilisateurs.*']],
            ]
            : [
                'accueil' => ['Accueil', 'accueil', ['accueil']],
                'mon-materiel' => ['Mon matériel', 'boite', ['mon-materiel', 'materiels.show']],
                'transferts.index' => ['Transferts', 'echange', ['transferts.*']],
                'journal.index' => ['Journal', 'journal', ['journal.*']],
            ];
        if (! $moi->estAdmin() && $moi->peutGererMembres()) {
            $liens['membres.index'] = ['Mes membres', 'utilisateurs', ['membres.*']];
        }
        $liens = array_filter($liens, fn ($l, $route) => Route::has($route), ARRAY_FILTER_USE_BOTH);
    }
    $actif = fn (array $motifs) => request()->routeIs(...$motifs);
    $centre = $moi?->estAdmin() ? \App\Support\CentreDeTravail::actuel() : null;
    $logo = is_file(public_path('images/logo.png')) ? 'images/logo.png' : null;
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1b76b8">
    <title>{{ $titrePage ? $titrePage.' · ' : '' }}Gestion du patrimoine ECK</title>
    @if (is_file(public_path('images/favicon.png')))
        <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
        <link rel="apple-touch-icon" href="{{ asset('images/logo.png') }}">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen pb-[env(safe-area-inset-bottom)]">
@auth
    <header class="sticky top-0 z-30 border-b-2 border-accent bg-carte/95 pt-[env(safe-area-inset-top)] backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center gap-3 px-4 py-2.5">
            {{-- Menu repliable (téléphone) --}}
            @if ($liens)
                <details class="group relative md:hidden">
                    <summary class="flex cursor-pointer list-none flex-col items-center rounded-lg px-1.5 py-1 text-discret hover:bg-doux [&::-webkit-details-marker]:hidden" aria-label="Menu">
                        <x-icone nom="menu" class="group-open:hidden" />
                        <x-icone nom="croix" class="hidden group-open:block" />
                        <span class="text-[10px] font-medium leading-tight">Menu</span>
                    </summary>
                    <nav class="absolute left-0 top-full mt-2 w-64 rounded-xl border border-bordure bg-carte p-2 shadow-lg" aria-label="Navigation principale">
                        @foreach ($liens as $route => [$libelle, $icone, $motifs])
                            <a href="{{ route($route) }}" @class(['flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium', 'bg-doux text-primaire' => $actif($motifs), 'hover:bg-doux' => ! $actif($motifs)])>
                                <x-icone :nom="$icone" /> {{ $libelle }}
                            </a>
                        @endforeach
                    </nav>
                </details>
            @endif

            <a href="{{ route('accueil') }}" class="flex min-w-0 items-center gap-2.5">
                @if ($logo)
                    <img src="{{ asset($logo) }}" alt="ECK" class="size-9 flex-none object-contain">
                @else
                    <span class="flex size-9 flex-none items-center justify-center rounded-lg bg-primaire text-sm font-bold text-sur-primaire">ECK</span>
                @endif
                <span class="truncate font-semibold leading-tight"><span class="hidden sm:inline">Gestion du </span><span class="sm:hidden">P</span><span class="hidden sm:inline">p</span>atrimoine</span>
            </a>

            <div class="ml-auto flex min-w-0 items-center gap-1.5">
                @if ($moi->estAdmin() && ! $moi->doit_changer_mot_de_passe)
                    <a class="flex min-w-0 flex-col items-center rounded-lg px-1.5 py-1 text-primaire hover:bg-doux sm:btn sm:max-w-64 sm:flex-row sm:px-3.5" href="{{ route('centre.choix', ['retour' => '/'.ltrim(request()->path(), '/')]) }}" title="Centre de travail : {{ $centre?->nom ?? 'aucun' }} (changer)" aria-label="Centre de travail : {{ $centre?->nom ?? 'aucun' }}. Changer">
                        <x-icone nom="lieu" classe="size-5 flex-none sm:size-4" />
                        <span class="text-[10px] font-medium leading-tight sm:hidden">{{ $centre?->code_court ?? 'Centre' }}</span>
                        <span class="hidden truncate text-texte sm:inline">{{ $centre?->nom ?? 'Choisir un centre' }}</span>
                    </a>
                @endif

                {{-- Menu du compte --}}
                <details class="relative">
                    <summary class="flex cursor-pointer list-none flex-col items-center gap-0.5 rounded-lg px-1.5 py-1 text-discret hover:bg-doux sm:flex-row sm:gap-2 [&::-webkit-details-marker]:hidden" aria-label="Mon compte">
                        <span class="flex size-7 items-center justify-center rounded-full bg-or-doux text-sm font-semibold text-or-texte sm:size-8">{{ mb_strtoupper(mb_substr($moi->name, 0, 1)) }}</span>
                        <span class="text-[10px] font-medium leading-tight sm:hidden">Compte</span>
                        <span class="hidden max-w-36 truncate text-sm font-medium lg:inline">{{ $moi->name }}</span>
                    </summary>
                    <div class="absolute right-0 top-full mt-2 w-64 rounded-xl border border-bordure bg-carte p-2 shadow-lg">
                        <div class="px-3 py-2">
                            <div class="font-semibold">{{ $moi->name }}</div>
                            <div class="discret">{{ $moi->role->libelle() }}</div>
                        </div>
                        <hr class="my-1 border-bordure">
                        @unless ($moi->doit_changer_mot_de_passe)
                            @if ($moi->estAdmin() && Route::has('mon-materiel'))
                                <a href="{{ route('mon-materiel') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm hover:bg-doux"><x-icone nom="utilisateur" /> Mon matériel</a>
                            @endif
                            <a href="{{ route('mot-de-passe.edit') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm hover:bg-doux"><x-icone nom="cle" /> Mot de passe</a>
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
                @foreach ($liens as $route => [$libelle, $icone, $motifs])
                    <a href="{{ route($route) }}" @class([
                        'flex flex-none items-center gap-2 border-b-[3px] px-3 py-2.5 text-sm font-medium transition',
                        'border-accent text-primaire' => $actif($motifs),
                        'border-transparent text-discret hover:text-texte' => ! $actif($motifs),
                    ]) @if ($actif($motifs)) aria-current="page" @endif>
                        <x-icone :nom="$icone" classe="size-4" /> {{ $libelle }}
                    </a>
                @endforeach
            </nav>
        @endif
    </header>
@endauth

<main class="mx-auto min-w-0 max-w-6xl px-4 py-5">
    @if (session('statut'))
        <div class="carte flex items-center gap-2 border-ok bg-ok-doux text-ok" role="status"><x-icone nom="ok" /> {{ session('statut') }}</div>
    @endif

    {{ $slot }}
</main>
</body>
</html>
