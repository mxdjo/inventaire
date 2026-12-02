<?php

use App\Actions\Affectations;
use App\Actions\Materiels;
use App\Actions\Transferts;
use App\Enums\StatutTransfert;
use App\Exceptions\RegleMetierException;
use App\Livewire\MonMateriel\Index as MonMateriel;
use App\Livewire\Transferts\Index;
use App\Models\Affectation;
use App\Models\Journal;
use App\Models\Materiel;
use App\Models\Transfert;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Livewire\Livewire;

function transferts(): Transferts
{
    return app(Transferts::class);
}

beforeEach(function () {
    $this->admin = admin();
    $this->awa = responsable(['name' => 'Awa']);
    $this->koffi = responsable(['name' => 'Koffi']);
    $this->m = Materiel::factory()->pour($this->awa)->create(['designation' => 'Climatiseur']);
});

test('l’article reste à l’expéditeur jusqu’à l’acceptation', function () {
    $t = transferts()->demander($this->awa, $this->m, $this->koffi, 'Changement de salle');

    expect($t->statut)->toBe(StatutTransfert::EnAttente)
        ->and($this->m->fresh()->responsable_id)->toBe($this->awa->id);
    expect(Journal::where('action', 'Transfert demandé')->sole()->detail)->toBe('Awa → Koffi — Changement de salle');

    transferts()->accepter($this->koffi, $t);

    expect($t->fresh()->statut)->toBe(StatutTransfert::Accepte)
        ->and($this->m->fresh()->responsable_id)->toBe($this->koffi->id);
    $a = Affectation::where('transfert_id', $t->id)->sole();
    expect($a->origine)->toBe('transfert')->and($a->de_user_id)->toBe($this->awa->id);
});

test('refus par le destinataire : l’article ne bouge pas', function () {
    $t = transferts()->demander($this->awa, $this->m, $this->koffi);
    transferts()->refuser($this->koffi, $t, 'Pas de place');

    expect($t->fresh()->statut)->toBe(StatutTransfert::Refuse)
        ->and($t->fresh()->commentaire_reponse)->toBe('Pas de place')
        ->and($this->m->fresh()->responsable_id)->toBe($this->awa->id);
});

test('seul le destinataire peut accepter ou refuser', function () {
    $t = transferts()->demander($this->awa, $this->m, $this->koffi);

    expect(fn () => transferts()->accepter($this->awa, $t))->toThrow(AuthorizationException::class)
        ->and(fn () => transferts()->accepter($this->admin, $t))->toThrow(AuthorizationException::class)
        ->and(fn () => transferts()->refuser(responsable(), $t))->toThrow(AuthorizationException::class);
});

test('l’expéditeur peut annuler tant que rien n’est accepté', function () {
    $t = transferts()->demander($this->awa, $this->m, $this->koffi);
    transferts()->annuler($this->awa, $t);
    expect($t->fresh()->statut)->toBe(StatutTransfert::Annule);

    $t2 = transferts()->demander($this->awa, $this->m, $this->koffi);
    transferts()->accepter($this->koffi, $t2);
    expect(fn () => transferts()->annuler($this->awa, $t2))->toThrow(RegleMetierException::class, 'déjà été traité');
});

test('le destinataire ne peut pas annuler', function () {
    transferts()->annuler($this->koffi, transferts()->demander($this->awa, $this->m, $this->koffi));
})->throws(AuthorizationException::class);

test('un seul transfert en attente par article', function () {
    transferts()->demander($this->awa, $this->m, $this->koffi);
    transferts()->demander($this->awa, $this->m, responsable());
})->throws(RegleMetierException::class, 'déjà en attente');

test('la base refuse elle aussi un second transfert en attente', function () {
    transferts()->demander($this->awa, $this->m, $this->koffi);
    Transfert::create([
        'materiel_id' => $this->m->id, 'expediteur_id' => $this->awa->id, 'destinataire_id' => $this->admin->id,
        'statut' => 'en_attente', 'demande_par' => $this->awa->id, 'demande_at' => now(),
    ]);
})->throws(UniqueConstraintViolationException::class);

test('un responsable ne peut pas transférer le matériel d’un autre', function () {
    transferts()->demander($this->koffi, $this->m, $this->koffi);
})->throws(AuthorizationException::class);

