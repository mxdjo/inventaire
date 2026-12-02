@props(['libelle', 'valeur', 'icone', 'lien' => null, 'ton' => 'neutre', 'detail' => null])
{{-- Tuile de chiffre clé, cliquable si un lien est fourni. --}}
@php
    $couleurs = [
        'neutre' => 'bg-doux text-primaire',
        'ko' => 'bg-ko-doux text-ko',
        'warn' => 'bg-warn-doux text-warn',
        'ok' => 'bg-ok-doux text-ok',
    ][$ton];
    $balise = $lien ? 'a' : 'div';
@endphp
<{{ $balise }} @if ($lien) href="{{ $lien }}" @endif class="carte mb-0 flex items-center gap-3 {{ $lien ? 'transition hover:border-primaire hover:shadow-sm' : '' }}">
    <span class="flex size-11 flex-none items-center justify-center rounded-xl {{ $couleurs }}"><x-icone :nom="$icone" /></span>
    <span class="min-w-0">
        <span class="block text-2xl font-semibold tabular-nums leading-none">{{ $valeur }}</span>
        <span class="discret block truncate">{{ $libelle }}</span>
        @if ($detail) <span class="block text-xs text-discret">{{ $detail }}</span> @endif
    </span>
</{{ $balise }}>
