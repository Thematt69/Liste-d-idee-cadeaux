<?php

declare(strict_types=1);

namespace App\Observability;

interface DiagnosticSink
{
    /** @param array<string, int|string> $event */
    public function capture(array $event): void;
}
