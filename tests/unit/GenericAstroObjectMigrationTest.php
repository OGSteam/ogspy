<?php

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/install/migrations/20261127001_GenericAstroObjectIdentity.php';

class GenericAstroObjectMigrationTest extends TestCase
{
    public function testMigrationCreatesInternalIdentityAndPositionTables(): void
    {
        $migration = new Migration_20261127001_GenericAstroObjectIdentity();
        $sql = $migration->up();

        $this->assertSame('20261127001', $migration->getVersion());
        $this->assertFalse($migration->canRollback());
        $this->assertStringContainsString('CREATE TABLE `ogspy_game_position`', $sql);
        $this->assertStringContainsString('`external_id`         INT          NULL', $sql);
        $this->assertStringContainsString('`id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT', $sql);
        $this->assertStringContainsString('UNIQUE KEY `position_type` (`position_id`, `type`)', $sql);
        $this->assertStringContainsString('TRUNCATE TABLE `ogspy_game_spy`', $sql);
    }

    public function testMigrationCannotRollbackDestructiveReset(): void
    {
        $migration = new Migration_20261127001_GenericAstroObjectIdentity();

        $this->expectException(MigrationRollbackException::class);
        $migration->down();
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testUpgradeTargetsThePositionTableUsedAtRuntime(): void
    {
        define('IN_SPYOGAME', true);
        $GLOBALS['table_prefix'] = 'custom_';
        require_once dirname(__DIR__, 2) . '/includes/config.php';
        require_once dirname(__DIR__, 2) . '/install/version.php';

        $migration = new Migration_20261127001_GenericAstroObjectIdentity();
        $sql = str_replace('ogspy_', 'custom_', $migration->up());

        $this->assertGreaterThanOrEqual($migration->getVersion(), $database_version);
        $this->assertStringContainsString('CREATE TABLE `' . TABLE_GAME_POSITION . '`', $sql);
    }
}
