<?php

/// Helper: decode stored HTML entities, escape for HTML output.
function safe_output($str)
{
    if ($str === null || $str === '') return '';
    // First decode any HTML entities stored in DB (legacy data like "Id&eacute;e")
    $decoded = html_entity_decode((string)$str, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    // Then escape for HTML output
    return htmlspecialchars($decoded, ENT_QUOTES | ENT_HTML5 | ENT_SUBSTITUTE, 'UTF-8');
}

function notification_output(string $text, string $format): string
{
    return $format === 'plain-v1'
        ? htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
        : safe_output($text);
}

/// Decode legacy HTML-escaped URLs before validating them for link rendering.
function validated_http_url($url)
{
    if (!is_string($url)) {
        return null;
    }

    $decoded = html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return \App\Support\Validation::httpUrl($decoded) ? $decoded : null;
}
