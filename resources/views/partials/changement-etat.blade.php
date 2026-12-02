{{-- Changement d'état : choix du nouvel état, puis confirmation obligatoire. --}}
@can('changerEtat', $m)
    @if ($aConfirmer === 'etat'.$m->id)
        <div class="flex w-full flex-wrap items-center gap-2 rounded-lg bg-doux p-2">
            <label for="etat-{{ $m->id }}" class="m-0 text-texte">Nouvel état :</label>
            <select id="etat-{{ $m->id }}" class="w-auto! flex-1" wire:model.live="nouvelEtat.{{ $m->id }}">
                <option value="">— Choisir —</option>
                @foreach (\App\Enums\Etat::choix() as $e)
                    @continue($e === $m->etat)
                    <option value="{{ $e->value }}">{{ $e->libelle() }}</option>
                @endforeach
            </select>
            @if (! empty($nouvelEtat[$m->id]))
                <button class="btn-primaire" wire:click="changerEtat({{ $m->id }}, '{{ $nouvelEtat[$m->id] }}', '{{ $m->etat->value }}')">
                    Confirmer : {{ mb_strtolower($m->etat->libelle()) }} → {{ mb_strtolower(\App\Enums\Etat::from($nouvelEtat[$m->id])->libelle()) }}
                </button>
            @endif
            <button class="btn" wire:click="annulerConfirmation">Annuler</button>
        </div>
    @else
        <button class="btn" wire:click="demanderConfirmation('etat{{ $m->id }}')">
            <x-icone nom="crayon" classe="size-4" /> Changer l’état
        </button>
    @endif
@endcan
