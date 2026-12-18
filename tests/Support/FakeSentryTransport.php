<?php

declare(strict_types=1);

namespace Tests\Support;

use Sentry\Event;
use Sentry\Transport\Result;
use Sentry\Transport\ResultStatus;
use Sentry\Transport\TransportInterface;
use RuntimeException;

final class FakeSentryTransport implements TransportInterface
{
    /** @var list<Event> */
    public array $events = [];
    public bool $fail = false;

    public function send(Event $event): Result
    {
        if ($this->fail) {
            throw new RuntimeException('FICTIONAL_REMOTE_FAILURE');
        }
        $this->events[] = $event;
        return new Result(ResultStatus::success(), $event);
    }

    public function close(?int $timeout = null): Result
    {
        return new Result(ResultStatus::success());
    }
}