test('un administrateur peut demander le transfert de n’importe quel article', function () {
    $t = transferts()->demander($this->admin, $this->m, $this->koffi);
    expect($t->expediteur_id)->toBe($this->awa->id)->and($t->demande_par)->toBe($this->admin->id);
});

describe('invalidation automatique', function () {
    test('réaffectation par un administrateur : le transfert devient invalide', function () {
        $t = transferts()->demander($this->awa, $this->m, $this->koffi);
        app(Affectations::class)->affecter($this->admin, $this->m, responsable());

        expect($t->fresh()->statut)->toBe(StatutTransfert::Invalide)
            ->and($t->fresh()->raison_invalidite)->toContain('réaffecté');
        expect(fn () => transferts()->accepter($this->koffi, $t))->toThrow(RegleMetierException::class);
    });

    test('suppression de l’article : le transfert devient invalide', function () {
        $t = transferts()->demander($this->awa, $this->m, $this->koffi);
        app(Materiels::class)->supprimer($this->admin, $this->m);

        expect($t->fresh()->statut)->toBe(StatutTransfert::Invalide);
    });

    test('à l’acceptation, si l’article a changé de main sans passer par l’application', function () {
        $t = transferts()->demander($this->awa, $this->m, $this->koffi);
        // Changement direct en base (ex. restauration) : l'acceptation doit le détecter.
        Materiel::whereKey($this->m->id)->update(['responsable_id' => $this->admin->id]);

        expect(fn () => transferts()->accepter($this->koffi, $t))->toThrow(RegleMetierException::class, 'Transfert invalide');
        expect($t->fresh()->statut)->toBe(StatutTransfert::Invalide)
            ->and($this->m->fresh()->responsable_id)->toBe($this->admin->id)
            ->and(Journal::where('action', 'Transfert invalidé')->exists())->toBeTrue();
    });
});

test('écran Mon matériel : demande puis acceptation par le destinataire', function () {
    $this->actingAs($this->awa);
    Livewire::test(MonMateriel::class)
        ->call('ouvrirTransfert', $this->m->id)
        ->set('destinataireId', (string) $this->koffi->id)
        ->call('demanderTransfert', $this->m->id)
        ->assertSet('info', 'Transfert envoyé : en attente d’acceptation.')
        ->assertSee('Transfert en attente vers');

    $this->actingAs($this->koffi);
    $t = Transfert::sole();
    Livewire::test(MonMateriel::class)
        ->assertSee('Transferts à accepter (1)')
        ->call('accepterTransfert', $t->id)
        ->assertSee('Climatiseur');

    expect($this->m->fresh()->responsable_id)->toBe($this->koffi->id);
});

test('visibilité : un responsable ne voit que ses transferts ; l’admin voit et filtre tout', function () {
    transferts()->demander($this->awa, $this->m, $this->koffi);
    $autre = Materiel::factory()->pour($p = responsable())->create(['designation' => 'Groupe électrogène']);
    transferts()->demander($p, $autre, $this->admin);

    $this->actingAs($this->koffi);
    Livewire::test(Index::class)->assertSee('Climatiseur')->assertDontSee('Groupe électrogène');

    $this->actingAs($this->admin);
    Livewire::test(Index::class)->assertSee('Groupe électrogène')
        ->set('personne', (string) $this->koffi->id)->assertDontSee('Groupe électrogène')
        ->set('personne', '')->set('statut', 'accepte')->assertDontSee('Climatiseur');
});

test('export des transferts : périmètre et colonnes', function () {
    transferts()->demander($this->awa, $this->m, $this->koffi);
    transferts()->demander($p = responsable(), Materiel::factory()->pour($p)->create(['designation' => 'Matelas']), $this->admin);

    $lignes = lignesExcel($this->actingAs($this->koffi)->get(route('transferts.export', ['personne' => $p->id])));
    expect($lignes[0][0])->toBe('Date de la demande')
        ->and(array_column(array_slice($lignes, 1), 1))->toBe(['Climatiseur']);

    $reponse = $this->actingAs($this->admin)->get(route('transferts.export', ['statut' => 'en_attente']));
    expect(count(lignesExcel($reponse)))->toBe(3)
        ->and($reponse->headers->get('content-disposition'))->toContain('transferts-tous-en-attente-');
});
