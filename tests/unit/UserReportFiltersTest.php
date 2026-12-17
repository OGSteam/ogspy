<?php declare(strict_types=1);

use Monolog\Logger;
use PHPUnit\Framework\TestCase;

if (!defined('IN_SPYOGAME')) {
    define('IN_SPYOGAME', true);
}
foreach ([
    'TABLE_PARSEDSPY' => 'ogspy_game_spy',
    'TABLE_USER_SPY' => 'ogspy_user_spy',
    'TABLE_USER_BUILDING' => 'ogspy_game_astro_object',
    'TABLE_GAME_POSITION' => 'ogspy_game_position',
    'TABLE_GAME_PLAYER' => 'ogspy_game_player',
    'TABLE_GAME_ALLY' => 'ogspy_game_ally',
    'TABLE_USER' => 'ogspy_user',
    'TABLE_PARSEDRC' => 'ogspy_game_rc',
] as $name => $value) {
    if (!defined($name)) {
        define($name, $value);
    }
}
require_once dirname(__DIR__, 2) . '/core/abstract/Model_Abstract.php';
require_once dirname(__DIR__, 2) . '/model/Spy_Model.php';
require_once dirname(__DIR__, 2) . '/model/Combat_Report_Model.php';
require_once dirname(__DIR__, 2) . '/includes/user.php';

final class UserReportFiltersTest extends TestCase
{
    private array $savedGlobals = [];

    protected function setUp(): void
    {
        foreach (array_keys($GLOBALS) as $name) {
            if ($name === 'sort' || $name === 'sort2' || $name === 'pub_sort' || $name === 'pub_sort2'
                || str_starts_with($name, 'pub_filter_') || str_starts_with($name, 'pub_rc_filter_')) {
                $this->savedGlobals[$name] = $GLOBALS[$name];
                unset($GLOBALS[$name]);
            }
        }
        $this->savedGlobals['db'] = $GLOBALS['db'] ?? null;
        $this->savedGlobals['log'] = $GLOBALS['log'] ?? null;
        $this->savedGlobals['user_data'] = $GLOBALS['user_data'] ?? null;
        $GLOBALS['db'] = new class {
            public string $query = '';

            public function sql_query(string $query): string
            {
                $this->query = $query;
                return 'result';
            }

            public function sql_fetch_row(string $result): false
            {
                return false;
            }

            public function sql_fetch_assoc(string $result): false
            {
                return false;
            }
        };
        $GLOBALS['log'] = new Logger('test');
        $GLOBALS['user_data'] = ['id' => 42, 'player_id' => 7];
    }

    protected function tearDown(): void
    {
        foreach (array_keys($GLOBALS) as $name) {
            if ($name === 'sort' || $name === 'sort2' || $name === 'pub_sort' || $name === 'pub_sort2'
                || str_starts_with($name, 'pub_filter_') || str_starts_with($name, 'pub_rc_filter_')) {
                unset($GLOBALS[$name]);
            }
        }
        foreach ($this->savedGlobals as $name => $value) {
            if ($value !== null) {
                $GLOBALS[$name] = $value;
            } else {
                unset($GLOBALS[$name]);
            }
        }
    }

    public function testSpyFavoritesApplyValidFiltersAndDefaultSort(): void
    {
        $GLOBALS['sort'] = 'invalid';
        $GLOBALS['sort2'] = 'invalid';
        $GLOBALS['pub_filter_galaxy'] = '2';
        $GLOBALS['pub_filter_system'] = '145';
        $GLOBALS['pub_filter_row'] = '9';
        $GLOBALS['pub_filter_date_from'] = '2026-04-14';
        $GLOBALS['pub_filter_date_to'] = '2026-04-15';
        $GLOBALS['pub_filter_recent_days'] = '7';
        $GLOBALS['pub_filter_resources_min'] = '1000';
        $GLOBALS['pub_filter_defense'] = 'unknown';
        $GLOBALS['pub_filter_incomplete'] = '1';

        self::assertSame([], user_getfavorites_spy());
        $query = $GLOBALS['db']->query;
        self::assertStringContainsString('`favorite`.`user_id`=42', $query);
        self::assertStringContainsString('`position`.`galaxy` = 2', $query);
        self::assertStringContainsString('`position`.`system` = 145', $query);
        self::assertStringContainsString('`position`.`row` = 9', $query);
        self::assertStringContainsString('`pspy`.`dateRE` >= ' . strtotime('2026-04-14'), $query);
        self::assertStringContainsString('`pspy`.`dateRE` <= ' . strtotime('2026-04-15 23:59:59'), $query);
        self::assertStringContainsString('(pspy.`metal` + pspy.`crystal` + pspy.`deuterium`) >= 1000', $query);
        self::assertStringContainsString('`pspy`.`LM` = -1', $query);
        self::assertStringContainsString('ORDER BY `pspy`.`dateRE` desc', $query);
        self::assertSame(5, $GLOBALS['sort']);
        self::assertSame(0, $GLOBALS['sort2']);
    }

