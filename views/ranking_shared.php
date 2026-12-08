<?php

if (!defined('IN_SPYOGAME')) {
    die('Hacking attempt');
}

function rankingNormalizeFamily(string $family, string $view): string
{
    $allowedFamilies = $view === 'player'
        ? ['classic', 'lifeform', 'achievement']
        : ['classic', 'lifeform'];

    return in_array($family, $allowedFamilies, true) ? $family : 'classic';
}

function rankingGetCategories(string $family, array $lang): array
{
    if ($family === 'achievement') {
        return ['achievement' => $lang['RANK_ACHIEVEMENT']];
    }
    if ($family === 'classic') {
        return [
            'general' => $lang['RANK_GENERAL'],
            'eco' => $lang['RANK_ECONOMY'],
            'techno' => $lang['RANK_RESEARCH'],
            'military' => $lang['RANK_MILITARY'],
            'military_b' => $lang['RANK_MILITARY_BUILT'],
            'military_l' => $lang['RANK_MILITARY_LOST'],
            'military_d' => $lang['RANK_MILITARY_DESTROYED'],
            'honor' => $lang['RANK_MILITARY_HONOR'],
        ];
    }

    $categories = [
        'lifeform' => $lang['RANK_LIFEFORM_GENERAL'],
        'lifeform_eco' => $lang['RANK_LIFEFORM_ECONOMY'],
        'lifeform_technology' => $lang['RANK_LIFEFORM_TECHNOLOGY'],
        'lifeform_discovery' => $lang['RANK_LIFEFORM_DISCOVERY'],
    ];
    return $categories;
}

function rankingGetLinks(array $categories, string $family, string $view, string $orderBy): array
{
    $links = [];
    $activeClasses = [];
    foreach ($categories as $category => $label) {
        $url = 'index.php?action=ranking&amp;view=' . $view . '&amp;family=' . $family . '&amp;order_by=' . $category;
        $activeLabel = "<img src='images/asc.png'>&nbsp;{$label}&nbsp;<img src='images/asc.png'>";
        $links[$category] = "<a href='{$url}'>" . ($orderBy === $category ? $activeLabel : $label) . '</a>';
        $activeClasses[$category] = $orderBy === $category ? 'active-rank' : '';
    }
    return [$links, $activeClasses];
}

function rankingRenderControls(
    array $context,
    array $userData,
    array $lang
): void {
    ['view' => $view, 'family' => $family, 'orderBy' => $orderBy, 'interval' => $interval,
        'availableDates' => $availableDates, 'maxRank' => $maxRank, 'dataDate' => $dataDate] = $context;
    $dateSelected = $dataDate > 0 ? date('d M Y H', $dataDate) . 'h' : '';
    ?>
    <table class="og-table"><thead><tr><th>
        <form method="POST" action="index.php">
            <input type="hidden" name="action" value="ranking"><input type="hidden" name="view" value="<?php echo $view; ?>">
            <input type="hidden" name="family" value="<?php echo $family; ?>"><input type="hidden" name="order_by" value="<?php echo $orderBy; ?>">
            <label for="ranking-date">Date</label><select id="ranking-date" name="date" onchange="this.form.submit();">
                <?php foreach ($availableDates as $value): ?><option value="<?php echo $value; ?>" <?php echo $dataDate === (int)$value ? 'selected' : ''; ?>><?php echo date('d M Y H', $value); ?>h</option><?php endforeach; ?>
            </select>
            <label for="ranking-interval">Interval</label><select id="ranking-interval" name="interval" onchange="this.form.submit();">
                <?php for ($i = 1; $i <= $maxRank; $i += 100): ?><option value="<?php echo $i; ?>" <?php echo $interval === $i ? 'selected' : ''; ?>><?php echo $i . ' - ' . ($i + 99); ?></option><?php endfor; ?>
            </select>
        </form>
    </th>
    <?php if ($userData['admin'] == 1 || $userData['coadmin'] == 1 || $userData['management_ranking'] == 1): ?>
        <th><form method="POST" action="index.php" onsubmit="return confirm('<?php echo $lang['RANK_DELETE_CONFIRMATION']; ?>');">
            <input type="hidden" name="action" value="drop_ranking"><input type="hidden" name="subaction" value="<?php echo $view; ?>"><input type="hidden" name="datadate" value="<?php echo $dataDate; ?>">
            <input class="og-button og-button-image og-button-danger" type="image" src="images/drop.png" alt="<?php echo $lang['RANK_DELETE']; ?>" title="<?php echo $lang['RANK_DELETE'] . ' ' . $dateSelected; ?>">
        </form></th>
    <?php endif; ?>
    </tr></thead></table>
    <?php
}
