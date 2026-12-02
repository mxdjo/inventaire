<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/**
 * Photos du matériel : ré-encodées côté serveur en JPEG (ce qui supprime
 * les métadonnées EXIF, dont la position GPS), en deux tailles, sur le
 * disque privé. Elles ne sont servies que par une route qui vérifie les droits.
 */
class Photos
{
    public const DISQUE = 'local';

    public const TAILLE_MAX = 1280;

    public const TAILLE_VIGNETTE = 320;

    /** @return string Chemin de la photo principale (la vignette est à côté). */
    public function enregistrer(UploadedFile $fichier): string
    {
        $images = new ImageManager(new Driver);
        $nom = (string) Str::uuid();
        $chemin = "materiels/{$nom}.jpg";

        $image = $images->read($fichier->getRealPath());
        $image->scaleDown(self::TAILLE_MAX, self::TAILLE_MAX);
        Storage::disk(self::DISQUE)->put($chemin, $image->toJpeg(80)->toString());

        $image->scaleDown(self::TAILLE_VIGNETTE, self::TAILLE_VIGNETTE);
        Storage::disk(self::DISQUE)->put($this->vignette($chemin), $image->toJpeg(75)->toString());

        return $chemin;
    }

    public function vignette(string $chemin): string
    {
        return preg_replace('#^materiels/#', 'materiels/vignettes/', $chemin);
    }

    /** Copie une photo (et sa vignette) pour une nouvelle ligne, ex. après une scission de lot. */
    public function copier(?string $chemin): ?string
    {
        if (! $chemin || ! Storage::disk(self::DISQUE)->exists($chemin)) {
            return null;
        }
        $copie = 'materiels/'.Str::uuid().'.jpg';
        Storage::disk(self::DISQUE)->copy($chemin, $copie);
        if (Storage::disk(self::DISQUE)->exists($this->vignette($chemin))) {
            Storage::disk(self::DISQUE)->copy($this->vignette($chemin), $this->vignette($copie));
        }

        return $copie;
    }

    public function supprimer(?string $chemin): void
    {
        if ($chemin) {
            Storage::disk(self::DISQUE)->delete([$chemin, $this->vignette($chemin)]);
        }
    }
}
