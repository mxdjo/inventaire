<div>
    <div class="mb-4">
        <h1 class="titre-page">Utilisateurs</h1>
        <p class="discret">Comptes des administrateurs et des membres des coordinations (responsable, adjoint ou membre : mêmes droits d’utilisateur).</p>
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

    <div class="grid gap-4 lg:grid-cols-[2fr_1fr]">
        <section class="carte mb-0">
            <h2 class="titre-section">Nouveau compte</h2>
            <form wire:submit="creer">
                <div class="grid gap-x-4 sm:grid-cols-2">
                    <div>
                        <label for="name">Nom complet</label>
                        <input id="name" wire:model="name" required>
                        @error('name') <div class="erreur">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label for="identifiant">Identifiant de connexion</label>
                        <input id="identifiant" wire:model="identifiant" autocapitalize="none" required>
                        @error('identifiant') <div class="erreur">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label for="role">Rôle</label>
                        <select id="role" wire:model.live="role">
                            @foreach ($roles as $r) <option value="{{ $r->value }}">{{ $r->libelle() }}</option> @endforeach
                        </select>
                    </div>
                    @if ($role === 'responsable')
                        <div>
                            <label for="coordination">Coordination</label>
                            <select id="coordination" wire:model="coordination_id">
                                <option value="">— Choisir —</option>
                                @foreach ($coordinations as $c) <option value="{{ $c->id }}">{{ $c->nom }}</option> @endforeach
                            </select>
                            @error('coordination_id') <div class="erreur">{{ $message }}</div> @enderror
                            @if ($coordinations->isEmpty()) <p class="discret mt-1">Créez d’abord une coordination (à droite).</p> @endif
                        </div>
                        <div>
                            <label for="fonction">Fonction dans la coordination</label>
                            <select id="fonction" wire:model="fonction">
                                @foreach ($fonctions as $f) <option value="{{ $f->value }}">{{ $f->libelle() }}</option> @endforeach
                            </select>
                            @error('fonction') <div class="erreur">{{ $message }}</div> @enderror
                        </div>
                    @endif
                </div>
                <p class="discret mt-3">Un mot de passe provisoire sera généré et affiché une seule fois.</p>
                <p class="mt-3"><button class="btn-primaire" type="submit"><x-icone nom="plus" classe="size-4" /> Créer le compte</button></p>
            </form>
        </section>

        <section class="carte mb-0">
            <h2 class="titre-section">Coordinations</h2>
            <form class="mt-3 flex gap-2" wire:submit="creerCoordination">
                <input wire:model="nouvelleCoordination" placeholder="Nouvelle coordination" aria-label="Nom de la nouvelle coordination">
                <button class="btn flex-none" type="submit">Ajouter</button>
            </form>
            @error('nom') <div class="erreur">{{ $message }}</div> @enderror
            <ul class="mt-3 divide-y divide-bordure text-sm">
                @forelse ($coordinations as $c)
                    <li class="flex justify-between py-2"><span>{{ $c->nom }}</span><span class="text-discret">{{ $c->utilisateurs_count }} compte(s)</span></li>
                @empty
                    <li class="discret py-2">Aucune coordination.</li>
                @endforelse
            </ul>
        </section>
    </div>

    <section class="carte mt-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="titre-section">Comptes ({{ $utilisateurs->count() }})</h2>
            <label class="m-0 flex items-center gap-2 font-normal text-texte"><input type="checkbox" wire:model.live="voirSupprimes"> Afficher les comptes supprimés</label>
        </div>

        @foreach ($utilisateurs as $u)
            <div class="flex flex-wrap items-center gap-2 border-t border-bordure py-3 first-of-type:mt-2" wire:key="u{{ $u->id }}">
                <div class="min-w-56 flex-1">
                    <b>{{ $u->name }}</b> <span class="discret">{{ $u->identifiant }}</span>
                    @if ($u->trashed()) <span class="badge-ko">supprimé</span>
                    @elseif (! $u->actif) <span class="badge-ko">désactivé</span>
                    @elseif ($u->doit_changer_mot_de_passe) <span class="badge-warn">mot de passe provisoire</span>
                    @endif
                    <div class="discret">
                        {{ $u->estAdmin() ? 'Administrateur' : ($u->rattachement() ?: 'Utilisateur sans coordination') }}
                        · dernière connexion : {{ $u->derniere_connexion_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? 'jamais' }}
                    </div>
                </div>

                @unless ($u->trashed())
                    @if ($u->id !== auth()->id())
                        <select class="w-auto!" wire:change="changerRole({{ $u->id }}, $event.target.value)" aria-label="Rôle de {{ $u->name }}">
                            @foreach ($roles as $r)
                                <option value="{{ $r->value }}" @selected($u->role === $r)>{{ $r->libelle() }}</option>
                            @endforeach
                        </select>
                        @unless ($u->estAdmin())
                            <select class="w-auto!" wire:change="changerCoordination({{ $u->id }}, $event.target.value)" aria-label="Coordination de {{ $u->name }}">
                                <option value="" @selected(! $u->coordination_id)>— Coordination —</option>
                                @foreach ($coordinations as $c)
                                    <option value="{{ $c->id }}" @selected($u->coordination_id === $c->id)>{{ $c->nom }}</option>
                                @endforeach
                            </select>
                            <select class="w-auto!" wire:change="changerFonction({{ $u->id }}, $event.target.value)" aria-label="Fonction de {{ $u->name }}">
                                @foreach ($fonctions as $f)
                                    <option value="{{ $f->value }}" @selected(($u->fonction ?? \App\Enums\FonctionCoordination::Membre) === $f)>{{ $f->libelle() }}</option>
                                @endforeach
                            </select>
                        @endunless
                    @else
                        <span class="puce">{{ $u->role->libelle() }} (vous)</span>
                    @endif

                    @if ($aConfirmer === 'mdp'.$u->id)
                        <button class="btn-primaire" wire:click="reinitialiser({{ $u->id }})">Confirmer la réinitialisation</button>
                        <button class="btn" wire:click="annulerConfirmation">Annuler</button>
                    @else
                        <button class="btn" wire:click="demanderConfirmation('mdp{{ $u->id }}')"><x-icone nom="cle" classe="size-4" /> Réinitialiser le mot de passe</button>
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
                            <button class="btn-danger" wire:click="demanderConfirmation('sup{{ $u->id }}')"><x-icone nom="corbeille" classe="size-4" /> Supprimer</button>
                        @endif
                    @endif
                @endunless
            </div>
        @endforeach
    </section>
</div>
