<div>
    <x-onglets-materiel actif="nomenclature" />

    <div class="mb-4">
        <h1 class="titre-page">Nomenclature des codes</h1>
        <p class="discret">
            Mobilier : <span class="font-mono">CATÉGORIE-SOUSCAT-CENTRE-SALLE-NNN</span> (ex. <span class="font-mono">MOB-CHA-PALM-SWZ-002</span>) ·
            Immobilier : <span class="font-mono">IMMO-CENTRE-NNN</span>.
            Le code est attribué à l’enregistrement et ne change plus, sauf si l’article change de centre.
        </p>
    </div>

    @include('partials.messages')

    <section class="carte">
        <h2 class="titre-section">Articles sans code</h2>
        <div class="mt-2 flex flex-wrap items-end gap-3">
            <div class="min-w-64 flex-1">
                <label for="n-centre" class="mt-0">Centre</label>
                <select id="n-centre" wire:model.live="centre">
                    <option value="">Tous les centres</option>
                    @foreach ($centres as $c) <option value="{{ $c->id }}">{{ $c->nom }}</option> @endforeach
                </select>
            </div>
            <p class="pb-2"><b>{{ $sansCode }}</b> article(s) sans code</p>
            @if ($aConfirmer === 'generer')
                <button class="btn-primaire" wire:click="generer" wire:loading.attr="disabled">Confirmer la génération</button>
                <button class="btn" wire:click="annulerConfirmation">Annuler</button>
            @else
                <button class="btn-primaire" wire:click="demanderConfirmation('generer')" @disabled($sansCode === 0)>Générer les codes manquants</button>
            @endif
        </div>
    </section>

    <div class="grid gap-4 lg:grid-cols-[1fr_1.5fr]">
        <section class="carte mb-0">
            <h2 class="titre-section">Catégories ({{ $categories->count() }})</h2>
            <form class="mt-2 grid grid-cols-[1fr_5rem_auto] gap-2" wire:submit="creerCategorie">
                <input wire:model.live.debounce.300ms="nomCategorie" placeholder="Nouvelle catégorie" aria-label="Nom de la catégorie">
                <input wire:model="codeCategorie" maxlength="3" class="font-mono uppercase" placeholder="ABC" aria-label="Code">
                <button class="btn" type="submit">Ajouter</button>
            </form>
            @error('nom') <div class="erreur">{{ $message }}</div> @enderror
            @error('code') <div class="erreur">{{ $message }}</div> @enderror
            <ul class="mt-3 divide-y divide-bordure text-sm">
                @foreach ($categories as $c)
                    <li class="flex items-center gap-3 py-1.5"><span class="puce w-12 justify-center font-mono">{{ $c->code }}</span><span class="flex-1">{{ $c->nom }}</span><span class="text-xs text-discret">{{ $c->materiels_count }} art.</span></li>
                @endforeach
            </ul>
        </section>

        <section class="carte mb-0">
            <h2 class="titre-section">Sous-catégories : types d’articles ({{ $sousCategories->count() }})</h2>
            <form class="mt-2 grid gap-2 sm:grid-cols-[1fr_5rem_1fr_auto]" wire:submit="creerSousCategorie">
                <input wire:model.live.debounce.300ms="nomSousCategorie" placeholder="Nouveau type (ex. Projecteur)" aria-label="Nom de la sous-catégorie">
                <input wire:model="codeSousCategorie" maxlength="3" class="font-mono uppercase" placeholder="ABC" aria-label="Code">
                <select wire:model="categorieSuggeree" aria-label="Catégorie suggérée">
                    <option value="">Catégorie suggérée…</option>
                    @foreach ($categories as $c) <option value="{{ $c->id }}">{{ $c->code }} · {{ $c->nom }}</option> @endforeach
                </select>
                <button class="btn" type="submit">Ajouter</button>
            </form>
            <p class="discret mt-1">Un code validé ne change plus et n’est jamais réutilisé : vérifiez-le avant d’ajouter.</p>
            <input type="search" class="mt-3" wire:model.live.debounce.300ms="filtre" placeholder="Filtrer les sous-catégories…" aria-label="Filtrer">
            <div class="mt-2 max-h-[28rem] overflow-y-auto">
                <table class="w-full text-sm">
                    <tbody>
                        @foreach ($sousCategories as $s)
                            <tr class="border-b border-bordure last:border-0">
                                <td class="w-14 py-1.5"><span class="puce font-mono">{{ $s->code }}</span></td>
                                <td class="py-1.5">{{ $s->nom }}</td>
                                <td class="py-1.5 text-discret">{{ $s->categorie?->code ?? '—' }}</td>
                                <td class="py-1.5 text-right text-xs text-discret">{{ $utilisations[$s->id] ?? 0 }} art.</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
