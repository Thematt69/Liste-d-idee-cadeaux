<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Repository\ListReadRepository;
use InvalidArgumentException;
use PDO;
use PDOStatement;
use PHPUnit\Framework\TestCase;

final class ListReadRepositoryTest extends TestCase
{
    public function testAssemblesListsAndOwnersUsingSharedPdoAndClosesCursors(): void
    {
        $database = $this->createMock(PDO::class);
        $lists = $this->createMock(PDOStatement::class);
        $owners = $this->createMock(PDOStatement::class);
        $database->expects(self::exactly(2))->method('prepare')->willReturnOnConsecutiveCalls($lists, $owners);
        $lists->expects(self::once())->method('execute')->with([7])->willReturn(true);
        $lists->method('fetchAll')->willReturn([['id' => '12', 'nom' => 'Noël', 'lien_partage' => 'old-link']]);
        $lists->expects(self::once())->method('closeCursor')->willReturn(true);
        $owners->expects(self::once())->method('execute')->with([12])->willReturn(true);
        $owners->method('fetch')->willReturnOnConsecutiveCalls(['id' => '7', 'prenom' => 'Alice'], false);
        $owners->expects(self::once())->method('closeCursor')->willReturn(true);
        $expected = [['id' => 12, 'nom' => 'Noël', 'lien_partage' => 'old-link',
            'proprietaires' => [['id' => 7, 'prenom' => 'Alice']]]];
        self::assertSame($expected, (new ListReadRepository($database))->accessibleTo(7));
    }

    public function testRejectsAnonymousIdentityBeforeSql(): void
    {
        $database = $this->createMock(PDO::class);
        $database->expects(self::never())->method('prepare');
        $this->expectException(InvalidArgumentException::class);
        (new ListReadRepository($database))->accessibleTo(0);
    }
}
