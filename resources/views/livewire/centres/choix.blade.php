<div class="mx-auto max-w-lg">
    @include('partials.messages')

    <div class="carte">
        <h2 class="mb-2 text-lg font-semibold">Dans quel Centre ECK travaillez-vous ?</h2>
        <p class="discret">Vous ne le choisissez qu’une fois : tout ce que vous ajoutez sera enregistré dans ce centre. Pour en changer, utilisez le bouton en haut à droite.</p>

        <form wire:submit="choisir">
            <label for="centre">Centre ECK</label>
            <select id="centre" wire:model="centreId">
                <option value="">— Choisir —</option>
                @foreach ($centres as $c)
                    <option value="{{ $c->id }}">{{ $c->nom }}</option>
                @endforeach
            </select>
            @error('centreId') <div class="erreur">{{ $message }}</div> @enderror
            <p class="mt-3"><button class="btn-primaire" type="submit" @disabled($centres->isEmpty())>Valider</button></p>
        </form>
    </div>

    <div class="carte">
        <h2 class="mb-2 font-semibold">Ou ajouter un nouveau centre</h2>
        <form wire:submit="creer">
            <div class="grid gap-x-3 sm:grid-cols-[1fr_10rem]">
                <div>
                    <label for="nom">Nom du centre</label>
                    <input id="nom" wire:model="nom" placeholder="ex. Centre ECK de la Palmeraie">
                    @error('nom') <div class="erreur">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label for="code">Code court</label>
                    <input id="code" wire:model="codeCourt" maxlength="10" placeholder="ex. PALM" class="uppercase">
                    @error('code_court') <div class="erreur">{{ $message }}</div> @enderror
                </div>
            </div>
            <p class="discret mt-2">Le code court sert à construire les codes de matériel.</p>
            <p class="mt-3"><button class="btn" type="submit">Créer et choisir ce centre</button></p>
        </form>
    </div>
</div>
