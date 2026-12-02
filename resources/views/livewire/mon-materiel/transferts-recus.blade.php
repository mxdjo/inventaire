@if ($transfertsRecus->isNotEmpty())
    <div class="carte border-primaire">
        <h2 class="text-lg font-semibold">Transferts à accepter ({{ $transfertsRecus->count() }})</h2>
        @foreach ($transfertsRecus as $t)
            <div class="border-t border-bordure py-2" wire:key="tr{{ $t->id }}">
                <b>{{ $t->materiel->designation }}</b> × {{ $t->materiel->quantite }}
                @if ($t->materiel->code) <span class="puce font-mono">{{ $t->materiel->code }}</span> @endif
                <span class="puce">{{ $t->materiel->centre->nom }}</span>
                <div class="discret">
                    De {{ $t->expediteur->name }} · demandé le {{ $t->demande_at->timezone(config('app.timezone'))->format('d/m/Y') }}
                    @if ($t->demande_par !== $t->expediteur_id) par {{ $t->demandeur->name }} @endif
                    @if ($t->motif) · {{ $t->motif }} @endif
                </div>
                <div class="mt-1 flex flex-wrap gap-2">
                    <button class="btn-primaire" wire:click="accepterTransfert({{ $t->id }})">Accepter</button>
                    @if ($aConfirmer === 'refus'.$t->id)
                        <input class="flex-1" wire:model="commentaireRefus" placeholder="Raison du refus (facultatif)" aria-label="Raison du refus">
                        <button class="btn-danger" wire:click="refuserTransfert({{ $t->id }})">Confirmer le refus</button>
                        <button class="btn" wire:click="annulerConfirmation">Annuler</button>
                    @else
                        <button class="btn-danger" wire:click="demanderConfirmation('refus{{ $t->id }}')">Refuser</button>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@endif
