<?php

use Monolog\Logger;
use Ogsteam\Ogspy\Model\Player_Building_Model;
use PHPUnit\Framework\TestCase;

if (!defined('IN_SPYOGAME')) {
    define('IN_SPYOGAME', true);
}
if (!defined('TABLE_USER_BUILDING')) {
    define('TABLE_USER_BUILDING', 'ogspy_game_astro_object');
}
if (!defined('TABLE_GAME_POSITION')) {
    define('TABLE_GAME_POSITION', 'ogspy_game_position');
}
if (!defined('TABLE_GAME_ASTRO_OBJECT_BUILDING')) {
    define('TABLE_GAME_ASTRO_OBJECT_BUILDING', 'ogspy_game_astro_object_building');
}

require_once dirname(__DIR__, 2) . '/includes/player.php';

class AnomalyScannerBuildingDatabase
{
    public string $query = '';

    public function sql_query(string $query): string // NOSONAR - mirrors the legacy database adapter API used by the model
    {
        $this->query = $query;
        return $query;
    }

    public function sql_fetch_assoc(): false // NOSONAR - mirrors the legacy database adapter API used by the model
    {
        return false;
    }
}

class AnomalyScannerBuildingTest extends TestCase
{
    public function testBuildingModelSelectsScannerLevel(): void
    {
        $database = new AnomalyScannerBuildingDatabase();
        $GLOBALS['db'] = $database;
        $GLOBALS['log'] = $this->createStub(Logger::class);

        (new Player_Building_Model())->select_player_building_list(42);

        $this->assertStringContainsString('building.`Scanner`', $database->query);
        $this->assertStringContainsString(
            'INNER JOIN ogspy_game_astro_object_building building ON building.`astro_object_id` = object.`id`',
            $database->query
        );
    }

    public function testScannerLevelsCountAsUsedPlanetFields(): void
    {
        $this->assertSame(10, calculate_fields_used([
            'M' => 3,
            'Scanner' => 7,
            'Dock' => 5,
            'fields' => 200,
        ]));
    }
}
