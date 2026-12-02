@php
    $estAdmin = auth()->user()->estAdmin();
    $tousCentres = $filtres['centre'] === '*';
    // En-tête de colonne triable.
    $entete = function (string $colonne, string $libelle) use ($tri) {
        $actif = $tri === $colonne;

        return '<button type="button" wire:click="trier(\''.$colonne.'\')" class="inline-flex items-center gap-1 font-medium hover:text-texte '.($actif ? 'text-primaire' : '').'">'
            .e($libelle).'<svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M8 9l4-4 4 4M16 15l-4 4-4-4"/></svg></button>';
    };
@endphp
<div>
    <x-onglets-materiel actif="materiels.index" />

    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="titre-page">Matériel</h1>
            <p class="discret">
                {{ $tousCentres ? 'Tous les centres' : ($centres->firstWhere('id', (int) $filtres['centre'])->nom ?? '') }}
                · {{ $materiels->total() }} article(s)
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($estAdmin)
                {{-- Choix du périmètre de l'export --}}
                <details class="relative">
                    <summary class="btn list-none cursor-pointer [&::-webkit-details-marker]:hidden"><x-icone nom="telecharger" classe="size-4" /> Exporter en Excel</summary>
                    <form method="GET" action="{{ route('materiels.export') }}" class="absolute right-0 z-20 mt-2 w-80 max-w-[calc(100vw-2rem)] rounded-xl border border-bordure bg-carte p-4 shadow-lg"
                          x-data="{ perimetre: '' }">
                        <p class="titre-section mb-2">Que voulez-vous exporter ?</p>
                        <label class="m-0 flex items-center gap-2 py-1 font-normal text-texte"><input type="radio" name="perimetre" value="" x-model="perimetre" checked> La liste affichée (filtres actuels)</label>
                        <label class="m-0 flex items-center gap-2 py-1 font-normal text-texte"><input type="radio" name="perimetre" value="tous" x-model="perimetre"> Tous les centres</label>
                        <label class="m-0 flex items-center gap-2 py-1 font-normal text-texte"><input type="radio" name="perimetre" value="centre" x-model="perimetre"> Un centre</label>
                        <select name="centre_id" class="mt-1 mb-2" x-show="perimetre === 'centre'" x-bind:disabled="perimetre !== 'centre'" aria-label="Centre à exporter">
                            @foreach ($centres as $c) <option value="{{ $c->id }}">{{ $c->nom }}</option> @endforeach
                        </select>
                        <label class="m-0 flex items-center gap-2 py-1 font-normal text-texte"><input type="radio" name="perimetre" value="responsable" x-model="perimetre"> Un responsable</label>
                        <select name="responsable_id" class="mt-1 mb-2" x-show="perimetre === 'responsable'" x-bind:disabled="perimetre !== 'responsable'" aria-label="Responsable à exporter">
                            @foreach ($responsables as $u) <option value="{{ $u->id }}">{{ $u->name }}{{ $u->coordination ? ' · '.$u->coordination->nom : '' }}</option> @endforeach
                        </select>
                        {{-- Filtres de la liste, utilisés pour « la liste affichée » --}}
                        @foreach (array_filter($filtres) as $cle => $valeur)
                            <input type="hidden" name="{{ $cle }}" value="{{ $valeur }}" x-bind:disabled="perimetre !== ''">
                        @endforeach
                        <button class="btn-primaire mt-3 w-full" type="submit"><x-icone nom="telecharger" classe="size-4" /> Télécharger</button>
                    </form>
                </details>
            @else
                <a class="btn" href="{{ route('materiels.export') }}"><x-icone nom="telecharger" classe="size-4" /> Exporter en Excel</a>
            @endif
        </div>
    </div>

    {{-- Filtres --}}
    <div class="carte">
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-[2fr_1.2fr_1fr_1fr_1.3fr]">
            <div class="relative col-span-2 lg:col-span-1">
                <label for="f-q" class="sr-only">Recherche</label>
                <x-icone nom="recherche" classe="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-discret" />
                <input id="f-q" type="search" class="pl-9!" wire:model.live.debounce.400ms="q" placeholder="Désignation, code, emplacement, responsable…">
            </div>
            @if ($estAdmin)
                <div>
                    <label for="f-centre" class="sr-only">Centre</label>
                    <select id="f-centre" wire:model.live="centre">
                        <option value="">Mon centre ({{ $centreDeTravail?->nom ?? 'non choisi' }})</option>
                        <option value="*">Tous les centres</option>
                        @foreach ($centres as $c) <option value="{{ $c->id }}">{{ $c->nom }}</option> @endforeach
                    </select>
                </div>
            @endif
            <div>
                <label for="f-type" class="sr-only">Type</label>
                <select id="f-type" wire:model.live="type">
                    <option value="">Tous les types</option>
                    @foreach ($types as $t) <option value="{{ $t->value }}">{{ $t->libelle() }}</option> @endforeach
                </select>
            </div>
            <div>
                <label for="f-etat" class="sr-only">État</label>
                <select id="f-etat" wire:model.live="etat">
                    <option value="">Tous les états</option>
                    <option value="a_traiter">À traiter (abîmé, en panne, hors service, à vérifier)</option>
                    @foreach ($etats as $e) <option value="{{ $e->value }}">{{ $e->libelle() }}</option> @endforeach
                </select>
            </div>
            @if ($estAdmin)
                <div class="col-span-2 lg:col-span-1">
                    <label for="f-resp" class="sr-only">Responsable</label>
                    <select id="f-resp" wire:model.live="responsable">
                        <option value="">Tous les responsables</option>
                        @foreach ($responsables as $u) <option value="{{ $u->id }}">{{ $u->name }}{{ $u->coordination ? ' · '.$u->coordination->nom : '' }}</option> @endforeach
                    </select>
                </div>
            @endif
        </div>
        <div class="mt-3 flex flex-wrap items-center gap-4">
            @if ($estAdmin)
                <label class="m-0 flex items-center gap-2 font-normal text-texte"><input type="checkbox" wire:model.live="sansResponsable"> Non affectés seulement</label>
            @endif
            @if ($filtresActifs)
                <button type="button" class="btn-discret" wire:click="effacerFiltres"><x-icone nom="croix" classe="size-4" /> Effacer les filtres</button>
            @endif
            <span class="discret ml-auto" wire:loading>Chargement…</span>
        </div>
    </div>

    @if ($materiels->isEmpty())
        <div class="carte py-10 text-center">
            <x-icone nom="boite" classe="mx-auto size-10 text-discret" />
            <p class="mt-2 font-medium">Aucun article pour ces critères</p>
            @if ($filtresActifs)
                <button type="button" class="btn mt-3" wire:click="effacerFiltres">Effacer les filtres</button>
            @elseif ($estAdmin)
                <a class="btn-primaire mt-3" href="{{ route('materiels.create') }}"><x-icone nom="plus" classe="size-4" /> Ajouter du matériel</a>
            @endif
        </div>
    @else
        {{-- Ordinateur : tableau --}}
        <div class="carte hidden overflow-hidden p-0 md:block">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-fond text-left text-discret">
                        <tr class="border-b border-bordure">
                            <th class="w-14 px-4 py-2.5"><span class="sr-only">Photo</span></th>
                            <th class="px-3 py-2.5">{!! $entete('designation', 'Désignation') !!}</th>
                            <th class="px-3 py-2.5">{!! $entete('code', 'Code') !!}</th>
                            @if ($tousCentres) <th class="px-3 py-2.5 font-medium">Centre</th> @endif
                            <th class="px-3 py-2.5">{!! $entete('emplacement', 'Emplacement') !!}</th>
                            <th class="px-3 py-2.5">{!! $entete('responsable', 'Responsable') !!}</th>
                            <th class="px-3 py-2.5 text-right font-medium">Qté</th>
                            <th class="px-4 py-2.5 font-medium">État</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($materiels as $m)
                            <tr class="border-b border-bordure last:border-0 hover:bg-fond" wire:key="t{{ $m->id }}">
                                <td class="px-4 py-2">
                                    @if ($m->photo_path)
                                        <img src="{{ route('materiels.photo', [$m, 'vignette' => 1]) }}" alt="" loading="lazy" class="size-10 rounded-md object-cover">
                                    @else
                                        <span class="flex size-10 items-center justify-center rounded-md bg-doux text-discret"><x-icone nom="photo" classe="size-4" /></span>
                                    @endif
                                </td>
                                <td class="px-3 py-2">
                                    <a class="font-medium hover:text-primaire hover:underline" href="{{ route('materiels.show', $m) }}">{{ $m->designation }}</a>
                                    <div class="text-xs text-discret">{{ $m->type->libelle() }}</div>
                                </td>
                                <td class="px-3 py-2 font-mono text-xs">{{ $m->code ?? '—' }}</td>
                                @if ($tousCentres) <td class="px-3 py-2">{{ $m->centre->nom }}</td> @endif
                                <td class="px-3 py-2">{{ $m->nom_emplacement ?: '—' }}</td>
                                <td class="px-3 py-2">{!! $m->responsable ? e($m->responsable->name) : '<span class="badge-warn">Non affecté</span>' !!}</td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ $m->quantite }}</td>
                                <td class="px-4 py-2"><x-etat :etat="$m->etat" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Téléphone : cartes --}}
        <div class="md:hidden">
            @foreach ($materiels as $m)
                <a href="{{ route('materiels.show', $m) }}" class="carte flex gap-3 transition active:bg-doux" wire:key="c{{ $m->id }}">
                    @if ($m->photo_path)
                        <img src="{{ route('materiels.photo', [$m, 'vignette' => 1]) }}" alt="" loading="lazy" class="size-16 flex-none rounded-lg object-cover">
                    @else
                        <span class="flex size-16 flex-none items-center justify-center rounded-lg bg-doux text-discret"><x-icone nom="photo" /></span>
                    @endif
                    <span class="min-w-0 flex-1">
                        <span class="flex items-start justify-between gap-2">
                            <span class="font-medium">{{ $m->designation }} <span class="text-discret">× {{ $m->quantite }}</span></span>
                            <x-etat :etat="$m->etat" class="mr-0 flex-none" />
                        </span>
                        <span class="discret block truncate">{{ $m->nom_emplacement ?: '—' }}@if ($tousCentres) · {{ $m->centre->nom }}@endif</span>
                        <span class="mt-1 block text-xs">
                            @if ($m->code) <span class="puce font-mono">{{ $m->code }}</span> @endif
                            @if ($m->responsable) <span class="text-discret">{{ $m->responsable->name }}</span> @else <span class="badge-warn">Non affecté</span> @endif
                        </span>
                    </span>
                </a>
            @endforeach
        </div>

        <div class="mt-3">{{ $materiels->links() }}</div>
    @endif

    @if ($estAdmin)
        <a href="{{ route('materiels.create') }}" class="btn-primaire fixed bottom-[calc(1rem+env(safe-area-inset-bottom))] right-4 z-20 size-14 rounded-full p-0 shadow-lg md:hidden" aria-label="Ajouter du matériel">
            <x-icone nom="plus" classe="size-6" />
        </a>
    @endif
</div>
