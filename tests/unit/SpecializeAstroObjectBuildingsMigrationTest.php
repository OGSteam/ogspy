<?php

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/install/migrations/20261202001_SpecializeAstroObjectBuildings.php';

final class SpecializeAstroObjectBuildingsMigrationTest extends TestCase
{
    public function testMigrationMovesBuildingColumnsToSpecializedTable(): void
    {
        $migration = new Migration_20261202001_SpecializeAstroObjectBuildings();
        $sql = $migration->up();

        self::assertSame('20261202001', $migration->getVersion());
        self::assertStringContainsString('CREATE TABLE IF NOT EXISTS `ogspy_game_astro_object_building`', $sql);
        self::assertStringContainsString('INSERT INTO `ogspy_game_astro_object_building`', $sql);
        self::assertStringContainsString("WHERE `type` IN (''planet'', ''moon'')", $sql);
        self::assertStringContainsString('DROP COLUMN IF EXISTS `Pha`', $sql);
    }

    public function testRollbackRestoresColumnsAndTheirValues(): void
    {
        $migration = new Migration_20261202001_SpecializeAstroObjectBuildings();
        $sql = $migration->down();

        self::assertTrue($migration->canRollback());
        self::assertStringContainsString('ADD COLUMN `fields`', $sql);
        self::assertStringContainsString('INNER JOIN `ogspy_game_astro_object_building`', $sql);
        self::assertStringContainsString('DROP TABLE `ogspy_game_astro_object_building`', $sql);
    }
}
