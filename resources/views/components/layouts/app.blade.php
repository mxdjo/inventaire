@props(['titre' => null])
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $titre ? $titre.' · ' : '' }}Inventaire du matériel ECK</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="pt-[env(safe-area-inset-top)] pb-[env(safe-area-inset-bottom)]">
<div class="mx-auto max-w-5xl p-4">
    @auth
        <header class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <h1 class="text-xl font-semibold"><a href="{{ route('accueil') }}">Inventaire du matériel ECK</a></h1>
            <div class="flex flex-wrap items-center gap-2">
                <span class="discret">
                    {{ auth()->user()->name }}
                    ({{ auth()->user()->estAdmin() ? 'administrateur' : 'responsable' }})
                </span>
                @unless (auth()->user()->doit_changer_mot_de_passe)
                    <a class="btn" href="{{ route('mot-de-passe.edit') }}">Mot de passe</a>
                @endunless
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn" type="submit">Déconnexion</button>
                </form>
            </div>
        </header>
    @endauth

    @if (session('statut'))
        <div class="carte border-ok text-ok" role="status">{{ session('statut') }}</div>
    @endif

    {{ $slot }}
</div>
</body>
</html>
