<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ListTemplatesTest extends TestCase
{
    /** @param list<array{id: int, prenom: string}> $owners */
    #[DataProvider('owners')]
    public function testOwnerLabelsPreserveExistingPresentation(array $owners, string $expected): void
    {
        $proprietaire = $owners;
        $accountId = 1;
        ob_start();
        require dirname(__DIR__, 2) . '/templates/components/list-owners.php';
        $html = ob_get_clean();
        self::assertIsString($html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(str_replace("\u{2009}", '', $text));
        self::assertSame($expected, $text);
    }

    /** @return iterable<string, array{list<array{id: int, prenom: string}>, string}> */
    public static function owners(): iterable
    {
        $me = ['id' => 1, 'prenom' => 'Alice'];
        $bob = ['id' => 2, 'prenom' => 'Bob'];
        $claire = ['id' => 3, 'prenom' => 'Claire'];
        $dan = ['id' => 4, 'prenom' => 'Dan'];
        yield 'missing owner' => [[], 'Propriétaire indisponible'];
        yield 'self' => [[$me], 'de vous'];
        yield 'other' => [[$bob], 'de Bob'];
        yield 'two owners' => [[$me, $bob], 'de vous et Bob'];
        yield 'three including self' => [[$me, $bob, $claire], 'de vous et 2 autres'];
        yield 'three other owners' => [[$bob, $claire, $dan], 'de Bob et 2 autres'];
    }

    public function testCardEscapesTextAndPreservesShareLink(): void
    {
        $accountId = 1;
        $donnees = ['id' => 42, 'nom' => 'Id&eacute;es <script>alert(1)</script>',
            'lien_partage' => 'unchanged-link', 'proprietaires' => [['id' => 2, 'prenom' => 'Bob <img>']]];
        ob_start();
        require dirname(__DIR__, 2) . '/templates/components/list-card.php';
        $html = ob_get_clean();
        self::assertIsString($html);
        self::assertStringContainsString('/pages/idees/?liste=unchanged-link', $html);
        self::assertStringContainsString('Idées &lt;script&gt;', $html);
        self::assertStringContainsString('Bob &lt;img&gt;', $html);
        self::assertStringNotContainsString('<script>', $html);
        self::assertStringNotContainsString('<img>', $html);
        self::assertStringContainsString('aria-describedby="list-owners-42"', $html);
    }

    public function testEmptyStateAndBothCreateRoutes(): void
    {
        $listes = [];
        ob_start();
        require dirname(__DIR__, 2) . '/templates/listes/content.php';
        $html = ob_get_clean();
        self::assertIsString($html);
        self::assertStringContainsString('Aucune liste à afficher', $html);
        self::assertStringContainsString('/pages/modif-listes/?type=solo', $html);
        self::assertStringContainsString('/pages/modif-listes/?type=duo', $html);
    }
}
