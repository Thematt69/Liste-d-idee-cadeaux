<?php

namespace App\Http;

use App\Security\ListPermissions;
use App\Support\Validation;

final class RequestValidation
{
    public static function isPost(array $server): bool
    {
        return ($server['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    public static function registration(array $post): bool
    {
        return self::accountDetails($post) && Validation::newPassword($post['MDP'] ?? null)
            && ($post['CGU'] ?? null) === 'on';
    }

    public static function profile(array $post): bool
    {
        $newPassword = $post['NewMDP'] ?? '';
        return self::accountDetails($post) && Validation::existingPassword($post['MDP'] ?? null)
            && ($newPassword === '' || Validation::newPassword($newPassword));
    }

    private static function accountDetails(array $post): bool
    {
        return Validation::email($post['Mail'] ?? null)
            && Validation::text($post['Prénom'] ?? null) && Validation::text($post['Nom'] ?? null);
    }

    public static function adminNotification(array $post): bool
    {
        $ids = $post['Comptes'] ?? null;
        if (!is_array($ids) || !$ids || !array_is_list($ids)
            || !Validation::storedText($post['Titre'] ?? null, false) || trim($post['Titre']) === ''
            || !Validation::message($post['Message'] ?? null)) {
            return false;
        }

        return $ids === ['tous'] || (array_filter($ids, [Validation::class, 'id']) === $ids
            && count(array_unique($ids)) === count($ids));
    }

    public static function reservation(array $post): bool
    {
        return Validation::id($post['AchatFrom'] ?? null) && !isset($post['acces_public'])
            && (!isset($post['reservation']) || $post['reservation'] === '1');
    }

    public static function ideaTarget(array $query, array $post, bool $writing): bool
    {
        if (!isset($query['idee'])) {
            return Validation::text($query['liste'] ?? null) && !isset($post['delete'])
                && in_array($post['save'] ?? '', ['', '0'], true);
        }

        return Validation::id($query['idee']) && !isset($query['liste'])
            && !(isset($post['delete'], $post['save']))
            && (!$writing || ($post['delete'] ?? $post['save'] ?? null) === $query['idee']);
    }

    public static function ideaFields(array $post): bool
    {
        $link = $post['Lien'] ?? '';
        return Validation::text($post['Nom'] ?? null) && Validation::storedText($post['Commentaire'] ?? null)
            && Validation::storedText($post['Prix'] ?? null) && Validation::storedText($link)
            && ($link === '' || Validation::httpUrl($link))
            && (!isset($post['Achat']) || $post['Achat'] === '1')
            && (!isset($post['AchatFrom']) || $post['AchatFrom'] === '1');
    }

    public static function isListCreation(array $query, array $post): bool
    {
        // Les anciens formulaires envoyaient « 0 » pour créer une liste.
        return !isset($query['liste']) && in_array($post['save'] ?? '', ['', '0'], true);
    }

    public static function listForm(array $query, array $post): bool
    {
        $actions = ['save', 'delete', 'share_delete', 'share', 'new_droit_auth_id', 'cancel'];
        if ((isset($query['liste']) && !Validation::text($query['liste']))
            || (isset($post['Nom']) && !isset($post['cancel']) && !isset($post['delete'])
                && !Validation::text($post['Nom']))
            || count(array_intersect(array_keys($post), $actions)) > 1
            || (isset($post['Nom']) && (isset($post['share']) || isset($post['share_delete']) || isset($post['new_droit_auth_id'])))) {
            return false;
        }

        return !isset($query['liste'], $post['Nom']) || isset($post['delete']) || isset($post['cancel'])
            || (isset($post['save']) && $post['save'] !== '');
    }

    public static function listRightsTarget(array $post): bool
    {
        foreach (['share_delete', 'new_droit_auth_id'] as $field) {
            if (isset($post[$field]) && !Validation::id($post[$field])) {
                return false;
            }
        }
        return true;
    }

    public static function matchesListId(array $post, string $listId): bool
    {
        foreach (['delete', 'save', 'share'] as $field) {
            if (isset($post[$field]) && (!is_scalar($post[$field]) || (string) $post[$field] !== $listId)) {
                return false;
            }
        }
        return true;
    }

    public static function listCreation(array $query, array $post): bool
    {
        $coOwner = $post['Co-propriétaire'] ?? null;
        return Validation::visibility($post['Partage'] ?? null)
            && ($coOwner !== null ? Validation::email($coOwner) : ($query['type'] ?? null) !== 'duo');
    }

    public static function listSharing(array $post): bool
    {
        return (!isset($post['share']) || Validation::email($post['share_email'] ?? null))
            && (!isset($post['new_droit_auth_id']) || ListPermissions::canShareAs($post['new_droit'] ?? null));
    }

    public static function passwordReset(string $queryToken, array $post): bool
    {
        $token = $post['reset'] ?? null;
        return Validation::resetToken($token) && hash_equals($queryToken, $token)
            && Validation::email($post['Mail'] ?? null) && Validation::newPassword($post['MDP'] ?? null);
    }
}
