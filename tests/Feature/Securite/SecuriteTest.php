<?php

use App\Livewire\Materiels\Creer;
use App\Models\Centre;
use App\Models\Materiel;
use App\Support\CentreDeTravail;
use Illuminate\Http\UploadedFile;

test('en-têtes de sécurité et CSP à nonce sur les pages', function () {
    $reponse = $this->get('/login');

    $reponse->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    $csp = $reponse->headers->get('Content-Security-Policy');
    expect($csp)->toContain("default-src 'self'")
        ->toContain("frame-ancestors 'none'")
        ->toMatch("/script-src 'self' 'nonce-[A-Za-z0-9]+'/");
});

test('les exports sont limités à 30 par minute', function () {
    $this->actingAs($admin = admin());
    foreach (range(1, 30) as $i) {
        $this->get(route('journal.export'))->assertOk();
    }
    $this->get(route('journal.export'))->assertStatus(429);
});

test('téléversement : seuls les fichiers image sont acceptés', function () {
    $this->actingAs(admin());
    CentreDeTravail::definir(Centre::factory()->create());

    Livewire\Livewire::test(Creer::class)
        ->set('photos', [UploadedFile::fake()->create('virus.php', 10, 'application/x-php')])
        ->assertHasErrors('photos.0');
});

test('eck:restaurer refuse d’écraser la base en service sans --ecraser', function () {
    $archive = tempnam(sys_get_temp_dir(), 'z');
    $this->artisan('eck:restaurer', ['archive' => $archive])
        ->expectsOutputToContain('Ajoutez --ecraser')
        ->assertFailed();
});

test('eck:restaurer signale une archive introuvable', function () {
    $this->artisan('eck:restaurer', ['archive' => '/nexiste/pas.zip', '--base' => 'x'])->assertFailed();
});

test('un responsable ne peut obtenir aucun export du matériel d’un autre', function () {
    $awa = responsable();
    Materiel::factory()->pour(responsable())->create(['designation' => 'Secret']);

    foreach ([route('materiels.export', ['centre' => '*']), route('journal.export'), route('transferts.export')] as $url) {
        $lignes = lignesExcel($this->actingAs($awa)->get($url));
        expect(json_encode($lignes))->not->toContain('Secret');
    }
});
