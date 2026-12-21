<?php

function session_lifetime_expired(array $session, int $now): bool
{
    $start = $session['session_started_at'] ?? null;
    $last = $session['session_seen_at'] ?? null;
    return !is_int($start) || !is_int($last) || $last < $start || $last > $now
        || $now - $last >= 86400 || $now - $start >= 2592000;
}
