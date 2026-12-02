<?php

namespace App\Http\Controllers;

use App\Models\Materiel;
use App\Services\Photos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Sert une photo du disque privé, après vérification des droits. */
class PhotoController extends Controller
{
    public function __invoke(Request $request, Materiel $materiel, Photos $photos): StreamedResponse
    {
        Gate::authorize('view', $materiel);
        abort_if($materiel->photo_path === null, 404);

        $chemin = $request->boolean('vignette') ? $photos->vignette($materiel->photo_path) : $materiel->photo_path;
        abort_unless(Storage::disk(Photos::DISQUE)->exists($chemin), 404);

        return Storage::disk(Photos::DISQUE)->response($chemin, null, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
