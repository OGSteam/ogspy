<?php declare(strict_types=1);

use PHPUnit\Framework\TestCase;

if (!defined('IN_SPYOGAME')) {
    define('IN_SPYOGAME', true);
}
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/chart_js.php';

final class ChartJsTest extends TestCase
{
    public function testPieChartRendersLabelsValuesAndTitle(): void
    {
        $script = create_pie('1_x_2', 'Metal_x_Crystal', 'Resources', 'resource-chart');

        self::assertStringContainsString("type: 'pie'", $script);
        self::assertStringContainsString('labels: ["Metal","Crystal"]', $script);
        self::assertStringContainsString('data: [1,2]', $script);
        self::assertStringContainsString('text: "Resources"', $script);
    }

    public function testPieChartRejectsInvalidOrMismatchedInput(): void
    {
        self::assertStringContainsString('erreur 1', create_pie('invalid', 'Metal', 'Resources', 'chart'));
        self::assertStringContainsString('erreur 2', create_pie('1_x_2', 'Metal', 'Resources', 'chart'));
    }

    public function testNumberedPieChartRendersItsData(): void
    {
        $script = create_pie_numbers('3_x_7', 'Ships_x_Defense', 'Counts', 'count-chart');

        self::assertStringContainsString('labels: ["Ships","Defense"]', $script);
        self::assertStringContainsString('data: [3,7]', $script);
        self::assertStringContainsString('aspectRatio: 3', $script);
    }

    public function testNumberedPieChartReportsInvalidData(): void
    {
        self::assertStringContainsString('erreur 1', create_pie_numbers('invalid', 'Ships', 'Counts', 'chart'));
        self::assertStringContainsString('erreur 2', create_pie_numbers('3_x_7', 'Ships', 'Counts', 'chart'));
    }

    public function testMultiCurveRendersNamedSeriesAndTitle(): void
    {
        $GLOBALS['zoom'] = 'false';
        $script = create_multi_curve('Points', 'Player', ['A' => [1, 2], 'B' => [3, 4]], ['A', 'B'], 'points-chart');

        self::assertStringContainsString("type: 'line'", $script);
        self::assertStringContainsString('label: "A", data: [1,2]', $script);
        self::assertStringContainsString('label: "B", data: [3,4]', $script);
        self::assertStringContainsString('text: "Points - Player"', $script);
    }

    public function testCurvesRejectMissingPlayerOrDatesBeforeDataAccess(): void
    {
        self::assertStringContainsString('erreur 3', create_curves(null, 'points', 1, 2, null));
        self::assertStringContainsString('erreur 4', create_curves('Player', 'points', null, 2, null));
    }

    public function testLegacyThemeReturnsNoAdditionalScript(): void
    {
        self::assertSame('', graph_theme());
    }
}
