<?php declare(strict_types=1);

use Monolog\Logger;
use PHPUnit\Framework\TestCase;

if (!defined('IN_SPYOGAME')) {
    define('IN_SPYOGAME', true);
}
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/galaxy.php';
require_once dirname(__DIR__, 2) . '/views/ranking_shared.php';

foreach ([
    'TABLE_GAME_ALLY' => 'ogspy_game_ally',
    'TABLE_GAME_PLAYER' => 'ogspy_game_player',
    'TABLE_RANK_PLAYER_POINTS' => 'ogspy_game_rank_player_points',
    'TABLE_RANK_PLAYER_ECO' => 'ogspy_game_rank_player_economics',
    'TABLE_RANK_PLAYER_TECHNOLOGY' => 'ogspy_game_rank_player_technology',
    'TABLE_RANK_PLAYER_MILITARY' => 'ogspy_game_rank_player_military',
    'TABLE_RANK_PLAYER_MILITARY_BUILT' => 'ogspy_game_rank_player_military_built',
    'TABLE_RANK_PLAYER_MILITARY_LOOSE' => 'ogspy_game_rank_player_military_loose',
    'TABLE_RANK_PLAYER_MILITARY_DESTRUCT' => 'ogspy_game_rank_player_military_destruct',
    'TABLE_RANK_PLAYER_HONOR' => 'ogspy_game_rank_player_honor',
    'TABLE_RANK_PLAYER_LIFEFORM' => 'ogspy_game_rank_player_lifeform',
    'TABLE_RANK_PLAYER_LIFEFORM_ECO' => 'ogspy_game_rank_player_lifeform_economics',
    'TABLE_RANK_PLAYER_LIFEFORM_TECHNOLOGY' => 'ogspy_game_rank_player_lifeform_technology',
    'TABLE_RANK_PLAYER_LIFEFORM_DISCOVERY' => 'ogspy_game_rank_player_lifeform_discovery',
    'TABLE_RANK_PLAYER_ACHIEVEMENT' => 'ogspy_game_rank_player_achievement',
    'TABLE_RANK_ALLY_POINTS' => 'ogspy_game_rank_ally_points',
    'TABLE_RANK_ALLY_ECO' => 'ogspy_game_rank_ally_economics',
    'TABLE_RANK_ALLY_TECHNOLOGY' => 'ogspy_game_rank_ally_technology',
    'TABLE_RANK_ALLY_MILITARY' => 'ogspy_game_rank_ally_military',
    'TABLE_RANK_ALLY_MILITARY_BUILT' => 'ogspy_game_rank_ally_military_built',
    'TABLE_RANK_ALLY_MILITARY_LOOSE' => 'ogspy_game_rank_ally_military_loose',
    'TABLE_RANK_ALLY_MILITARY_DESTRUCT' => 'ogspy_game_rank_ally_military_destruct',
    'TABLE_RANK_ALLY_HONOR' => 'ogspy_game_rank_ally_honor',
    'TABLE_RANK_ALLY_LIFEFORM' => 'ogspy_game_rank_ally_lifeform',
    'TABLE_RANK_ALLY_LIFEFORM_ECO' => 'ogspy_game_rank_ally_lifeform_economics',
    'TABLE_RANK_ALLY_LIFEFORM_TECHNOLOGY' => 'ogspy_game_rank_ally_lifeform_technology',
    'TABLE_RANK_ALLY_LIFEFORM_DISCOVERY' => 'ogspy_game_rank_ally_lifeform_discovery',
] as $constant => $value) {
    if (!defined($constant)) {
        define($constant, $value);
    }
}

final class RankingViewDatabase
{
    private bool $rankingReturned = false;
    private bool $dateReturned = false;

    public function sql_query(string $query): string // NOSONAR - mirrors the legacy database adapter API
    {
        return $query;
    }

    public function sql_escape_string(string $value): string // NOSONAR - mirrors the legacy database adapter API
    {
        return $value;
    }

    public function sql_fetch_row(string $query): array|false // NOSONAR - mirrors the legacy database adapter API
    {
        if (str_contains($query, 'MAX(`rank`)')) {
            return [100];
        }
        if ($this->rankingReturned) {
            return false;
        }
        $this->rankingReturned = true;

        $isPlayer = str_contains($query, 'rank_player');
        $row = $isPlayer ? [1, 'Picard', 'Borg Collective'] : [1, 'Borg Collective', 10];
        $categoryCount = $isPlayer ? 13 : 12;
        for ($category = 1; $category <= $categoryCount; $category++) {
            $row[] = $category;
            $row[] = $category * 1000;
        }
        return $row;
    }

    public function sql_fetch_assoc(): array|false // NOSONAR - mirrors the legacy database adapter API
    {
        if ($this->dateReturned) {
            return false;
        }
        $this->dateReturned = true;
        return ['datadate' => 1735340400];
    }
}

final class RankingLifeformViewTest extends TestCase
{
    private array $lang;

