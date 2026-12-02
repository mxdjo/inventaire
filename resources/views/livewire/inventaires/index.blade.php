<div>
    @include('partials.messages')

    <div class="carte">
        <h2 class="mb-1 text-lg font-semibold">Inventaires</h2>
        <p class="discret">
            Un inventaire est une campagne de vérification (par exemple chaque trimestre) : les responsables justifient leur matériel,
            l’équipe le contrôle article par article, puis l’inventaire est clôturé. À la clôture, il est figé : son contenu ne change plus,
            quelles que soient les modifications ultérieures.
        </p>

        @if ($enCours)
            <p class="mt-2">Un inventaire est en cours : <a class="font-semibold underline" href="{{ route('inventaires.show', $enCours) }}">{{ $enCours->nom }}</a>. Clôturez-le avant d’en ouvrir un nouveau.</p>
        @else
            <form wire:submit="ouvrir" class="mt-2">
                <h3 class="font-semibold">Ouvrir un nouvel inventaire</h3>
                <label for="i-nom">Nom</label>
                <input id="i-nom" wire:model="nom" required>
                @error('nom') <div class="erreur">{{ $message }}</div> @enderror
                <div class="grid gap-x-3 sm:grid-cols-2">
                    <div>
                        <label for="i-centre">Périmètre</label>
                        <select id="i-centre" wire:model="centre_id">
                            <option value="">Tous les centres</option>
                            @foreach ($centres as $c) <option value="{{ $c->id }}">{{ $c->nom }}</option> @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="i-ech">Échéance (facultatif)</label>
                        <input id="i-ech" type="date" wire:model="echeance" min="{{ now()->toDateString() }}">
                        @error('echeance') <div class="erreur">{{ $message }}</div> @enderror
                    </div>
                </div>
                <label class="flex items-center gap-2">
                    <input type="checkbox" wire:model="separation">
                    Séparation des tâches : l’administrateur qui a enregistré ou affecté un article ne peut pas le vérifier
                </label>
                <p class="mt-3"><button class="btn-primaire" type="submit">Ouvrir l’inventaire</button></p>
            </form>
        @endif
    </div>

    @forelse ($inventaires as $i)
        @php($s = $stats[$i->id])
        <div class="carte flex flex-wrap items-center gap-2" wire:key="i{{ $i->id }}">
            <div class="flex-1">
                <b>{{ $i->nom }}</b> <span class="puce">{{ $i->estOuvert() ? 'En cours' : 'Clôturé · figé' }}</span>
                <div class="discret">
                    {{ $i->perimetreLibelle() }}
                    @if ($i->echeance) · échéance {{ $i->echeance->format('d/m/Y') }} @endif
                    · ouvert le {{ $i->ouvert_at->timezone(config('app.timezone'))->format('d/m/Y') }}
                </div>
                <div class="discret">Vérifiés {{ $s['verifies'] }}/{{ $s['total'] }} · Justifiés {{ $s['justifies'] }}/{{ $s['total'] }}@if ($s['ecarts']) · {{ $s['ecarts'] }} écart(s) @endif</div>
            </div>
            <a class="btn" href="{{ route('inventaires.show', $i) }}">Voir</a>
        </div>
    @empty
        <div class="carte discret">Aucun inventaire pour l’instant.</div>
    @endforelse
</div>
