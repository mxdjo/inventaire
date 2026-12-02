@props(['libelle', 'valeur', 'icone', 'lien' => null, 'ton' => 'neutre', 'detail' => null])
{{-- Tuile de chiffre clé : libellé complet (jamais tronqué) et courte explication. --}}
@php
    $couleurs = [
        'neutre' => 'bg-doux text-primaire',
        'ko' => 'bg-ko-doux text-ko',
        'warn' => 'bg-warn-doux text-warn',
        'ok' => 'bg-ok-doux text-ok',
    ][$ton];
    $balise = $lien ? 'a' : 'div';
@endphp
<{{ $balise }} @if ($lien) href="{{ $lien }}" @endif class="carte mb-0 flex h-full flex-col gap-2 sm:flex-row sm:items-center sm:gap-3 {{ $lien ? 'transition hover:border-primaire hover:shadow-sm' : '' }}">
    <span class="flex items-center gap-2 sm:contents">
        <span class="flex size-10 flex-none items-center justify-center rounded-xl {{ $couleurs }} sm:size-11"><x-icone :nom="$icone" /></span>
        <span class="text-2xl font-semibold tabular-nums leading-none sm:hidden">{{ $valeur }}</span>
    </span>
    <span class="min-w-0">
        <span class="hidden text-2xl font-semibold tabular-nums leading-none sm:block">{{ $valeur }}</span>
        <span class="block text-sm font-medium leading-snug text-texte sm:mt-1">{{ $libelle }}</span>
        @if ($detail) <span class="mt-0.5 block text-xs leading-snug text-discret">{{ $detail }}</span> @endif
    </span>
</{{ $balise }}>
