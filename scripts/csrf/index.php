<?php

function csrf_token()
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field()
{
    echo '<input type="hidden" name="_csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function csrf_request_is_valid(mixed $expectedToken, array $post, array $server): bool
{
    $providedToken = $post['_csrf_token'] ?? ($server['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($providedToken)
        && is_string($expectedToken)
        && $expectedToken !== ''
        && hash_equals($expectedToken, $providedToken);
}
