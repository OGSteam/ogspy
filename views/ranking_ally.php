<?php

if (!defined('IN_SPYOGAME')) {
    die('Hacking attempt');
}

list($order, $ranking, $ranking_available, $maxrank) = galaxy_show_ranking_ally();
$orderBy = $pub_order_by;
$interval = $pub_interval;
$categories = $rankingFamily === 'lifeform'
    ? [
        'lifeform' => $lang['RANK_LIFEFORM_GENERAL'],
        'lifeform_eco' => $lang['RANK_LIFEFORM_ECONOMY'],
        'lifeform_technology' => $lang['RANK_LIFEFORM_TECHNOLOGY'],
        'lifeform_discovery' => $lang['RANK_LIFEFORM_DISCOVERY'],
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
    $url = 'index.php?action=ranking&amp;view=ally&amp;family=' . $rankingFamily . '&amp;order_by=' . $category;
    $activeLabel = "<img src='images/asc.png'>&nbsp;{$label}&nbsp;<img src='images/asc.png'>";
    $links[$category] = "<a href='{$url}'>" . ($orderBy === $category ? $activeLabel : $label) . '</a>';
    $activeClasses[$category] = $orderBy === $category ? 'active-rank' : '';
}

$datadate = (int)($pub_date ?? ($ranking_available[0] ?? 0));
$dateSelected = $datadate > 0 ? date('d M Y H', $datadate) . 'h' : '';
$emptyCell = '&nbsp;';
?>

<table class="og-table"><thead><tr><th>
    <form method="POST" action="index.php">
        <input type="hidden" name="action" value="ranking"><input type="hidden" name="view" value="ally">
        <input type="hidden" name="family" value="<?php echo $rankingFamily; ?>"><input type="hidden" name="order_by" value="<?php echo $orderBy; ?>">
        <select name="date" onchange="this.form.submit();">
            <?php foreach ($ranking_available as $value): ?><option value="<?php echo $value; ?>" <?php echo $datadate === (int)$value ? 'selected' : ''; ?>><?php echo date('d M Y H', $value); ?>h</option><?php endforeach; ?>
        </select>
        <select name="interval" onchange="this.form.submit();">
            <?php for ($i = 1; $i <= $maxrank; $i += 100): ?><option value="<?php echo $i; ?>" <?php echo (int)$interval === $i ? 'selected' : ''; ?>><?php echo $i . ' - ' . ($i + 99); ?></option><?php endfor; ?>
        </select>
    </form>
</th>
<?php if ($user_data['admin'] == 1 || $user_data['coadmin'] == 1 || $user_data['management_ranking'] == 1): ?>
    <th><form method="POST" action="index.php" onsubmit="return confirm('<?php echo $lang['RANK_DELETE_CONFIRMATION']; ?>');">
        <input type="hidden" name="action" value="drop_ranking"><input type="hidden" name="subaction" value="ally"><input type="hidden" name="datadate" value="<?php echo $datadate; ?>">
        <input class="og-button og-button-image og-button-danger" type="image" src="images/drop.png" alt="<?php echo $lang['RANK_DELETE']; ?>" title="<?php echo $lang['RANK_DELETE'] . ' ' . $dateSelected; ?>">
    </form></th>
<?php endif; ?>
</tr></thead></table>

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
