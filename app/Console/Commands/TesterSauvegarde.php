<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use ZipArchive;

/**
 * Teste la procédure de restauration de bout en bout :
 * sauvegarde → restauration dans une base temporaire → comparaison des
 * nombres de lignes avec la base en service → suppression de la base temporaire.
 */
class TesterSauvegarde extends Command
{
    protected $signature = 'eck:tester-sauvegarde {--sans-nouvelle-sauvegarde : Teste la dernière archive existante}';

    protected $description = 'Vérifie qu’une sauvegarde se restaure correctement (base temporaire)';

    public function handle(): int
    {
        if (! $this->option('sans-nouvelle-sauvegarde')) {
            $this->info('Sauvegarde…');
            if (Artisan::call('backup:run') !== 0) {
                $this->error('La sauvegarde a échoué.');
                Log::critical('Test de restauration : la sauvegarde a échoué.');

                return self::FAILURE;
            }
        }

        $disque = Storage::disk('sauvegardes');
        $archive = collect($disque->allFiles())->filter(fn ($f) => str_ends_with($f, '.zip'))->sort()->last();
        if (! $archive) {
            $this->error('Aucune archive trouvée.');

            return self::FAILURE;
        }
        $chemin = $disque->path($archive);
        $this->info("Archive testée : {$archive}");

        $base = config('database.connections.pgsql.database').'_verif_restauration';
        $code = Artisan::call('eck:restaurer', ['archive' => $chemin, '--base' => $base, '--sans-photos' => true, '--force' => true]);
        if ($code !== 0) {
            $this->error('Restauration en échec : '.Artisan::output());
            Log::critical('Test de restauration en ÉCHEC.', ['archive' => $archive]);

            return self::FAILURE;
        }

        $ecarts = [];
        foreach (['users', 'centres', 'materiels', 'affectations', 'transferts', 'inventaires', 'inventaire_lignes', 'journal'] as $table) {
            $source = DB::table($table)->count();
            $restaure = (int) trim($this->psql($base, "SELECT count(*) FROM {$table}"));
            $this->line(sprintf('  %-18s source %6d · restauré %6d', $table, $source, $restaure));
            // La base en service a pu recevoir de nouvelles lignes depuis la sauvegarde.
            if ($restaure > $source || ($table !== 'journal' && $restaure < $source && ! $this->option('sans-nouvelle-sauvegarde'))) {
                $ecarts[] = $table;
            }
        }

        $photos = $this->compterPhotos($chemin);
        $this->line("  photos dans l’archive : {$photos}");

        $this->psql('postgres', "DROP DATABASE IF EXISTS {$base}");

        if ($ecarts) {
            $this->error('Différences sur : '.implode(', ', $ecarts));
            Log::critical('Test de restauration : différences.', ['tables' => $ecarts]);

            return self::FAILURE;
        }

        $this->info('Test de restauration réussi.');
        Log::info('Test de restauration réussi.', ['archive' => $archive]);

        return self::SUCCESS;
    }

    private function compterPhotos(string $chemin): int
    {
        $zip = new ZipArchive;
        $zip->open($chemin);
        $n = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            if (str_ends_with((string) $zip->getNameIndex($i), '.jpg')) {
                $n++;
            }
        }
        $zip->close();

        return $n;
    }

    private function psql(string $base, string $sql): string
    {
        $c = config('database.connections.pgsql_owner');
        $process = new Process(
            ['psql', '-h', $c['host'], '-p', (string) $c['port'], '-U', $c['username'], '-d', $base, '-tAc', $sql],
            null,
            ['PGPASSWORD' => $c['password']],
        );
        $process->mustRun();

        return $process->getOutput();
    }
}
