<div>
    <x-onglets-materiel actif="centres.gestion" />

    <div class="mb-4">
        <h1 class="titre-page">Centres et emplacements</h1>
        <p class="discret">Chaque centre a ses emplacements (salles, bureaux, cour…). Le mobilier est toujours rattaché à l’un d’eux.</p>
    </div>

    @include('partials.messages')

    <div class="grid gap-4 lg:grid-cols-[1fr_1.4fr]">
        {{-- Liste des centres --}}
        <section class="carte mb-0">
            <div class="relative">
                <x-icone nom="recherche" classe="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-discret" />
                <input type="search" class="pl-9!" wire:model.live.debounce.300ms="q" placeholder="Rechercher un centre…" aria-label="Rechercher un centre">
            </div>
            <ul class="mt-3 max-h-[28rem] divide-y divide-bordure overflow-y-auto">
                @forelse ($centres as $c)
                    <li wire:key="c{{ $c->id }}">
                        <button type="button" wire:click="choisir({{ $c->id }})" @class(['flex w-full items-center justify-between gap-2 rounded-lg px-2 py-2 text-left text-sm', 'bg-doux text-primaire font-medium' => $centreId === $c->id, 'hover:bg-fond' => $centreId !== $c->id])>
                            <span class="min-w-0 truncate">{{ $c->nom }} <span class="font-mono text-xs text-discret">{{ $c->code_court }}</span></span>
                            <span class="flex-none text-xs text-discret">{{ $c->emplacements_count }} empl. · {{ $c->materiels_count }} art.</span>
                        </button>
                    </li>
                @empty
                    <li class="discret py-2">Aucun centre.</li>
                @endforelse
            </ul>

            <form class="mt-4 border-t border-bordure pt-3" wire:submit="creerCentre">
                <p class="titre-section">Nouveau centre</p>
                <div class="mt-2 grid grid-cols-[1fr_6rem] gap-2">
                    <input wire:model="nouveauCentre" placeholder="Centre ECK de …" aria-label="Nom du centre">
                    <input wire:model="nouveauCode" placeholder="CODE" maxlength="10" class="uppercase" aria-label="Code court">
                </div>
                @error('nom') <div class="erreur">{{ $message }}</div> @enderror
                @error('code_court') <div class="erreur">{{ $message }}</div> @enderror
                <button class="btn mt-2" type="submit"><x-icone nom="plus" classe="size-4" /> Créer le centre</button>
            </form>
        </section>

        {{-- Détail du centre choisi --}}
        <section class="carte mb-0">
            @if ($centre)
                <form wire:submit="modifierCentre">
                    <div class="grid grid-cols-[1fr_7rem] gap-x-2">
                        <div>
                            <label for="nom-centre" class="mt-0">Nom du centre</label>
                            <input id="nom-centre" wire:model="nomCentre">
                        </div>
                        <div>
                            <label for="code-centre" class="mt-0">Code court</label>
                            <input id="code-centre" wire:model="codeCentre" maxlength="10" class="uppercase">
                        </div>
                    </div>
                    @error('nom') <div class="erreur">{{ $message }}</div> @enderror
                    @error('code_court') <div class="erreur">{{ $message }}</div> @enderror
                    <p class="discret mt-1">Le code court sert aux codes des articles attribués ensuite ; les codes existants ne changent pas.</p>
                    <p class="mt-2 flex flex-wrap gap-2">
                        <button class="btn" type="submit">Enregistrer</button>
                        <a class="btn-primaire" href="{{ route('centres.show', $centre) }}"><x-icone nom="boite" classe="size-4" /> Voir tout le matériel du centre</a>
                    </p>
                </form>

                <h2 class="titre-section mt-5">Emplacements ({{ $emplacements->count() }})</h2>
                <form class="mt-2 flex gap-2" wire:submit="ajouterEmplacement">
                    <input wire:model="nouvelEmplacement" placeholder="ex. Salle de réunion RESA" aria-label="Nouvel emplacement">
                    <button class="btn-primaire flex-none" type="submit"><x-icone nom="plus" classe="size-4" /> Ajouter</button>
                </form>
                @if (! $emplacementEnEdition) @error('nom') <div class="erreur">{{ $message }}</div> @enderror @endif

                <ul class="mt-3 divide-y divide-bordure text-sm">
                    @forelse ($emplacements as $e)
                        <li class="flex items-center gap-2 py-2" wire:key="e{{ $e->id }}">
                            @if ($emplacementEnEdition === $e->id)
                                <form class="flex flex-1 gap-2" wire:submit="renommerEmplacement">
                                    <input wire:model="nomEmplacement" aria-label="Nouveau nom">
                                    <button class="btn-primaire flex-none" type="submit">OK</button>
                                    <button class="btn flex-none" type="button" wire:click="$set('emplacementEnEdition', null)">Annuler</button>
                                </form>
                            @else
                                <x-icone nom="lieu" classe="size-4 flex-none text-discret" />
                                <a class="flex-1 hover:text-primaire hover:underline" href="{{ route('emplacements.show', $e) }}">{{ $e->nom }}</a>
                                <span class="font-mono text-xs text-discret">{{ $e->code }}</span>
                                <span class="text-xs text-discret">{{ $e->materiels_count }} article(s)</span>
                                <button type="button" class="btn-discret" wire:click="editerEmplacement({{ $e->id }})" aria-label="Renommer {{ $e->nom }}"><x-icone nom="crayon" classe="size-4" /></button>
                            @endif
                        </li>
                    @empty
                        <li class="discret py-2">Aucun emplacement pour ce centre. Ajoutez-en ci-dessus.</li>
                    @endforelse
                </ul>
            @else
                <div class="py-10 text-center">
                    <x-icone nom="lieu" classe="mx-auto size-10 text-discret" />
                    <p class="discret mt-2">Choisissez un centre à gauche pour voir et gérer ses emplacements.</p>
                </div>
            @endif
        </section>
    </div>
</div>
