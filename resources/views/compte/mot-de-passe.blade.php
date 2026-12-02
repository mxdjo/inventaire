<x-layouts.app titre="Mot de passe">
    <div class="carte mx-auto max-w-md">
        <h2 class="mb-3 text-lg font-semibold">
            {{ auth()->user()->doit_changer_mot_de_passe ? 'Choisissez votre mot de passe' : 'Changer mon mot de passe' }}
        </h2>

        @if (auth()->user()->doit_changer_mot_de_passe)
            <p class="discret">
                Pour des raisons de sécurité, vous devez remplacer le mot de passe provisoire
                avant d’utiliser l’application.
            </p>
        @endif

        @if (session('status') === 'password-updated')
            <p class="text-ok" role="status">Mot de passe modifié.</p>
        @endif

        <form method="POST" action="{{ route('user-password.update') }}">
            @csrf
            @method('PUT')

            <label for="current_password">Mot de passe actuel</label>
            <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
            @error('current_password', 'updatePassword') <div class="erreur">{{ $message }}</div> @enderror

            <label for="password">Nouveau mot de passe (10 caractères minimum, lettres et chiffres)</label>
            <input id="password" name="password" type="password" autocomplete="new-password" required>
            @error('password', 'updatePassword') <div class="erreur">{{ $message }}</div> @enderror

            <label for="password_confirmation">Confirmez le nouveau mot de passe</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>

            <p class="mt-4 flex flex-wrap gap-2">
                <button class="btn-primaire" type="submit">Enregistrer</button>
                @unless (auth()->user()->doit_changer_mot_de_passe)
                    <a class="btn" href="{{ route('accueil') }}">Retour</a>
                @endunless
            </p>
        </form>
    </div>
</x-layouts.app>
