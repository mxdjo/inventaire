@php($logo = collect(['images/logo.svg', 'images/logo.png'])->first(fn ($f) => is_file(public_path($f))))
<x-layouts.app titre="Connexion">
    <div class="mx-auto mt-6 max-w-sm sm:mt-16">
        <div class="mb-6 text-center">
            @if ($logo)
                <img src="{{ asset($logo) }}" alt="ECK" class="mx-auto h-16 w-auto">
            @else
                <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-primaire text-lg font-bold text-sur-primaire">ECK</span>
            @endif
            <h1 class="mt-4 text-xl font-semibold">Inventaire du matériel</h1>
            <p class="discret">Connectez-vous pour continuer</p>
        </div>

        <div class="carte p-6">
            <form method="POST" action="{{ route('login') }}">
                @csrf
                <label for="identifiant" class="mt-0">Identifiant</label>
                <input id="identifiant" name="identifiant" value="{{ old('identifiant') }}" autocapitalize="none" autocomplete="username" required autofocus>

                <label for="password">Mot de passe</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>

                <label class="mt-4 flex items-center gap-2 font-normal text-texte">
                    <input type="checkbox" name="remember" value="1"> Rester connecté sur cet appareil
                </label>

                @if ($errors->any())
                    <div class="mt-3 flex items-start gap-2 rounded-lg bg-ko-doux p-3 text-sm text-ko" role="alert"><x-icone nom="alerte" classe="mt-0.5 size-4 flex-none" /> {{ $errors->first() }}</div>
                @endif

                <button class="btn-primaire mt-5 w-full py-2.5" type="submit">Se connecter</button>
            </form>
        </div>
        <p class="discret mt-4 text-center">Mot de passe oublié ? Demandez à un administrateur de le réinitialiser.</p>
    </div>
</x-layouts.app>
