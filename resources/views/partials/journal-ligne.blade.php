<div class="border-t border-bordure py-2">
    @if ($l->alerte) <span class="puce text-ko">⚠ À surveiller</span> @endif
    <b>{{ $l->action }}</b>
    @if ($afficherArticle ?? false)
        · {{ $l->materiel_designation ?? '(système)' }} @if ($l->materiel_code) ({{ $l->materiel_code }}) @endif
        @if ($l->centre_nom) <span class="puce">{{ $l->centre_nom }}</span> @endif
    @endif
    @if ($l->detail) <div class="discret">{{ $l->detail }}</div> @endif
    <div class="discret">
        {{ $l->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }} · par {{ $l->acteur_nom }}
        @if ($l->responsable_nom) · responsable : {{ $l->responsable_nom }} @endif
    </div>
</div>
