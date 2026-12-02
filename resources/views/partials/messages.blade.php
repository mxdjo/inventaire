@if ($info)
    <div class="carte border-ok text-ok" role="status">{{ $info }}</div>
@endif
@if ($erreur)
    <div class="carte border-ko text-ko" role="alert">{{ $erreur }}</div>
@endif
