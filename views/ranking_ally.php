<?php

if (!defined('IN_SPYOGAME')) {
    die('Hacking attempt');
}

require_once __DIR__ . '/ranking_shared.php';

list($order, $ranking, $ranking_available, $maxrank) = galaxy_show_ranking_ally();
$orderBy = $pub_order_by;
$interval = $pub_interval;
$categories = rankingGetCategories($rankingFamily, $lang, false);
[$links, $activeClasses] = rankingGetLinks($categories, $rankingFamily, 'ally', $orderBy);
$datadate = (int)($pub_date ?? ($ranking_available[0] ?? 0));
$emptyCell = '&nbsp;';
rankingRenderControls(['view' => 'ally', 'family' => $rankingFamily, 'orderBy' => $orderBy,
    'interval' => (int)$interval, 'availableDates' => $ranking_available, 'maxRank' => (int)$maxrank,
    'dataDate' => $datadate], $user_data, $lang);
?>

<table class="og-table og-full-table og-table-ranking">
    <thead><tr>
        <th><?php echo $lang['RANK_ID']; ?></th><th><?php echo $lang['RANK_ALLY']; ?></th><th><?php echo $lang['RANK_MEMBER']; ?></th>
        <?php foreach ($categories as $category => $label): ?><th colspan="2" class="<?php echo $activeClasses[$category]; ?>"><?php echo $links[$category]; ?></th><?php endforeach; ?>
    </tr></thead>
    <tbody>
    <?php while (($allyName = current($order)) !== false): ?>
        <tr>
            <td><?php echo formate_number(key($order)); ?></td>
            <td><a href="index.php?action=search&amp;type_search=ally&amp;string_search=<?php echo urlencode($allyName); ?>&amp;strict=on"><?php echo htmlspecialchars($allyName, ENT_QUOTES, 'UTF-8'); ?></a></td>
            <td><?php echo formate_number($ranking[$allyName]['number_member']); ?></td>
            <?php foreach ($categories as $category => $label):
                $rawPoints = $ranking[$allyName][$category]['points'] ?? null;
                $points = isset($rawPoints) ? formate_number($rawPoints) : $emptyCell;
                $perMember = isset($rawPoints) && $ranking[$allyName]['number_member'] > 0 ? formate_number($rawPoints / $ranking[$allyName]['number_member']) : $emptyCell;
                $rank = isset($ranking[$allyName][$category]['rank']) ? formate_number($ranking[$allyName][$category]['rank']) : $emptyCell;
            ?>
                <td class="<?php echo $activeClasses[$category]; ?>"><?php echo $points; ?><br>(<span class="og-highlight"><?php echo $perMember; ?></span>)</td>
                <td class="table-ranking-td-subrank <?php echo $activeClasses[$category]; ?>"><span class="ranking-subrank-number"><?php echo $rank; ?></span></td>
            <?php endforeach; ?>
        </tr>
        <?php next($order); ?>
    <?php endwhile; ?>
    </tbody>
</table>
