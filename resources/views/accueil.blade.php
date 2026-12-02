<x-layouts.app titre="Accueil">
    <div class="carte">
        <h2 class="mb-2 text-lg font-semibold">Bienvenue, {{ auth()->user()->name }}</h2>
        <p class="discret">
            Vous êtes connecté en tant que {{ mb_strtolower(auth()->user()->role->libelle()) }}.
            Les écrans de gestion du matériel arrivent dans les prochaines étapes.
        </p>
    </div>
</x-layouts.app>
