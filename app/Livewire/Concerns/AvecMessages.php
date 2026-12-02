<?php

namespace App\Livewire\Concerns;

use App\Exceptions\RegleMetierException;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Exécute une action métier et transforme ses refus en message affichable.
 * Les erreurs de validation remontent normalement au formulaire.
 */
trait AvecMessages
{
    public ?string $info = null;

    public ?string $erreur = null;

    /** Identifiant de l'action en attente de confirmation (« Confirmer ? »). */
    public ?string $aConfirmer = null;

    protected function tenter(callable $action, ?string $succes = null): mixed
    {
        $this->info = null;
        $this->erreur = null;
        $this->aConfirmer = null;

        try {
            $resultat = $action();
            $this->info = $succes;

            return $resultat;
        } catch (RegleMetierException $e) {
            $this->erreur = $e->getMessage();
        } catch (AuthorizationException) {
            $this->erreur = 'Action non autorisée.';
        }

        return null;
    }

    public function demanderConfirmation(string $cle): void
    {
        $this->aConfirmer = $cle;
    }

    public function annulerConfirmation(): void
    {
        $this->aConfirmer = null;
    }
}
