<x-layouts.app titre="Connexion">
    <div class="carte mx-auto mt-10 max-w-sm">
        <h2 class="mb-3 text-lg font-semibold">Connexion</h2>

        <form method="POST" action="{{ route('login') }}">
            @csrf
            <label for="identifiant">Identifiant</label>
            <input id="identifiant" name="identifiant" value="{{ old('identifiant') }}"
                   autocapitalize="none" autocomplete="username" required autofocus>

            <label for="password">Mot de passe</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>

            <label class="flex items-center gap-2">
                <input type="checkbox" name="remember" value="1"> Rester connecté sur cet appareil
            </label>

            @if ($errors->any())
                <div class="erreur" role="alert">{{ $errors->first() }}</div>
            @endif

            <p class="mt-4"><button class="btn-primaire w-full" type="submit">Se connecter</button></p>
        </form>
        <p class="discret mt-3">Mot de passe oublié ? Demandez à un administrateur de le réinitialiser.</p>
    </div>
</x-layouts.app>
