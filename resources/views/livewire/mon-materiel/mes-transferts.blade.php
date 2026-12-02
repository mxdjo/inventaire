@if ($mesTransferts->isNotEmpty())
    <details class="carte">
        <summary class="cursor-pointer font-semibold">Mes transferts ({{ $mesTransferts->count() }})</summary>
        @foreach ($mesTransferts as $t)
            <div class="discret border-t border-bordure py-1">
                {{ $t->materiel->designation }} : {{ $t->expediteur->name }} → {{ $t->destinataire->name }}
                · <b>{{ $t->statut->libelle() }}</b> · {{ $t->demande_at->timezone(config('app.timezone'))->format('d/m/Y') }}
                @if ($t->raison_invalidite) · {{ $t->raison_invalidite }} @endif
            </div>
        @endforeach
    </details>
@endif