    public function testSpyFavoritesIgnoreInvalidFilters(): void
    {
        $GLOBALS['sort'] = 1;
        $GLOBALS['sort2'] = 1;
        $GLOBALS['pub_filter_galaxy'] = '-1';
        $GLOBALS['pub_filter_system'] = 'invalid';
        $GLOBALS['pub_filter_row'] = '0';
        $GLOBALS['pub_filter_date_from'] = 'invalid';
        $GLOBALS['pub_filter_date_to'] = 'invalid';
        $GLOBALS['pub_filter_recent_days'] = '5';
        $GLOBALS['pub_filter_resources_min'] = '-1';
        $GLOBALS['pub_filter_defense'] = 'invalid';
        $GLOBALS['pub_filter_incomplete'] = '0';

        self::assertSame([], user_getfavorites_spy());
        $query = $GLOBALS['db']->query;
        self::assertStringNotContainsString('`position`.`galaxy` =', $query);
        self::assertStringNotContainsString('`pspy`.`dateRE` >=', $query);
        self::assertStringNotContainsString('`pspy`.`LM` = -1', $query);
        self::assertStringContainsString('ORDER BY `position`.`galaxy` asc', $query);
    }

    public function testCombatReportsApplyValidFilters(): void
    {
        $GLOBALS['pub_sort'] = '6';
        $GLOBALS['pub_sort2'] = '1';
        $GLOBALS['pub_rc_filter_galaxy'] = '2';
        $GLOBALS['pub_rc_filter_system'] = '145';
        $GLOBALS['pub_rc_filter_row'] = '9';
        $GLOBALS['pub_rc_filter_date_from'] = '2026-04-14';
        $GLOBALS['pub_rc_filter_date_to'] = '2026-04-15';
        foreach (['gains_min', 'gains_max', 'losses_min', 'losses_max', 'debris_min', 'debris_max', 'rounds_min', 'rounds_max'] as $name) {
            $GLOBALS['pub_rc_filter_' . $name] = '10';
        }
        $GLOBALS['pub_rc_filter_hide_one_round'] = '1';

        self::assertSame([], user_getempire_combat_reports());
        $query = $GLOBALS['db']->query;
        self::assertStringContainsString('astro.player_id = 7', $query);
        self::assertStringContainsString('position.galaxy = 2', $query);
        self::assertStringContainsString('position.system = 145', $query);
        self::assertStringContainsString('position.row = 9', $query);
        self::assertStringContainsString('rc.dateRC >= ' . strtotime('2026-04-14'), $query);
        self::assertStringContainsString('rc.dateRC <= ' . strtotime('2026-04-15 23:59:59'), $query);
        self::assertStringContainsString('rc.nb_rounds > 1', $query);
        self::assertStringContainsString('ORDER BY rc.nb_rounds ASC', $query);
    }

    public function testCombatReportsIgnoreInvalidFiltersAndUseDefaultSort(): void
    {
        $GLOBALS['pub_sort'] = 'invalid';
        $GLOBALS['pub_sort2'] = 'invalid';
        $GLOBALS['pub_rc_filter_galaxy'] = '0';
        $GLOBALS['pub_rc_filter_system'] = 'invalid';
        $GLOBALS['pub_rc_filter_row'] = '-1';
        $GLOBALS['pub_rc_filter_date_from'] = 'invalid';
        $GLOBALS['pub_rc_filter_date_to'] = 'invalid';
        $GLOBALS['pub_rc_filter_gains_min'] = '-1';
        $GLOBALS['pub_rc_filter_hide_one_round'] = '0';

        self::assertSame([], user_getempire_combat_reports());
        $query = $GLOBALS['db']->query;
        self::assertStringNotContainsString('position.galaxy =', $query);
        self::assertStringNotContainsString('rc.dateRC >=', $query);
        self::assertStringNotContainsString('rc.nb_rounds > 1', $query);
        self::assertStringContainsString('ORDER BY rc.dateRC DESC', $query);
    }
}
