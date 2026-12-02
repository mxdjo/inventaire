<div class="flex gap-3 border-t border-bordure py-2.5 first:border-0">
    <span @class(['mt-0.5 flex size-7 flex-none items-center justify-center rounded-full', 'bg-ko-doux text-ko' => $l->alerte, 'bg-doux text-primaire' => ! $l->alerte])>
        <x-icone :nom="$l->alerte ? 'alerte' : 'journal'" classe="size-4" />
    </span>
    <div class="min-w-0 flex-1 text-sm">
        <p>
            <b>{{ $l->action }}</b>
            @if ($afficherArticle ?? false)
                · {{ $l->materiel_designation ?? '(système)' }} @if ($l->materiel_code) <span class="font-mono text-xs text-discret">{{ $l->materiel_code }}</span> @endif
                @if ($l->centre_nom) <span class="puce">{{ $l->centre_nom }}</span> @endif
            @endif
        </p>
        @if ($l->detail) <p class="text-discret">{{ $l->detail }}</p> @endif
        <p class="text-xs text-discret">
            {{ $l->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }} · par {{ $l->acteur_nom }}
            @if ($l->responsable_nom) · responsable : {{ $l->responsable_nom }} @endif
        </p>
    </div>
</div>
