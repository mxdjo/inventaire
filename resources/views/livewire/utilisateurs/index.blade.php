<div>
    @include('partials.messages')

    @if ($provisoire)
        <div class="carte border-primaire">
            <h2 class="mb-2 font-semibold">Mot de passe provisoire de {{ $provisoirePour }}</h2>
            <p class="font-mono text-xl tracking-wider select-all">{{ $provisoire }}</p>
            <p class="discret mt-2">Transmettez-le à la personne : il ne sera plus affiché. Elle devra le changer à sa première connexion.</p>
            <p class="mt-2"><button class="btn" wire:click="masquerProvisoire">J’ai noté le mot de passe</button></p>
        </div>
    @endif

    <div class="carte">
        <h2 class="mb-2 text-lg font-semibold">Nouvel utilisateur</h2>
        <form wire:submit="creer">
            <div class="grid gap-x-3 sm:grid-cols-3">
                <div>
                    <label for="name">Nom complet</label>
                    <input id="name" wire:model="name" required>
                    @error('name') <div class="erreur">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label for="identifiant">Identifiant</label>
                    <input id="identifiant" wire:model="identifiant" autocapitalize="none" required>
                    @error('identifiant') <div class="erreur">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label for="role">Rôle</label>
                    <select id="role" wire:model="role">
                        @foreach ($roles as $r)
                            <option value="{{ $r->value }}">{{ $r->libelle() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <p class="discret mt-2">Un mot de passe provisoire sera généré et affiché une seule fois.</p>
            <p class="mt-3"><button class="btn-primaire" type="submit">Créer l’utilisateur</button></p>
        </form>
    </div>

    <div class="carte">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-lg font-semibold">Utilisateurs ({{ $utilisateurs->count() }})</h2>
            <label class="m-0 flex items-center gap-2"><input type="checkbox" wire:model.live="voirSupprimes"> Afficher les comptes supprimés</label>
        </div>

        @foreach ($utilisateurs as $u)
            <div class="flex flex-wrap items-center gap-2 border-t border-bordure py-3" wire:key="u{{ $u->id }}">
                <div class="min-w-48 flex-1">
                    <b>{{ $u->name }}</b>
                    <span class="discret">{{ $u->identifiant }}</span>
                    @if ($u->trashed()) <span class="puce text-ko">supprimé</span>
                    @elseif (! $u->actif) <span class="puce text-ko">désactivé</span>
                    @elseif ($u->doit_changer_mot_de_passe) <span class="puce">mot de passe provisoire</span>
                    @endif
                    <div class="discret">
                        Dernière connexion : {{ $u->derniere_connexion_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? 'jamais' }}
                    </div>
                </div>

                @unless ($u->trashed())
                    @if ($u->id !== auth()->id())
                        <select class="w-auto!" wire:change="changerRole({{ $u->id }}, $event.target.value)" aria-label="Rôle de {{ $u->name }}">
                            @foreach ($roles as $r)
                                <option value="{{ $r->value }}" @selected($u->role === $r)>{{ $r->libelle() }}</option>
                            @endforeach
                        </select>
                    @else
                        <span class="puce">{{ $u->role->libelle() }} (vous)</span>
                    @endif

                    @if ($aConfirmer === 'mdp'.$u->id)
                        <button class="btn-primaire" wire:click="reinitialiser({{ $u->id }})">Confirmer la réinitialisation</button>
                        <button class="btn" wire:click="annulerConfirmation">Annuler</button>
                    @else
                        <button class="btn" wire:click="demanderConfirmation('mdp{{ $u->id }}')">Réinitialiser le mot de passe</button>
                    @endif

                    @if ($u->id !== auth()->id())
                        @if ($u->actif)
                            <button class="btn" wire:click="desactiver({{ $u->id }})">Désactiver</button>
                        @else
                            <button class="btn" wire:click="reactiver({{ $u->id }})">Réactiver</button>
                        @endif

                        @if ($aConfirmer === 'sup'.$u->id)
                            <button class="btn-danger" wire:click="supprimer({{ $u->id }})">Confirmer la suppression ?</button>
                            <button class="btn" wire:click="annulerConfirmation">Annuler</button>
                        @else
                            <button class="btn-danger" wire:click="demanderConfirmation('sup{{ $u->id }}')">Supprimer</button>
                        @endif
                    @endif
                @endunless
            </div>
        @endforeach
    </div>
</div>
