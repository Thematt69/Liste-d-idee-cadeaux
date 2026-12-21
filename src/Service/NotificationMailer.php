<?php

namespace App\Service;

use Closure;

final class NotificationMailer
{
    public function __construct(private Closure $send, private Closure $escape)
    {
    }

    public function passwordReset(string $email, string $token): bool
    {
        $link = 'https://family.matthieudevilliers.fr/pages/reset-password/?reset=' . urlencode($token);
        $content = '<p>Vous avez demandé à réinitialiser votre mot de passe.</p><p><a href="' . ($this->escape)($link)
            . '">Réinitialiser le mot de passe</a></p><p>Ce lien expire dans 30 minutes et ne peut être utilisé qu’une seule fois.</p>';
        return ($this->send)($email, "Mot de passe oublié - Listes d'idées cadeau", $content, false);
    }

    public function reservation(string $email, string $name, string $listLink, bool $deleted): bool
    {
        $title = $deleted ? "Suppression d'une idée réservée" : "Annulation de votre réservation d'idée";
        $content = '<p>L’idée « ' . ($this->escape)($name)
            . ($deleted ? ' » que vous aviez réservée a été supprimée par le propriétaire de la liste.'
                : ' » que vous aviez réservée a été achetée par le propriétaire. Votre réservation est donc annulée.')
            . '</p><p><a href="https://family.matthieudevilliers.fr/pages/idees/?liste='
            . rawurlencode($listLink) . '">Consulter la liste</a></p>';
        return ($this->send)($email, $title . " - Listes d'idées cadeau", $content, false);
    }

    public function administrative(string $email, string $title, string $message): bool
    {
        $content = '<html><body><h3>' . htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '</h3><br><p>Bonjour,</p><p>' . nl2br(htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'))
            . '</p><br><p>L\'équipe de Listes d\'idées cadeaux</p></body></html>';
        return ($this->send)($email, "Nouvelle notification - Listes d'idées cadeau", $content, true);
    }
}
