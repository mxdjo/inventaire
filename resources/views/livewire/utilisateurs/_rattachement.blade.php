{{-- Options de rattachement selon la fonction : coordinations, centres, ou les deux (membre). --}}
@php($quoi = \App\Enums\Fonction::from($fonctionChoisie)->rattachement())
<option value="">— {{ $quoi === 'centre' ? 'Centre' : ($quoi === 'coordination' ? 'Coordination' : 'Coordination ou centre') }} —</option>
@if ($quoi !== 'centre')
    <optgroup label="Coordinations">
        @foreach ($coordinations as $c) <option value="co:{{ $c->id }}" @selected($valeur === 'co:'.$c->id)>{{ $c->nom }}</option> @endforeach
    </optgroup>
@endif
@if ($quoi !== 'coordination')
    <optgroup label="Centres">
        @foreach ($centres as $c) <option value="ce:{{ $c->id }}" @selected($valeur === 'ce:'.$c->id)>{{ $c->nom }}</option> @endforeach
    </optgroup>
@endif
