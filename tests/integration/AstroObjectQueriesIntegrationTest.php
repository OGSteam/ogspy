<?php declare(strict_types=1);

use Monolog\Logger;
use Ogsteam\Ogspy\Helper\SearchCriteria_Helper;
use Ogsteam\Ogspy\Model\AstroObject_Model;
use Ogsteam\Ogspy\Model\Combat_Report_Model;
use Ogsteam\Ogspy\Model\DBUtils_Model;
use Ogsteam\Ogspy\Model\Player_Building_Model;
use Ogsteam\Ogspy\Model\Spy_Model;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class AstroObjectQueriesIntegrationTest extends TestCase
{
    private string $database;
    private mysqli $connection;
    private sql_db $db;

    protected function setUp(): void
    {
        $password = getenv('OGSPY_TEST_DB_PASSWORD');
        if ($password === false || $password === '') {
            $this->markTestSkipped('Set OGSPY_TEST_DB_PASSWORD to run MariaDB integration tests.');
        }

        global $table_prefix, $log, $db, $logSQL, $logSlowSQL;
        $table_prefix = 'ogspy_';
        define('IN_SPYOGAME', true);
        require_once dirname(__DIR__, 2) . '/includes/config.php';
        require_once dirname(__DIR__, 2) . '/includes/mysql.php';
        require_once dirname(__DIR__, 2) . '/install/MigrationManager.php';

        $host = getenv('OGSPY_TEST_DB_HOST') ?: '127.0.0.1';
        $user = getenv('OGSPY_TEST_DB_USER') ?: 'root';
        $this->connection = new mysqli($host, $user, $password);
        $this->database = 'ogspy_test_disposable_' . bin2hex(random_bytes(8));
        $this->connection->query("CREATE DATABASE `{$this->database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $log = $logSQL = $logSlowSQL = new Logger('astro-object-test');
        $this->db = $db = sql_db::getInstance($host, $user, $password, $this->database);
        $manager = new MigrationManager($db, $log, $table_prefix);
        self::assertTrue($manager->runMigration($manager->getAvailableMigrations()['00000000000']));

        $db->sql_query("INSERT INTO ogspy_game_ally (id, name, tag) VALUES (71, 'Alliance', 'TAG')");
        $db->sql_query("INSERT INTO ogspy_game_player (id, name, ally_id) VALUES (31, 'Owner', 71), (32, 'Other', 0)");
        $db->sql_query("INSERT INTO ogspy_user (id, name) VALUES (90, 'Observer')");
        $db->sql_query('INSERT INTO ogspy_game_position (id, galaxy, system, `row`) VALUES (51, 2, 8, 4), (52, 2, 9, 6), (53, 3, 8, 4)');
        $db->sql_query("INSERT INTO ogspy_game_astro_object
            (id, external_id, position_id, type, name, player_id, last_update, last_update_moon, last_update_user_id)
            VALUES (101, 901, 51, 'planet', 'Planet', 31, 200, 0, 90),
                   (207, 902, 51, 'moon', 'Moon', 31, 0, 260, 90),
                   (308, 903, 52, 'planet', 'Neighbour', 32, 300, 0, 90),
                   (409, 904, 53, 'planet', 'Distant', 32, 400, 0, 90)");
        $db->sql_query('INSERT INTO ogspy_game_astro_object_building (astro_object_id, Pha, PoSa, Silo)
            VALUES (101, 0, 0, 5), (207, 6, 1, 0), (308, 0, 0, 0), (409, 0, 0, 0)');
    }

    protected function tearDown(): void
    {
        if (isset($this->db)) {
            $this->db->sql_close();
        }
        if (isset($this->database)) {
            $this->connection->query("DROP DATABASE `{$this->database}`");
            $this->connection->close();
        }
    }

    public function testGalaxyReadsShareThePlanetAndMoonPosition(): void
    {
        $objects = new AstroObject_Model();
        $system = $objects->get_system(2, 8, 8)[8];
        self::assertCount(15, $system);
        self::assertSame('Planet', $system[4]['planet_name']);
        self::assertSame('moon', $system[4]['type']);
        self::assertSame('Observer', $system[4]['last_update_user_name']);
        self::assertSame(6, (int)$system[4]['Pha']);
        self::assertSame(260, (int)$system[4]['last_update_moon']);
        self::assertSame(1, $objects->get_nb_planets(2, 8, 8));
        self::assertSame(14, $objects->get_nb_empty_planets(2, 8, 8));
        self::assertSame(200, (int)$objects->get_last_update(2, 8, 8));
        self::assertNull($objects->get_last_update(2, 10, 10));
        self::assertSame(['TAG'], $objects->get_ally_list());
        $allied = $objects->get_ally_position(2, 8, 9, 'TAG');
        self::assertEquals([4, 4], array_column($allied, 'row'));
        self::assertSame(['Owner', 'Owner'], array_column($allied, 'player'));
        self::assertSame(101, (int)$objects->get_planetId_by_coordinates(2, 8, 4));
        self::assertEquals([2, 8, 4], $objects->getPlanetCoordsByObjectId(207));
        self::assertEquals([6], array_column($objects->get_phalanx(2), 'level'));
        self::assertEquals([8], array_column($objects->get_galaxy_obsolete(2, 250, 100, 0, ['old'])['old'], 'system'));
        self::assertEquals([4], array_column($objects->get_galaxy_obsolete(0, 270, 250, 0, ['old'], true)['old'], 'row'));

        $this->db->sql_query('INSERT INTO ogspy_game_spy (astro_object_id, sender_id, active) VALUES (207, 90, 1)');
        $criteria = new SearchCriteria_Helper(['num_of_galaxies' => 3, 'num_of_systems' => 499]);
        $criteria->setIsSpied(true);
        $result = $objects->find($criteria, ['galaxy' => 'ASC', 'system' => 'ASC', 'row' => 'ASC']);
        self::assertSame(1, $result['total_row']);
        self::assertTrue($result['planets'][0]['has_moon']);
        self::assertSame('Planet', $result['planets'][0]['planet_name']);
        $criteria->setIsMoon(true);
        self::assertSame('Moon', $objects->find($criteria)['planets'][0]['planet_name']);
        $criteria->setUpdatedSince(250);
        self::assertSame(260, (int)$objects->find($criteria)['planets'][0]['last_update']);
        $criteria->setUpdatedSince(300);
        self::assertSame(0, $objects->find($criteria)['total_row']);
    }

    public function testPlayerSearchShowsReportsAndDebrisFromTheMatchingCoordinates(): void
    {
        global $server_config, $user_data, $pub_string_search, $pub_type_search, $pub_strict;
        require_once dirname(__DIR__, 2) . '/includes/functions.php';
        require_once dirname(__DIR__, 2) . '/includes/galaxy.php';

        $server_config = ['num_of_galaxies' => 3, 'num_of_systems' => 499, 'allied' => 'TAG', 'ally_protection' => ''];
        $user_data = ['id' => 90];
        $pub_type_search = 'player';
        $pub_string_search = 'Owner';
        $pub_strict = 'on';

        $this->db->sql_query('INSERT INTO ogspy_game_debris_field VALUES (2, 8, 4, 100, 50, NULL, 250, 90), (3, 8, 4, 900, 10, 0, 400, 90)');
        $this->db->sql_query('INSERT INTO ogspy_game_spy (astro_object_id, sender_id, active) VALUES (207, 90, 1)');
        $this->db->sql_query('INSERT INTO ogspy_game_rc (id_rc, astro_object_id, dateRC) VALUES (11, 101, 10), (12, 207, 20), (13, 409, 30)');

        [$results] = galaxy_search();
        self::assertCount(1, $results);
        $planet = $results[0];
        self::assertSame('Planet', $planet['planet_name']);
        self::assertSame('TAG', $planet['ally_name']);
        self::assertTrue($planet['allied']);
        self::assertSame(1, $planet['report_spy']);
        self::assertSame(2, $planet['report_rc']);
        self::assertEquals(['metal' => 100, 'crystal' => 50, 'deuterium' => null, 'observed_at' => 250], $planet['debris']);
        $pub_string_search = 'Other';
        [$results] = galaxy_search();
        self::assertCount(2, $results);
        self::assertNull($results[0]['debris']);
        self::assertSame(900, (int)$results[1]['debris']['metal']);

        $pub_type_search = 'ally';
        foreach (['TAG', 'Alliance'] as $pub_string_search) {
            [$results] = galaxy_search();
            self::assertSame(['Owner'], array_column($results, 'player_name'));
        }
    }

    public function testEmpireUsesInternalIdsAndRemovesOnlyOwnedObjects(): void
    {
        $buildings = new Player_Building_Model();
        self::assertEquals(['2:8:4' => 101], $buildings->get_planet_list(31));
        self::assertEquals(['2:8:4' => 207], $buildings->get_moon_list(31));
        $empire = $buildings->select_player_building_list(31);
        self::assertSame([101, 207], array_keys($empire));
        self::assertEquals([4, 4], array_column($empire, 'row'));
        self::assertEquals([101], array_column($buildings->get_building_by_silo(5), 'id'));
        self::assertTrue($buildings->update_booster(31, 101, 'm:1:10'));
        self::assertSame('m:1:10', $buildings->get_all_booster_player(31)[101]['boosters']);
        self::assertEqualsCanonicalizing([101, 207, 308, 409], array_column($buildings->get_all_booster(), 'planet_id'));
        self::assertSame([101, 207], $buildings->get_owned_object_ids_for_removal(31, 101));
        self::assertSame([207], $buildings->get_owned_object_ids_for_removal(31, 207));
        self::assertSame([], $buildings->get_owned_object_ids_for_removal(32, 101));
        self::assertSame([], $buildings->get_owned_object_ids_for_removal(31, 901));
        $this->db->sql_query('UPDATE ogspy_game_astro_object SET player_id = 32 WHERE id = 207');
        self::assertSame([101], $buildings->get_owned_object_ids_for_removal(31, 101));
        $this->db->sql_query('INSERT INTO ogspy_game_spy (id, astro_object_id, sender_id) VALUES (70, 101, 90)');
        $this->db->sql_query('INSERT INTO ogspy_game_player_spy (user_id, spy_id) VALUES (90, 70)');
        $buildings->delete_user_aster(31, 101);
        self::assertEquals(['2:8:4' => 207], $buildings->get_moon_list(32));
        self::assertSame(0, (int)$this->db->sql_fetch_row($this->db->sql_query('SELECT COUNT(*) FROM ogspy_game_spy WHERE id = 70'))[0]);
        self::assertSame(0, (int)$this->db->sql_fetch_row($this->db->sql_query('SELECT COUNT(*) FROM ogspy_game_player_spy WHERE spy_id = 70'))[0]);
        $buildings->delete_user_aster(32, 207);
        self::assertSame(0, (int)$this->db->sql_fetch_row($this->db->sql_query('SELECT COUNT(*) FROM ogspy_game_position WHERE id = 51'))[0]);
    }

    public function testReportListsAndCountsFollowPositions(): void
    {
        $this->db->sql_query('INSERT INTO ogspy_game_spy (id, astro_object_id, sender_id, dateRE) VALUES (1, 101, 90, 10), (2, 207, 90, 20), (3, 308, 90, 30)');
        $this->db->sql_query('INSERT INTO ogspy_game_player_spy (user_id, spy_id) VALUES (90, 1), (90, 2), (90, 3)');
        $this->db->sql_query('INSERT INTO ogspy_game_rc (id_rc, astro_object_id, dateRC) VALUES (11, 101, 10), (12, 207, 20), (13, 308, 30)');
        $filter = ['galaxy' => 2, 'system' => 8, 'row' => 4];
        $spy = new Spy_Model();
        self::assertSame(2, $spy->get_nb_spy_by_planet(2, 8, 4));
        self::assertEqualsCanonicalizing([1, 2], array_keys($spy->get_favoriteSpyList(90, 1, 1, $filter)));
        self::assertSame([3, 2, 1], array_keys($spy->get_favoriteSpyList(90, 5)));
        foreach ([2, 3, 4] as $sort) {
            self::assertEqualsCanonicalizing([1, 2], array_keys($spy->get_favoriteSpyList(90, $sort, 0, $filter)));
        }
        self::assertSame(3, array_key_first($spy->get_favoriteSpyList(90, 1)));

        $combat = new Combat_Report_Model();
        self::assertSame(2, $combat->get_nb_combat_report_by_planet(2, 8, 4));
        self::assertEquals([12, 11], $combat->get_cr_id_list_by_planet(2, 8, 4));
        $reports = $combat->get_empire_combat_report_list(31, 1, 0, $filter);
        self::assertEqualsCanonicalizing([11, 12], array_column($reports, 'id_rc'));
        self::assertSame(['2:8:4', '2:8:4'], array_column($reports, 'coordinates'));
        self::assertSame([], $combat->get_empire_combat_report_list(32, 1, 0, $filter));
    }

    public function testSpyFavoritesFollowOwnerAndAreRemovedWithReport(): void
    {
        $this->db->sql_query("INSERT INTO ogspy_user (id, name) VALUES (91, 'Second observer')");
        $recentDate = time() - 60;
        $this->db->sql_query("INSERT INTO ogspy_game_spy (id, astro_object_id, sender_id, dateRE) VALUES (1, 101, 90, 10), (2, 207, 91, $recentDate)");
        $this->db->sql_query('INSERT INTO ogspy_game_player_spy (user_id, spy_id) VALUES (90, 2), (91, 1), (91, 2)');

        $spy = new Spy_Model();
        self::assertSame([2], array_keys($spy->get_favoriteSpyList(90)));
        self::assertSame([2, 1], array_keys($spy->get_favoriteSpyList(91)));
        self::assertSame([2], array_keys($spy->get_favoriteSpyList(91, 5, 0, ['recent_days' => 1])));

        $spy->delete_spy(2);
        self::assertSame([], $spy->get_favoriteSpyList(90));
        self::assertSame([1], array_keys($spy->get_favoriteSpyList(91)));
        self::assertSame(0, (int)$this->db->sql_fetch_row($this->db->sql_query('SELECT COUNT(*) FROM ogspy_game_spy WHERE id = 2'))[0]);
        self::assertSame(0, (int)$this->db->sql_fetch_row($this->db->sql_query('SELECT COUNT(*) FROM ogspy_game_player_spy WHERE spy_id = 2'))[0]);

        $spy->delete_spy_by_senderId(1, 91);
        self::assertSame([1], array_keys($spy->get_favoriteSpyList(91)));
        $spy->delete_spy_by_senderId(1, 90);
        self::assertSame([], $spy->get_favoriteSpyList(91));
        self::assertSame(0, (int)$this->db->sql_fetch_row($this->db->sql_query('SELECT COUNT(*) FROM ogspy_game_player_spy WHERE spy_id = 1'))[0]);
    }

    public function testExpiredSpyReportsRemoveFavorites(): void
    {
        $this->db->sql_query('INSERT INTO ogspy_game_spy (id, astro_object_id, sender_id, dateRE, active) VALUES (1, 101, 90, 10, 1), (2, 207, 90, 20, 1), (3, 308, 90, 30, 0)');
        $this->db->sql_query('INSERT INTO ogspy_game_player_spy (user_id, spy_id) VALUES (90, 1), (90, 2), (90, 3)');

        (new Spy_Model())->delete_expired_spies(15);

        self::assertSame([2], array_keys((new Spy_Model())->get_favoriteSpyList(90)));
        self::assertSame(0, (int)$this->db->sql_fetch_row($this->db->sql_query('SELECT COUNT(*) FROM ogspy_game_spy WHERE id IN (1, 3)'))[0]);
        self::assertSame(0, (int)$this->db->sql_fetch_row($this->db->sql_query('SELECT COUNT(*) FROM ogspy_game_player_spy WHERE spy_id IN (1, 3)'))[0]);
    }

    public function testResizeAndResetRemovePositionsAndTheirObjects(): void
    {
        $objects = new AstroObject_Model();
        $this->db->sql_query('INSERT INTO ogspy_game_debris_field VALUES (2, 8, 16, 100, 50, NULL, 200, 90), (2, 9, 16, 200, 50, 0, 200, 90), (3, 8, 16, 300, 50, 0, 200, 90)');
        $this->db->sql_query('INSERT INTO ogspy_game_lifeform_building (astro_object_id, technology_id) VALUES (101, 11101), (308, 11101)');
        $this->db->sql_query('INSERT INTO ogspy_game_lifeform_research (astro_object_id, technology_id) VALUES (308, 11201)');
        $this->db->sql_query("INSERT INTO ogspy_game_lifeform_resource (astro_object_id, species_code) VALUES (308, 'human')");
        $this->db->sql_query("INSERT INTO ogspy_game_lifeform_resource_history (astro_object_id, observation_day) VALUES (308, '2026-12-02')");
        $this->db->sql_query('INSERT INTO ogspy_game_player_defense (astro_object_id) VALUES (308)');
        $this->db->sql_query('INSERT INTO ogspy_game_player_fleet (astro_object_id) VALUES (308)');
        $this->db->sql_query('INSERT INTO ogspy_game_spy (id, astro_object_id, sender_id) VALUES (50, 308, 90)');
        $this->db->sql_query('INSERT INTO ogspy_game_player_spy (user_id, spy_id) VALUES (90, 50)');
        $this->db->sql_query('INSERT INTO ogspy_game_rc (id_rc, astro_object_id) VALUES (51, 308), (60, 101)');
        $this->db->sql_query('INSERT INTO ogspy_game_rc_round (id_rcround, id_rc, numround) VALUES (52, 51, 1), (61, 60, 1)');
        $this->db->sql_query("INSERT INTO ogspy_game_rc_round_attack (id_rcround, player, astro_object_id) VALUES (52, 'Attacker', 101), (61, 'Removed', 308)");
        $this->db->sql_query("INSERT INTO ogspy_game_rc_round_defense (id_rcround, player, player_id, astro_object_id) VALUES (52, 'Removed', 32, 308), (61, 'Defender', 31, 101)");
        $debris = $objects->getDebrisFields(2, 8);
        self::assertSame([16], array_keys($debris));
        self::assertSame(100, (int)$debris[16]['metal']);
        self::assertNull($debris[16]['deuterium']);
        $objects->resize_universe(2, 8);
        $positions = $this->db->sql_query('SELECT id FROM ogspy_game_position');
        self::assertSame(1, $this->db->sql_numrows($positions));
        self::assertSame(51, (int)$this->db->sql_fetch_row($positions)[0]);
        self::assertEquals([101, 207], array_keys((new Player_Building_Model())->select_player_building_list(31)));
        self::assertNull($objects->get_planetId_by_coordinates(2, 9, 6));
        self::assertNull($objects->get_planetId_by_coordinates(3, 8, 4));
        foreach ([
            'ogspy_game_lifeform_research',
            'ogspy_game_lifeform_resource',
            'ogspy_game_lifeform_resource_history',
            'ogspy_game_player_defense',
            'ogspy_game_player_fleet',
            'ogspy_game_spy',
        ] as $table) {
            self::assertSame(0, (int)$this->db->sql_fetch_row($this->db->sql_query(
                "SELECT COUNT(*) FROM {$table} WHERE astro_object_id = 308"
            ))[0], "{$table} must not retain removed astro objects");
        }
        self::assertSame(1, (int)$this->db->sql_fetch_row($this->db->sql_query('SELECT COUNT(*) FROM ogspy_game_lifeform_building WHERE astro_object_id = 101'))[0]);
        self::assertSame(0, (int)$this->db->sql_fetch_row($this->db->sql_query('SELECT COUNT(*) FROM ogspy_game_lifeform_building WHERE astro_object_id = 308'))[0]);
        self::assertSame(0, (int)$this->db->sql_fetch_row($this->db->sql_query('SELECT COUNT(*) FROM ogspy_game_player_spy WHERE spy_id = 50'))[0]);
        self::assertSame(0, (int)$this->db->sql_fetch_row($this->db->sql_query('SELECT COUNT(*) FROM ogspy_game_rc WHERE id_rc IN (51, 60)'))[0]);
        self::assertSame(0, (int)$this->db->sql_fetch_row($this->db->sql_query('SELECT COUNT(*) FROM ogspy_game_rc_round WHERE id_rcround IN (52, 61)'))[0]);
        self::assertSame(0, (int)$this->db->sql_fetch_row($this->db->sql_query('SELECT COUNT(*) FROM ogspy_game_rc_round_attack WHERE id_rcround IN (52, 61)'))[0]);
        self::assertSame(0, (int)$this->db->sql_fetch_row($this->db->sql_query('SELECT COUNT(*) FROM ogspy_game_rc_round_defense WHERE id_rcround IN (52, 61)'))[0]);
        self::assertSame($debris, $objects->getDebrisFields(2, 8));
        self::assertSame([], $objects->getDebrisFields(2, 9));
        self::assertSame([], $objects->getDebrisFields(3, 8));
        (new DBUtils_Model())->truncate_game_data();
        self::assertSame(0, (int)$this->db->sql_fetch_row($this->db->sql_query('SELECT COUNT(*) FROM ogspy_game_position'))[0]);
        self::assertSame([], (new Player_Building_Model())->select_player_building_list(31));
        self::assertSame([], $objects->getDebrisFields(2, 8));
    }
}