    protected function setUp(): void
    {
        $this->lang = [
            'RANK_GENERAL' => 'General', 'RANK_ECONOMY' => 'Economy', 'RANK_RESEARCH' => 'Research',
            'RANK_MILITARY' => 'Military', 'RANK_MILITARY_BUILT' => 'Built', 'RANK_MILITARY_LOST' => 'Lost',
            'RANK_MILITARY_DESTROYED' => 'Destroyed', 'RANK_MILITARY_HONOR' => 'Honor',
            'RANK_LIFEFORM_GENERAL' => 'Lifeform general', 'RANK_LIFEFORM_ECONOMY' => 'Lifeform economy',
            'RANK_LIFEFORM_TECHNOLOGY' => 'Lifeform technology', 'RANK_LIFEFORM_DISCOVERY' => 'Lifeform discovery',
            'RANK_ACHIEVEMENT' => 'Achievements', 'RANK_DELETE' => 'Delete',
            'RANK_DELETE_CONFIRMATION' => 'Confirm', 'RANK_ID' => 'Rank', 'RANK_PLAYER' => 'Player',
            'RANK_ALLY' => 'Alliance', 'RANK_MEMBER' => 'Members',
        ];
    }

    public function testCategoryFamiliesMatchOgameRankings(): void
    {
        $lifeform = rankingGetCategories('lifeform', $this->lang);
        $achievement = rankingGetCategories('achievement', $this->lang);
        $classic = rankingGetCategories('classic', $this->lang);

        self::assertSame(['lifeform', 'lifeform_eco', 'lifeform_technology', 'lifeform_discovery'], array_keys($lifeform));
        self::assertSame(['achievement'], array_keys($achievement));
        self::assertContains('general', array_keys($classic));
    }

    public function testUnsupportedAllianceFamilyFallsBackToClassic(): void
    {
        self::assertSame('achievement', rankingNormalizeFamily('achievement', 'player'));
        self::assertSame('classic', rankingNormalizeFamily('achievement', 'ally'));
        self::assertSame('lifeform', rankingNormalizeFamily('lifeform', 'ally'));
    }

    public function testLinksAndControlsPreserveTheSelectedFamily(): void
    {
        $categories = rankingGetCategories('lifeform', $this->lang);
        [$links, $classes] = rankingGetLinks($categories, 'lifeform', 'player', 'lifeform_eco');
        self::assertStringContainsString('family=lifeform', $links['lifeform_eco']);
        self::assertSame('active-rank', $classes['lifeform_eco']);

        ob_start();
        rankingRenderControls(['view' => 'player', 'family' => 'lifeform', 'orderBy' => 'lifeform_eco',
            'interval' => 1, 'availableDates' => [1735340400], 'maxRank' => 101, 'dataDate' => 1735340400],
            ['admin' => 1, 'coadmin' => 0, 'management_ranking' => 0], $this->lang);
        $html = (string)ob_get_clean();
        self::assertStringContainsString('name="family" value="lifeform"', $html);
        self::assertStringContainsString('alt="Delete"', $html);
        self::assertStringContainsString('101 - 200', $html);
    }

    public function testPlayerLifeformViewRendersOnlyFourLifeformRankings(): void
    {
        $html = $this->renderView('player');

        self::assertStringContainsString('Picard', $html);
        self::assertStringContainsString('Lifeform discovery', $html);
        self::assertStringNotContainsString('Achievements', $html);
    }

    public function testPlayerAchievementViewIsASeparateFamily(): void
    {
        $html = $this->renderView('player', 'achievement');

        self::assertStringContainsString('Picard', $html);
        self::assertStringContainsString('Achievements', $html);
        self::assertStringNotContainsString('Lifeform discovery', $html);
    }

    public function testAllianceLifeformViewRendersOnlyFourRankings(): void
    {
        $html = $this->renderView('ally');

        self::assertStringContainsString('Borg Collective', $html);
        self::assertStringContainsString('Lifeform discovery', $html);
        self::assertStringNotContainsString('Achievements', $html);
    }

    public function testRankingPageProvidesClassicLifeformAndAchievementFamilies(): void
    {
        $source = file_get_contents(dirname(__DIR__, 2) . '/views/ranking.php');

        self::assertStringContainsString('family=classic', $source);
        self::assertStringContainsString('family=lifeform', $source);
        self::assertStringContainsString('family=achievement', $source);
        self::assertStringContainsString("rankingNormalizeFamily(\$rankingFamily, 'ally')", $source);
    }

    private function renderView(string $view, string $family = 'lifeform'): string
    {
        global $db, $log, $lang, $user_data, $pub_family, $pub_order_by, $pub_date, $pub_interval, $pub_suborder, $rankingFamily;
        $db = new RankingViewDatabase();
        $log = $this->createStub(Logger::class);
        $lang = $this->lang;
        $user_data = ['admin' => 1, 'coadmin' => 0, 'management_ranking' => 0];
        $pub_family = $family;
        $pub_order_by = $family === 'achievement' ? 'achievement' : 'lifeform';
        $pub_date = 1735340400;
        $pub_interval = 1;
        $pub_suborder = 'rank';
        $rankingFamily = $family;

        ob_start();
        include dirname(__DIR__, 2) . '/views/ranking_' . $view . '.php'; // NOSONAR - each view must render independently in this test
        return (string)ob_get_clean();
    }
}
