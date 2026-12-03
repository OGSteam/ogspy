<?php declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../install/migrations/20261203001_AddLifeformRankings.php';

final class LifeformRankingsMigrationTest extends TestCase
{
    public function testMigrationCreatesAndDropsAllRankingTables(): void
    {
        $migration = new Migration_20261203001_AddLifeformRankings();
        self::assertSame('20261203001', $migration->getVersion());
        self::assertSame('Store player and alliance lifeform rankings and player achievements', $migration->getDescription());
        $up = $migration->up();
        $down = $migration->down();

        foreach ([
            'game_rank_ally_lifeform',
            'game_rank_ally_lifeform_economics',
            'game_rank_ally_lifeform_technology',
            'game_rank_ally_lifeform_discovery',
            'game_rank_player_lifeform',
            'game_rank_player_lifeform_economics',
            'game_rank_player_lifeform_technology',
            'game_rank_player_lifeform_discovery',
            'game_rank_player_achievement',
        ] as $table) {
            self::assertStringContainsString('CREATE TABLE IF NOT EXISTS `ogspy_' . $table . '`', $up);
            self::assertStringContainsString('DROP TABLE IF EXISTS `ogspy_' . $table . '`', $down);
        }
    }
}
