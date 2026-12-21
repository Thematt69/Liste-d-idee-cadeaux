<?php

use App\Repository\AuthenticationRepository;
use App\Support\Validation;

function refresh_session_account(AuthenticationRepository $accounts, array &$session): void
{
    // Le rôle mémorisé ne constitue jamais une autorisation pour cette requête.
    unset($session['fonction']);
    if (!isset($session['id_compte'])) {
        return;
    }

    $idCompte = $session['id_compte'];
    $compte = Validation::id($idCompte) ? $accounts->findActiveForSession($idCompte) : false;

    // Une session antérieure à ce contrôle ne permet pas de dater le dernier changement.
    if (!$compte || !is_string($session['password_stamp'] ?? null)
        || !hash_equals(hash('sha256', $compte['motdepasse']), $session['password_stamp'])) {
        $now = time();
        $session = ['session_started_at' => $now, 'session_seen_at' => $now];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        return;
    }

    $session['id_compte'] = $compte['id'];
    $session['fonction'] = $compte['fonction'];
    $now = time();
    if (($session['activity_written_at'] ?? 0) <= $now - 3600) {
        $accounts->recordActivity($compte['id']);
        $session['activity_written_at'] = $now;
    }
}

function require_account(mixed $accountId): int|string
{
    if (!Validation::id($accountId)) {
        header('Location: https://family.matthieudevilliers.fr/pages/connexion/');
        exit();
    }
    return $accountId;
}

function is_administrator(mixed $role): bool
{
    return $role === 'admin';
}

function renew_account_session(array &$session, int|string $accountId, string $hash): void
{
    if (!session_regenerate_id(true)) {
        throw new RuntimeException('Renouvellement de session impossible.');
    }
    unset($session['csrf_token'], $session['admin_forms']);
    $session['session_started_at'] = $session['session_seen_at'] = time();
    $session['activity_written_at'] = time();
    $session['id_compte'] = $accountId;
    $session['password_stamp'] = hash('sha256', $hash);
}

// Ne pas faire confiance aux en-têtes de proxy envoyés par le client.
function connection_address(mixed $address): string
{
    return filter_var($address, FILTER_VALIDATE_IP) ?: 'Introuvable';
}
