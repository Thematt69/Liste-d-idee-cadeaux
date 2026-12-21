<?php

namespace App\Security;

final class Password
{
    public static function verify(string $password, array $account): bool
    {
        $format = $account['password_format'] ?? 'legacy-unknown';
        if ($format === 'raw-v1') {
            return strlen($password) <= 72 && password_verify($password, $account['motdepasse']);
        }
        // Impossible de déduire le format d'un hash historique. Ne pas le réécrire.
        return $format === 'legacy-unknown' && (password_verify($password, $account['motdepasse'])
            || password_verify(htmlentities($password, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, 'UTF-8'), $account['motdepasse']));
    }
}
