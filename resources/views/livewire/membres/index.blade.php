<div>
    <div class="mb-4">
        <h1 class="titre-page">Mes membres</h1>
        <p class="discret">
            Comptes des membres de {{ $moi->coordination->nom ?? $moi->centre->nom ?? 'votre rattachement' }}.
            Vous pouvez créer jusqu’à {{ \App\Models\User::MAX_MEMBRES }} comptes.
        </p>
    </div>

    @include('partials.messages')

    @if ($provisoire)
        <div class="carte border-primaire bg-doux">
            <h2 class="titre-section">Mot de passe provisoire de {{ $provisoirePour }}</h2>
            <p class="mt-2 select-all font-mono text-2xl tracking-wider">{{ $provisoire }}</p>
            <p class="discret mt-2">Transmettez-le à la personne : il ne sera plus affiché. Elle devra le changer à sa première connexion.</p>
            <p class="mt-3"><button class="btn" wire:click="masquerProvisoire"><x-icone nom="ok" classe="size-4" /> J’ai noté le mot de passe</button></p>
        </div>
    @endif

    <section class="carte">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="titre-section">Nouveau membre</h2>
            <span @class(['puce', 'badge-warn' => $restant === 0])>{{ $restant }} compte(s) restant(s) sur {{ \App\Models\User::MAX_MEMBRES }}</span>
        </div>
        @if ($restant > 0)
            <form wire:submit="creer" class="mt-1">
                <div class="grid gap-x-4 sm:grid-cols-2">
                    <div>
                        <label for="m-name">Nom complet</label>
                        <input id="m-name" wire:model="name" required>
                        @error('name') <div class="erreur">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label for="m-id">Identifiant de connexion</label>
                        <input id="m-id" wire:model="identifiant" autocapitalize="none" required>
                        @error('identifiant') <div class="erreur">{{ $message }}</div> @enderror
                    </div>
                </div>
                <p class="discret mt-2">Un mot de passe provisoire sera généré et affiché une seule fois.</p>
                <button class="btn-primaire mt-3" type="submit"><x-icone nom="plus" classe="size-4" /> Créer le compte</button>
            </form>
        @else
            <p class="discret mt-2">Limite atteinte. Supprimez un compte inutilisé pour en créer un autre.</p>
        @endif
    </section>

    <section class="carte">
        <h2 class="titre-section">Comptes créés ({{ $membres->count() }})</h2>
        @forelse ($membres as $u)
            <div class="flex flex-wrap items-center gap-2 border-t border-bordure py-3 first-of-type:mt-2" wire:key="m{{ $u->id }}">
                <div class="min-w-48 flex-1">
                    <b>{{ $u->name }}</b> <span class="discret">{{ $u->identifiant }}</span>
                    @if (! $u->actif) <span class="badge-ko">désactivé</span>
                    @elseif ($u->doit_changer_mot_de_passe) <span class="badge-warn">mot de passe provisoire</span>
                    @endif
                </div>
                @if ($aConfirmer === 'mdp'.$u->id)
                    <button class="btn-primaire" wire:click="reinitialiser({{ $u->id }})">Confirmer la réinitialisation</button>
                    <button class="btn" wire:click="annulerConfirmation">Annuler</button>
                @else
                    <button class="btn" wire:click="demanderConfirmation('mdp{{ $u->id }}')"><x-icone nom="cle" classe="size-4" /> Mot de passe</button>
                @endif
                @if ($u->actif)
                    <button class="btn" wire:click="desactiver({{ $u->id }})">Désactiver</button>
                @else
                    <button class="btn" wire:click="reactiver({{ $u->id }})">Réactiver</button>
                @endif
                @if ($aConfirmer === 'sup'.$u->id)
                    <button class="btn-danger" wire:click="supprimer({{ $u->id }})">Confirmer la suppression ?</button>
                    <button class="btn" wire:click="annulerConfirmation">Annuler</button>
                @else
                    <button class="btn-danger" wire:click="demanderConfirmation('sup{{ $u->id }}')"><x-icone nom="corbeille" classe="size-4" /> Supprimer</button>
                @endif
            </div>
        @empty
            <p class="discret mt-2">Aucun compte créé pour l’instant.</p>
        @endforelse
    </section>
</div>
