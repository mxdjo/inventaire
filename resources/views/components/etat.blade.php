@props(['etat'])
{{-- Badge d'état : vert si en service, orange si à vérifier, rouge si à traiter. --}}
@php
    $classe = match (true) {
        $etat->enService() => 'badge-ok',
        $etat === \App\Enums\Etat::AVerifier => 'badge-warn',
        default => 'badge-ko',
    };
@endphp
<span {{ $attributes->merge(['class' => $classe]) }}>
    <x-icone :nom="$etat->enService() ? 'ok' : 'alerte'" classe="size-3.5" /> {{ $etat->libelle() }}
</span>
