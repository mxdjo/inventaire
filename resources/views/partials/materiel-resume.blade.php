{{-- Résumé d'un article : photo, désignation, centre, type, responsable, état. --}}
<div class="flex gap-3">
    @if ($m->photo_path)
        <img src="{{ route('materiels.photo', [$m, 'vignette' => 1]) }}" alt="" loading="lazy" class="size-20 flex-none rounded-lg object-cover">
    @else
        <div class="flex size-20 flex-none items-center justify-center rounded-lg bg-doux text-3xl" aria-hidden="true">📦</div>
    @endif
    <div class="min-w-0 flex-1">
        <a class="font-semibold underline-offset-2 hover:underline" href="{{ route('materiels.show', $m) }}">{{ $m->designation }}</a> × {{ $m->quantite }}
        @if ($m->code) <span class="puce font-mono">{{ $m->code }}</span> @endif
        <div class="mt-1">
            <span class="puce">{{ $m->centre->nom }}</span>
            <span class="puce">{{ $m->type->libelle() }}</span>
            @if ($m->responsable) <span class="puce">👤 {{ $m->responsable->name }}</span> @endif
            <x-etat :etat="$m->etat" />
        </div>
        <div class="discret">
            {{ $m->nom_emplacement ?: '—' }}
            @if ($m->date_acquisition) · Acquis le {{ $m->date_acquisition->format('d/m/Y') }} @endif
        </div>
        @if ($m->observations) <div class="discret">{{ $m->observations }}</div> @endif
    </div>
</div>
