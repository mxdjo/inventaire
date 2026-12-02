<div>
    <x-onglets-materiel actif="codes.generer" />

    @include('partials.messages')

    <div class="carte">
        <h2 class="mb-1 text-lg font-semibold">Codes des articles</h2>
        <p class="discret">
            Format actuel (provisoire, en attendant le format définitif) : <span class="font-mono">{{ $motif }}</span>
            @if ($exemple) · exemple : <span class="font-mono">{{ $exemple }}</span> @endif.
            Chaque code est unique et attribué une seule fois.
        </p>

        <label for="c-centre">Centre</label>
        <select id="c-centre" wire:model.live="centre">
            <option value="">Tous les centres</option>
            @foreach ($centres as $c) <option value="{{ $c->id }}">{{ $c->nom }}</option> @endforeach
        </select>

        <p class="mt-2">
            Articles sans code :
            <b>{{ $centre === '' ? $manquants->sum() : ($manquants[(int) $centre] ?? 0) }}</b>
        </p>

        <p class="mt-3 flex flex-wrap gap-2">
            @if ($aConfirmer === 'generer')
                <button class="btn-primaire" wire:click="generer" wire:loading.attr="disabled">Confirmer la génération</button>
                <button class="btn" wire:click="annulerConfirmation">Annuler</button>
            @else
                <button class="btn-primaire" wire:click="demanderConfirmation('generer')">Générer les codes manquants</button>
            @endif
        </p>
    </div>
</div>
