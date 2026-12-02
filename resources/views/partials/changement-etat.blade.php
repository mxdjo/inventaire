{{-- Changement d'état avec étape de confirmation obligatoire. --}}
@can('changerEtat', $m)
    @php($bon = $m->etat === \App\Enums\Etat::Bon)
    @if ($aConfirmer === 'etat'.$m->id)
        <button class="btn-primaire" wire:click="changerEtat({{ $m->id }}, '{{ $m->etat->inverse()->value }}', '{{ $m->etat->value }}')">
            Confirmer : {{ $bon ? 'passer en « pas bon »' : 'passer en « bon état »' }}
        </button>
        <button class="btn" wire:click="annulerConfirmation">Annuler</button>
    @else
        <button class="btn" wire:click="demanderConfirmation('etat{{ $m->id }}')">
            <x-icone :nom="$bon ? 'alerte' : 'ok'" classe="size-4" /> {{ $bon ? 'Signaler : pas bon' : 'Marquer : bon état' }}
        </button>
    @endif
@endcan
