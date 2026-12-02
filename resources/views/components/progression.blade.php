@props(['libelle', 'fait', 'total'])
@php($pct = $total > 0 ? (int) round($fait * 100 / $total) : 0)
<div>
    <div class="flex justify-between text-sm"><span>{{ $libelle }}</span><span class="tabular-nums text-discret">{{ $fait }}/{{ $total }} · {{ $pct }} %</span></div>
    <div class="mt-1 h-2 overflow-hidden rounded-full bg-doux" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ $libelle }}">
        <div class="h-full rounded-full bg-primaire" style="width: {{ $pct }}%"></div>
    </div>
</div>
