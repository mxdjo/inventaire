@if ($info)
    <div class="carte flex items-start gap-2 border-ok bg-ok-doux text-ok" role="status" wire:key="info-{{ md5($info) }}">
        <x-icone nom="ok" classe="mt-0.5 size-5 flex-none" /> <span>{{ $info }}</span>
    </div>
@endif
@if ($erreur)
    <div class="carte flex items-start gap-2 border-ko bg-ko-doux text-ko" role="alert">
        <x-icone nom="alerte" classe="mt-0.5 size-5 flex-none" /> <span>{{ $erreur }}</span>
    </div>
@endif
