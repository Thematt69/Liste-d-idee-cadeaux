<?php

declare(strict_types=1);

namespace App\Security;

final class CsrfTokenValidator
{
    /**
     * @param array<string, mixed> $session
     * @param array<string, mixed> $post
     * @param array<string, mixed> $server
     */
    public function isValid(array $session, array $post, array $server): bool
    {
        $provided = $post['_csrf_token'] ?? ($server['HTTP_X_CSRF_TOKEN'] ?? '');
        $expected = $session['csrf_token'] ?? null;

        return is_string($provided)
            && is_string($expected)
            && $expected !== ''
            && hash_equals($expected, $provided);
    }
}
