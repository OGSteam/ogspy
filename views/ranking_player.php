<?php

if (!defined('IN_SPYOGAME')) {
    die('Hacking attempt');
}

require_once __DIR__ . '/ranking_shared.php';

list($order, $ranking, $ranking_available, $maxrank) = galaxy_show_ranking_player();
$orderBy = $pub_order_by;
$interval = $pub_interval;
$categories = rankingGetCategories($rankingFamily, $lang, true);
[$links, $activeClasses] = rankingGetLinks($categories, $rankingFamily, 'player', $orderBy);
$datadate = (int)($pub_date ?? ($ranking_available[0] ?? 0));
$emptyCell = '&nbsp;';
rankingRenderControls(['view' => 'player', 'family' => $rankingFamily, 'orderBy' => $orderBy,
    'interval' => (int)$interval, 'availableDates' => $ranking_available, 'maxRank' => (int)$maxrank,
    'dataDate' => $datadate], $user_data, $lang);
?>

<table class="og-table og-full-table og-table-ranking">
    <thead><tr>
        <th><?php echo $lang['RANK_ID']; ?></th><th><?php echo $lang['RANK_PLAYER']; ?></th><th><?php echo $lang['RANK_ALLY']; ?></th>
        <?php foreach ($categories as $category => $label): ?>
            <th colspan="2" class="<?php echo $activeClasses[$category]; ?>"><?php echo $links[$category]; ?></th>
        <?php endforeach; ?>
    </tr></thead>
    <tbody>
    <?php while (($playerName = current($order)) !== false): ?>
        <tr>
            <td><?php echo formate_number(key($order)); ?></td>
            <td><a href="index.php?action=search&amp;type_search=player&amp;string_search=<?php echo urlencode($playerName); ?>&amp;strict=on"><?php echo htmlspecialchars($playerName, ENT_QUOTES, 'UTF-8'); ?></a></td>
            <td><a href="index.php?action=search&amp;type_search=ally&amp;string_search=<?php echo urlencode($ranking[$playerName]['ally'] ?? ''); ?>&amp;strict=on"><?php echo htmlspecialchars($ranking[$playerName]['ally'] ?? '', ENT_QUOTES, 'UTF-8'); ?></a></td>
            <?php foreach ($categories as $category => $label):
                $points = isset($ranking[$playerName][$category]['points']) ? formate_number($ranking[$playerName][$category]['points']) : $emptyCell;
                $rank = isset($ranking[$playerName][$category]['rank']) ? formate_number($ranking[$playerName][$category]['rank']) : $emptyCell;
            ?>
                <td class="<?php echo $activeClasses[$category]; ?>"><?php echo $points; ?></td>
                <td class="table-ranking-td-subrank <?php echo $activeClasses[$category]; ?>"><span class="ranking-subrank-number"><?php echo $rank; ?></span></td>
            <?php endforeach; ?>
        </tr>
        <?php next($order); ?>
    <?php endwhile; ?>
    </tbody>
</table>
