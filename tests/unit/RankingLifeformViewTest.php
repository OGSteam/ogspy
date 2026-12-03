<?php declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class RankingLifeformViewTest extends TestCase
{
    public function testPlayerViewOffersFourLifeformRankingsAndAchievements(): void
    {
        $source = file_get_contents(dirname(__DIR__, 2) . '/views/ranking_player.php');

        foreach (['lifeform', 'lifeform_eco', 'lifeform_technology', 'lifeform_discovery', 'achievement'] as $category) {
            self::assertStringContainsString("'{$category}' =>", $source);
        }
    }

    public function testAllianceViewOffersOnlyFourLifeformRankings(): void
    {
        $source = file_get_contents(dirname(__DIR__, 2) . '/views/ranking_ally.php');

        foreach (['lifeform', 'lifeform_eco', 'lifeform_technology', 'lifeform_discovery'] as $category) {
            self::assertStringContainsString("'{$category}' =>", $source);
        }
        self::assertStringNotContainsString("'achievement' =>", $source);
    }

    public function testRankingPageProvidesClassicAndLifeformFamilies(): void
    {
        $source = file_get_contents(dirname(__DIR__, 2) . '/views/ranking.php');

        self::assertStringContainsString("family=classic", $source);
        self::assertStringContainsString("family=lifeform", $source);
    }
}
