<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Process\Process;
use ZipArchive;

/**
 * Restaure une sauvegarde (base + photos) produite par « backup:run ».
 *
 * Par défaut, la base est restaurée dans une NOUVELLE base (--base=…), sans
 * toucher à la base en service. Écraser la base en service demande --ecraser
 * et une confirmation ; mettez l'application en maintenance avant.
 */
class Restaurer extends Command
{
    protected $signature = 'eck:restaurer
        {archive : Chemin de l’archive .zip}
        {--base= : Base cible (créée si elle n’existe pas). Par défaut : la base de l’application}
        {--ecraser : Autorise l’écrasement de la base en service}
        {--sans-photos : Ne restaure que la base}
        {--force : Ne pas demander de confirmation}';

    protected $description = 'Restaure une sauvegarde (base de données et photos)';

    public function handle(): int
    {
        $archive = (string) $this->argument('archive');
        if (! is_file($archive)) {
            $this->error("Archive introuvable : {$archive}");

            return self::FAILURE;
        }

        $owner = config('database.connections.pgsql_owner');
        $baseEnService = config('database.connections.pgsql.database');
        $cible = (string) ($this->option('base') ?: $baseEnService);
        $ecraseLaProduction = $cible === $baseEnService;

        if ($ecraseLaProduction && ! $this->option('ecraser')) {
            $this->error("La base cible est la base en service ({$cible}). Ajoutez --ecraser pour confirmer, ou choisissez --base=autre_base.");

            return self::FAILURE;
        }
        if ($ecraseLaProduction && ! $this->option('force')
            && ! $this->confirm("Le contenu actuel de « {$cible} » sera REMPLACÉ. Continuer ?")) {
            return self::FAILURE;
        }

        $dossier = storage_path('app/restauration-'.now()->format('YmdHis'));
        try {
            $this->extraire($archive, $dossier);

            $dump = collect(File::glob("{$dossier}/db-dumps/*.sql"))->first()
                ?? throw new RuntimeException('Aucun fichier SQL dans l’archive.');

            $this->info("Restauration de la base dans « {$cible} »…");
            $this->preparerBase($owner, $cible);
            $this->psql($owner, $cible, ['-v', 'ON_ERROR_STOP=1', '-q', '-f', $dump]);

            if (! $this->option('sans-photos')) {
                $this->restaurerPhotos($dossier, $ecraseLaProduction);
            }

            $this->table(['Table', 'Lignes'], $this->compter($owner, $cible));
            $this->info('Restauration terminée.');

            return self::SUCCESS;
        } finally {
            File::deleteDirectory($dossier);
        }
    }

    private function extraire(string $archive, string $dossier): void
    {
        $zip = new ZipArchive;
        if ($zip->open($archive) !== true) {
            throw new RuntimeException('Impossible d’ouvrir l’archive.');
        }
        if ($motDePasse = config('backup.backup.password')) {
            $zip->setPassword($motDePasse);
        }
        if (! $zip->extractTo($dossier)) {
            throw new RuntimeException('Extraction impossible (mot de passe BACKUP_ARCHIVE_PASSWORD incorrect ?).');
        }
        $zip->close();
    }

    /** Crée la base si besoin, sinon vide son schéma. */
    private function preparerBase(array $owner, string $base): void
    {
        $existe = trim($this->psql($owner, 'postgres', ['-tAc', 'SELECT 1 FROM pg_database WHERE datname = '.$this->litteral($base)]));
        if ($existe === '1') {
            $this->psql($owner, $base, ['-v', 'ON_ERROR_STOP=1', '-q', '-c', 'DROP SCHEMA public CASCADE; CREATE SCHEMA public;']);
        } else {
            $this->psql($owner, 'postgres', ['-v', 'ON_ERROR_STOP=1', '-q', '-c', 'CREATE DATABASE '.$this->identifiant($base)]);
        }
    }

    private function restaurerPhotos(string $dossier, bool $versLaProduction): void
    {
        $source = collect(File::directories($dossier))
            ->map(fn ($d) => $this->chercherPhotos($d))->filter()->first();
        if (! $source) {
            $this->warn('Aucune photo dans l’archive.');

            return;
        }
        $destination = $versLaProduction
            ? storage_path('app/private/materiels')
            : storage_path('app/restauration-photos-'.now()->format('YmdHis'));
        File::copyDirectory($source, $destination);
        $this->info('Photos restaurées dans '.$destination);
    }

    private function chercherPhotos(string $racine): ?string
    {
        foreach (File::allDirectories($racine) as $d) {
            if (str_ends_with($d, 'storage/app/private/materiels')) {
                return $d;
            }
        }

        return null;
    }

    /** @return array<int, array{0: string, 1: int}> */
    private function compter(array $owner, string $base): array
    {
        $tables = ['users', 'centres', 'materiels', 'affectations', 'transferts', 'inventaires', 'inventaire_lignes', 'journal'];

        return array_map(fn ($t) => [$t, (int) trim($this->psql($owner, $base, ['-tAc', "SELECT count(*) FROM {$t}"]))], $tables);
    }

    /** @param  array<int, string>  $arguments */
    private function psql(array $owner, string $base, array $arguments): string
    {
        $process = new Process(
            ['psql', '-h', $owner['host'], '-p', (string) $owner['port'], '-U', $owner['username'], '-d', $base, ...$arguments],
            null,
            ['PGPASSWORD' => $owner['password']],
            null,
            3600,
        );
        $process->mustRun();

        return $process->getOutput();
    }

    private function identifiant(string $nom): string
    {
        if (! preg_match('/^[a-z_][a-z0-9_]*$/', $nom)) {
            throw new RuntimeException("Nom de base invalide : {$nom}");
        }

        return $nom;
    }

    private function litteral(string $valeur): string
    {
        return "'".str_replace("'", "''", $valeur)."'";
    }
}
