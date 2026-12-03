<?php
/**
 * Rankings
 * @package OGSpy
 * @version 3.04b ($Rev: 7508 $)
 * @subpackage views
 * @author Kyser
 * @created 15/12/2005
 * @copyright Copyright &copy; 2007, https://ogsteam.eu/
 * @license https://opensource.org/licenses/gpl-license.php GNU Public License
 */
if (!defined('IN_SPYOGAME')) {
    die("Hacking attempt");
}

require_once("views/page_header.php");

$tagactive = "active";
$tagactiveplayers = "";
$tagactiveallys = "";
// place le tag active au besoin
if (!isset($pub_view) || $pub_view == 'player') {
    $subaction = "player";
    $tagactiveplayers = $tagactive;
} else {
    $subaction = "ally";
    $tagactiveallys = $tagactive;
}
$allowedFamilies = $subaction === 'player' ? ['classic', 'lifeform', 'achievement'] : ['classic', 'lifeform'];
$rankingFamily = isset($pub_family) && in_array($pub_family, $allowedFamilies, true) ? $pub_family : 'classic';
?>

<div class="page_ranking"> 
    <div class="nav-page-menu">
        <div class="nav-page-menu-item nav-page-menu-item-admin-infoserver <?php echo $tagactiveplayers; ?>">
            <a class="nav-page-menu-link" href="index.php?action=ranking&amp;view=player&amp;family=<?php echo $rankingFamily; ?>">
                <?php echo $lang['RANK_PLAYERS']; ?> 
            </a>
        </div>
        <div class="nav-page-menu-item nav-page-menu-item-admin-parameter <?php echo $tagactiveallys; ?>">
            <a class="nav-page-menu-link" href="index.php?action=ranking&amp;view=ally&amp;family=<?php echo $rankingFamily; ?>">
                <?php echo $lang['RANK_ALLIANCES']; ?>
            </a>
        </div>
    </div>

    <div class="nav-page-menu">
        <div class="nav-page-menu-item <?php echo $rankingFamily === 'classic' ? $tagactive : ''; ?>">
            <a class="nav-page-menu-link" href="index.php?action=ranking&amp;view=<?php echo $subaction; ?>&amp;family=classic"><?php echo $lang['RANK_CLASSIC']; ?></a>
        </div>
        <div class="nav-page-menu-item <?php echo $rankingFamily === 'lifeform' ? $tagactive : ''; ?>">
            <a class="nav-page-menu-link" href="index.php?action=ranking&amp;view=<?php echo $subaction; ?>&amp;family=lifeform"><?php echo $lang['RANK_LIFEFORM']; ?></a>
        </div>
        <?php if ($subaction === 'player'): ?>
            <div class="nav-page-menu-item <?php echo $rankingFamily === 'achievement' ? $tagactive : ''; ?>">
                <a class="nav-page-menu-link" href="index.php?action=ranking&amp;view=player&amp;family=achievement"><?php echo $lang['RANK_ACHIEVEMENT']; ?></a>
            </div>
        <?php endif; ?>
    </div>



    <?php
    switch ($subaction) {
        case "player":
            require_once("ranking_player.php");
            break;

        case "ally":
            require_once("ranking_ally.php");
            break;
    }
    ?>

</div> <!-- fin div  class="page_ranking" --> 
<?php
require_once("views/page_tail.php");
?>
