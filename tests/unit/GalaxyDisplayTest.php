<?php

use Ogsteam\Ogspy\Helper\ToolTip_Helper;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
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
        $tooltip = (new ToolTip_Helper())->GetHTMLHideContent();
        $this->assertStringContainsString('data-tooltip-content="#ttp_debris_1_14_5"', $html);
        $this->assertStringNotContainsString('Metal:', $html);
        $this->assertStringNotContainsString(' empty"', $html);
        $this->assertStringContainsString('Metal: 9 007 199 254 740 993<br>Crystal: 0', $tooltip);
        $this->assertStringNotContainsString('Deuterium', $tooltip);
        $this->assertStringContainsString('<time datetime="' . date(DATE_ATOM, 1700000000) . '">', $tooltip);
    }

    public function testSearchRowsAtTheSamePositionShowTheirOwnDebrisAndCombatReports(): void
    {
        global $lang;
        $lang = ['GAME_RES_METAL' => 'Metal', 'GAME_RES_CRYSTAL' => 'Crystal', 'GALAXY_CR' => ' RC'];
        $field = ['metal' => 100, 'crystal' => 0, 'deuterium' => null, 'observed_at' => 1700000000];
        $planet = $this->planetRow(false);
        $first = displayGalaxyTabletbodytr(['report_rc' => 2] + $planet, false, $field);
        $second = displayGalaxyTabletbodytr(['system' => 15] + $planet, false, ['metal' => 200] + $field);
        $tooltip = (new ToolTip_Helper())->GetHTMLHideContent();

        $this->assertSame(12, substr_count($first, '<td'));
        $this->assertStringContainsString('data-tooltip-content="#ttp_debris_1_14_5"', $first);
        $this->assertStringContainsString('data-tooltip-content="#ttp_debris_1_15_5"', $second);
        $this->assertMatchesRegularExpression('/id="ttp_debris_1_14_5">[^\n]*?Metal: 100<br>/', $tooltip);
        $this->assertMatchesRegularExpression('/id="ttp_debris_1_15_5">[^\n]*?Metal: 200<br>/', $tooltip);
        $this->assertStringContainsString('action=show_reportrc&amp;galaxy=1&amp;system=14&amp;row=5', $first);
        $this->assertStringNotContainsString('action=show_reportrc', $second);
    }

    public function testOnlyNonEmptyDebrisShowsAnIconIncludingAtPosition16(): void
    {
        global $lang;
        $lang = ['GAME_RES_METAL' => 'Metal', 'GAME_RES_CRYSTAL' => 'Crystal', 'GAME_RES_DEUT' => 'Deuterium'];
        $empty = ['metal' => 0, 'crystal' => 0, 'deuterium' => 0, 'observed_at' => 1700000000];
        $this->assertStringNotContainsString('<svg', displayGalaxyDebrisCell(null, 1, 14, 16));
        $this->assertStringNotContainsString('<svg', displayGalaxyDebrisCell($empty, 1, 14, 16));
        $this->assertStringContainsString('data-tooltip-content="#ttp_debris_1_14_16"', displayGalaxyDebrisCell(['deuterium' => 500] + $empty, 1, 14, 16));
        $this->assertStringContainsString('Deuterium: 500', (new ToolTip_Helper())->GetHTMLHideContent());
    }

    public function testRendersPlanetNameAndEncodesItsSearchLink(): void
    {
        $planet = $this->planetRow(false);
        $planet['planet_name'] = 'Gaul & Mars';
        foreach ([true, false] as $isGalaxy) {
            $html = displayGalaxyTabletbodytr($planet, $isGalaxy);
            $this->assertStringContainsString('string_search=Gaul%20%26%20Mars&amp;strict=on">Gaul &amp; Mars</a>', $html);
            $this->assertStringNotContainsString('type_search=planet', displayGalaxyTabletbodytr(['planet_name' => ''] + $planet, $isGalaxy));
        }
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testGalaxyLegendShowsTheLocalizedDebrisIcon(): void
    {
        global $lang;
        $lang = [];
        require_once dirname(__DIR__, 2) . '/lang/fr/lang_galaxy.php';

        $legend = html_entity_decode(displayGalaxyLegend(), ENT_QUOTES, 'UTF-8');
        $this->assertMatchesRegularExpression(
            '~<tr><td>Champ de débris</td><td class="tdcontent"><span class="og-galaxy-debris-icon"><svg\b~',
            $legend
        );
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
