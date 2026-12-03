<?php

if (!defined('IN_SPYOGAME')) {
    die('Hacking attempt');
}

list($order, $ranking, $ranking_available, $maxrank) = galaxy_show_ranking_player();
$orderBy = $pub_order_by;
$interval = $pub_interval;
$categories = $rankingFamily === 'lifeform'
    ? [
        'lifeform' => $lang['RANK_LIFEFORM_GENERAL'],
        'lifeform_eco' => $lang['RANK_LIFEFORM_ECONOMY'],
        'lifeform_technology' => $lang['RANK_LIFEFORM_TECHNOLOGY'],
        'lifeform_discovery' => $lang['RANK_LIFEFORM_DISCOVERY'],
        'achievement' => $lang['RANK_ACHIEVEMENT'],
    ]
    : [
        'general' => $lang['RANK_GENERAL'],
        'eco' => $lang['RANK_ECONOMY'],
        'techno' => $lang['RANK_RESEARCH'],
        'military' => $lang['RANK_MILITARY'],
        'military_b' => $lang['RANK_MILITARY_BUILT'],
        'military_l' => $lang['RANK_MILITARY_LOST'],
        'military_d' => $lang['RANK_MILITARY_DESTROYED'],
        'honor' => $lang['RANK_MILITARY_HONOR'],
    ];

$links = [];
$activeClasses = [];
foreach ($categories as $category => $label) {
    $url = 'index.php?action=ranking&amp;view=player&amp;family=' . $rankingFamily . '&amp;order_by=' . $category;
    $activeLabel = "<img src='images/asc.png'>&nbsp;{$label}&nbsp;<img src='images/asc.png'>";
    $links[$category] = "<a href='{$url}'>" . ($orderBy === $category ? $activeLabel : $label) . '</a>';
    $activeClasses[$category] = $orderBy === $category ? 'active-rank' : '';
}

$datadate = (int)($pub_date ?? ($ranking_available[0] ?? 0));
$dateSelected = $datadate > 0 ? date('d M Y H', $datadate) . 'h' : '';
$emptyCell = '&nbsp;';
?>

<table class="og-table">
    <thead><tr><th>
        <form method="POST" action="index.php">
            <input type="hidden" name="action" value="ranking">
            <input type="hidden" name="view" value="player">
            <input type="hidden" name="family" value="<?php echo $rankingFamily; ?>">
            <input type="hidden" name="order_by" value="<?php echo $orderBy; ?>">
            <select name="date" onchange="this.form.submit();">
                <?php foreach ($ranking_available as $value): ?>
                    <option value="<?php echo $value; ?>" <?php echo $datadate === (int)$value ? 'selected' : ''; ?>><?php echo date('d M Y H', $value); ?>h</option>
                <?php endforeach; ?>
            </select>
            <select name="interval" onchange="this.form.submit();">
                <?php for ($i = 1; $i <= $maxrank; $i += 100): ?>
                    <option value="<?php echo $i; ?>" <?php echo (int)$interval === $i ? 'selected' : ''; ?>><?php echo $i . ' - ' . ($i + 99); ?></option>
                <?php endfor; ?>
            </select>
        </form>
    </th>
    <?php if ($user_data['admin'] == 1 || $user_data['coadmin'] == 1 || $user_data['management_ranking'] == 1): ?>
        <th><form method="POST" action="index.php" onsubmit="return confirm('<?php echo $lang['RANK_DELETE_CONFIRMATION']; ?>');">
            <input type="hidden" name="action" value="drop_ranking"><input type="hidden" name="subaction" value="player">
            <input type="hidden" name="datadate" value="<?php echo $datadate; ?>">
            <input type="image" src="images/drop.png" alt="<?php echo $lang['RANK_DELETE']; ?>" title="<?php echo $lang['RANK_DELETE'] . ' ' . $dateSelected; ?>">
        </form></th>
    <?php endif; ?>
    </tr></thead>
</table>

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
