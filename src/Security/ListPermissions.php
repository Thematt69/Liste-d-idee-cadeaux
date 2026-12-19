<?php

namespace App\Security;

final class ListPermissions
{
    public const OWNER = 'proprietaire';
    public const MODERATOR = 'moderateur';
    public const READER = 'lecteur';

    // Prédicats pour les requêtes utilisant les tables sans alias.
    // Les contrôles d'identité, d'état actif et les verrous restent dans chaque requête.
    public const OWNER_SQL = 'lic_autorisation.type = "' . self::OWNER . '"';
    public const SHARED_LIST_SQL = 'lic_liste.partage IN ("public", "limite")';
    public const SHARE_ROLES_SQL = '("' . self::MODERATOR . '", "' . self::READER . '")';
    public const EDIT_ROLES_SQL = '("' . self::OWNER . '", "' . self::MODERATOR . '")';

    public static function isOwner(mixed $role): bool
    {
        return $role === self::OWNER;
    }

    public static function canEditIdeas(mixed $role): bool
    {
        return in_array($role, [self::OWNER, self::MODERATOR], true);
    }

    public static function canShareAs(mixed $role): bool
    {
        return in_array($role, [self::READER, self::MODERATOR], true);
    }
}
