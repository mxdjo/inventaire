@props(['etat'])
{{-- Badge d'état d'un article. --}}
@if ($etat === \App\Enums\Etat::Bon)
    <span {{ $attributes->merge(['class' => 'badge-ok']) }}><x-icone nom="ok" classe="size-3.5" /> Bon état</span>
@else
    <span {{ $attributes->merge(['class' => 'badge-ko']) }}><x-icone nom="alerte" classe="size-3.5" /> Pas bon</span>
@endif
