<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Security\CsrfTokenValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CsrfTokenValidatorTest extends TestCase
{
    /**
     * @param array<string, mixed> $session
     * @param array<string, mixed> $post
     * @param array<string, mixed> $server
     */
    #[DataProvider('requests')]
    public function testMatchesSharedValidation(
        array $session,
        array $post,
        array $server,
        bool $expected
    ): void {
        self::assertSame($expected, (new CsrfTokenValidator())->isValid($session, $post, $server));

        // Assert parity during the progressive migration of legacy pages.
        $previousSession = $_SESSION ?? [];
        $previousPost = $_POST;
        $previousServer = $_SERVER;
        try {
            $_SESSION = $session;
            $_POST = $post;
            $_SERVER = $server;
            self::assertSame($expected, csrf_request_is_valid());
        } finally {
            $_SESSION = $previousSession;
            $_POST = $previousPost;
            $_SERVER = $previousServer;
        }
    }

    /** @return iterable<string, array{array<string, mixed>, array<string, mixed>, array<string, mixed>, bool}> */
    public static function requests(): iterable
    {
        $session = ['csrf_token' => str_repeat('a', 64)];
        $post = ['_csrf_token' => str_repeat('a', 64)];
        $header = ['HTTP_X_CSRF_TOKEN' => str_repeat('a', 64)];

        yield 'form' => [$session, $post, [], true];
        yield 'ajax' => [$session, [], $header, true];
        yield 'missing' => [$session, [], [], false];
        yield 'anonymous' => [[], $post, [], false];
        yield 'wrong' => [$session, ['_csrf_token' => str_repeat('b', 64)], [], false];
        yield 'array input' => [$session, ['_csrf_token' => ['a']], [], false];
        yield 'array session' => [['csrf_token' => ['a']], $post, [], false];
        yield 'empty session token' => [['csrf_token' => ''], [], [], false];
        yield 'post takes precedence' => [$session, ['_csrf_token' => 'wrong'], $header, false];
    }
}
