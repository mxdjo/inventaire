{{-- Transfert d'un article : demande, ou suivi de la demande en attente. --}}
@can('transferer', $m)
    @php($enAttente = $transfertsEnAttente[$m->id] ?? null)
    @if ($enAttente)
        <div class="discret w-full">
            ⏳ Transfert en attente vers <b>{{ $enAttente->destinataire->name }}</b> depuis le {{ $enAttente->demande_at->timezone(config('app.timezone'))->format('d/m/Y') }}.
            L’article reste sous la responsabilité de {{ $m->responsable?->name ?? 'son responsable' }} jusqu’à l’acceptation.
        </div>
        @can('annuler', $enAttente)
            <button class="btn" wire:click="annulerTransfert({{ $enAttente->id }})">Annuler le transfert</button>
        @endcan
    @elseif ($m->responsable_id)
        @if ($transfertPour === $m->id)
            <form class="flex w-full flex-wrap gap-2" wire:submit="demanderTransfert({{ $m->id }})">
                <select class="sm:w-60!" wire:model="destinataireId" aria-label="Destinataire">
                    <option value="">Transférer à…</option>
                    @foreach ($destinataires->where('id', '!=', $m->responsable_id) as $u)
                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                    @endforeach
                </select>
                <input class="flex-1" wire:model="motifTransfert" placeholder="Motif (facultatif)" aria-label="Motif">
                <button class="btn-primaire" type="submit">Envoyer</button>
                <button class="btn" type="button" wire:click="fermerTransfert">Annuler</button>
                @error('destinataireId') <div class="erreur w-full">{{ $message }}</div> @enderror
            </form>
        @else
            <button class="btn" wire:click="ouvrirTransfert({{ $m->id }})"><x-icone nom="echange" classe="size-4" /> Transférer</button>
        @endif
    @endif
@endcan
