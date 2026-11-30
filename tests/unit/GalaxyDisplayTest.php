<?php

use PHPUnit\Framework\TestCase;

if (!defined('IN_SPYOGAME')) {
    define('IN_SPYOGAME', true);
}

require_once dirname(__DIR__, 2) . '/includes/galaxy.php';

class GalaxyDisplayTest extends TestCase
{
    public function testDisplaysMoonIconForAggregatedPlanet(): void
    {
        global $lang;
        $lang = ['GALAXY_SR' => 'RE', 'GALAXY_CR' => 'RC'];

        $html = displayGalaxyTabletbodytr($this->planetRow(true), false);

        $this->assertStringContainsString('ogame-icon-moon', $html);
    }

    public function testDoesNotDisplayMoonIconWithoutMoon(): void
    {
        global $lang;
        $lang = ['GALAXY_SR' => 'RE', 'GALAXY_CR' => 'RC'];

        $html = displayGalaxyTabletbodytr($this->planetRow(false), false);

        $this->assertStringNotContainsString('ogame-icon-moon', $html);
    }

    public function testDisplaysDebrisOnAnEmptySlotWithoutInventingDeuterium(): void
    {
        global $lang;
        $lang = ['GAME_RES_METAL' => 'Metal', 'GAME_RES_CRYSTAL' => 'Crystal', 'GAME_RES_DEUT' => 'Deuterium'];
        $slot = $this->planetRow(false);
        $slot['planet_name'] = '';
        $html = displayGalaxyTabletbodytr($slot, true, [
            'metal' => '9007199254740993', 'crystal' => 0, 'deuterium' => null, 'observed_at' => 1700000000,
        ]);
        $this->assertStringContainsString('Metal: 9 007 199 254 740 993<br>Crystal: 0', $html);
        $this->assertStringNotContainsString(' empty"', $html);
        $this->assertStringNotContainsString('Deuterium', $html);
        $this->assertStringContainsString('<time datetime="' . date(DATE_ATOM, 1700000000) . '">', $html);
        $this->assertSame(11, substr_count(displayGalaxyTabletbodytr($slot, false), '<td'));
    }

    public function testDistinguishesUnobservedAndEmptyDebrisFromDeuteriumOnly(): void
    {
        global $lang;
        $lang = ['GAME_RES_METAL' => 'Metal', 'GAME_RES_CRYSTAL' => 'Crystal', 'GAME_RES_DEUT' => 'Deuterium'];
        $empty = ['metal' => 0, 'crystal' => 0, 'deuterium' => 0, 'observed_at' => 1700000000];
        $this->assertStringNotContainsString('<time', displayGalaxyDebrisCell(null));
        $this->assertStringContainsString('&mdash;<br><time', displayGalaxyDebrisCell($empty));
        $this->assertStringContainsString('Deuterium: 500', displayGalaxyDebrisCell(['deuterium' => 500] + $empty));
    }

    private function planetRow(bool $hasMoon): array
    {
        return [
            'type' => 'planet',
            'has_moon' => $hasMoon,
            'galaxy' => 1,
            'system' => 14,
            'row' => 5,
            'planet_name' => 'Gaul',
            'ally_name' => '',
            'ally_id' => 0,
            'player_name' => '',
            'player_id' => false,
            'status' => '',
            'Pha' => 0,
            'PoSa' => 0,
            'hided' => false,
            'allied' => false,
            'report_spy' => 0,
            'report_rc' => 0,
            'last_update' => 0,
            'last_update_user_name' => '',
        ];
    }
}
