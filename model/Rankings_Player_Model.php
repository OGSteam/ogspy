<?php

/**
 * Database Model
 *
 * @package OGSpy
 * @subpackage Model
 * @author DarkNoon
 * @copyright Copyright &copy; 2017, https://ogsteam.eu/
 * @license https://opensource.org/licenses/gpl-license.php GNU Public License
 * @version 3.4.0
 */

namespace Ogsteam\Ogspy\Model;

use Ogsteam\Ogspy\Model\Rankings_Model;

class Rankings_Player_Model extends Rankings_Model
{
    public function __construct()
    {
        parent::__construct();

        $this->rank_tables = array(TABLE_RANK_PLAYER_POINTS, TABLE_RANK_PLAYER_ECO, TABLE_RANK_PLAYER_TECHNOLOGY, TABLE_RANK_PLAYER_MILITARY, TABLE_RANK_PLAYER_MILITARY_BUILT, TABLE_RANK_PLAYER_MILITARY_LOOSE, TABLE_RANK_PLAYER_MILITARY_DESTRUCT, TABLE_RANK_PLAYER_HONOR, TABLE_RANK_PLAYER_LIFEFORM, TABLE_RANK_PLAYER_LIFEFORM_ECO, TABLE_RANK_PLAYER_LIFEFORM_TECHNOLOGY, TABLE_RANK_PLAYER_LIFEFORM_DISCOVERY, TABLE_RANK_PLAYER_ACHIEVEMENT);
        $this->rank_tables_sql_table = array('rank', 'player', 'ally', 'points');
        $this->rank_table_ref = array('general', 'eco', 'techno', 'military', 'military_b', 'military_l', 'military_d', 'honor', 'lifeform', 'lifeform_eco', 'lifeform_technology', 'lifeform_discovery', 'achievement');
    }

    /**
     * @param $datadate
     * @param int $higher_rank
     * @param int $lower_rank
     * @return array
     */
    private function get_all_ranktable_bydate_legacy($datadate, $higher_rank = 1, $lower_rank = 100, $ref = "general")
    {
        $datadate = (int)$datadate;
        $higher_rank = (int)$higher_rank;
        $lower_rank = (int)$lower_rank;
        $ref = $this->db->sql_escape_string($ref);

        if (!in_array($ref, $this->rank_table_ref)) {
            $ref = "general";
        }

        // On retire `general`.`player` et `general`.`ally` de la sélection
        $request = "SELECT `" . $ref . "`.`rank`, `player`.`name` as player_name,  `ally`.`name` as ally_name, `general`.`rank`, `general`.`points`, `eco`.`rank`, `eco`.`points`,
                `techno`.`rank`, `techno`.`points`, `military`.`rank`, `military`.`points`,
                `military_b`.`rank`, `military_b`.`points`, `military_l`.`rank`, `military_l`.`points`,
                `military_d`.`rank`, `military_d`.`points`, `honor`.`rank`, `honor`.`points`";

        $request .= " FROM `" . TABLE_RANK_PLAYER_POINTS . "` AS `general`";

        // On utilise `player_id` pour les jointures
        $request .= " LEFT JOIN " . TABLE_GAME_PLAYER . " AS `player` ON `general`.`player_id` = `player`.`id`";
        $request .= " LEFT JOIN " . TABLE_GAME_ALLY . " AS `ally` ON `player`.`ally_id` = `ally`.`id`";
        $request .= " LEFT JOIN " . TABLE_RANK_PLAYER_ECO . " AS `eco` ON `general`.`player_id` = `eco`.`player_id` AND `eco`.`datadate` = '" . $datadate . "'";
        $request .= " LEFT JOIN " . TABLE_RANK_PLAYER_TECHNOLOGY . " AS `techno` ON `general`.`player_id` = `techno`.`player_id` AND `techno`.`datadate` = '" . $datadate . "'";
        $request .= " LEFT JOIN " . TABLE_RANK_PLAYER_MILITARY . " AS `military` ON `general`.`player_id` = `military`.`player_id` AND `military`.`datadate` = '" . $datadate . "'";
        $request .= " LEFT JOIN " . TABLE_RANK_PLAYER_MILITARY_BUILT . " AS `military_b` ON `general`.`player_id` = `military_b`.`player_id` AND `military_b`.`datadate` = '" . $datadate . "'";
        $request .= " LEFT JOIN " . TABLE_RANK_PLAYER_MILITARY_LOOSE . " AS `military_l` ON `general`.`player_id` = `military_l`.`player_id` AND `military_l`.`datadate` = '" . $datadate . "'";
        $request .= " LEFT JOIN " . TABLE_RANK_PLAYER_MILITARY_DESTRUCT . " AS `military_d` ON `general`.`player_id` = `military_d`.`player_id` AND `military_d`.`datadate` = '" . $datadate . "'";
        $request .= " LEFT JOIN " . TABLE_RANK_PLAYER_HONOR . " AS `honor` ON `general`.`player_id` = `honor`.`player_id` AND `honor`.`datadate` = '" . $datadate . "'";

        $request .= " WHERE general.`datadate` = '" . $datadate . "'";
        $request .= " AND " . $ref . ".`rank` >= '" . $higher_rank . "'";
        $request .= " AND " . $ref . ".`rank` <= '" . $lower_rank . "'";
        $request .= " ORDER BY " . $ref . ".`rank` ASC ";

        $result = $this->db->sql_query($request);

        // Remplissage du ranking content. Toutes les valeurs doivent être présentes dans l'array sous peine de soucis d'affichages
        $ranking_content = array();
        $row = 0;
        while (($row_data = $this->db->sql_fetch_row($result)) !== false && $row_data !== null) {
            list($position, $player_name, $ally_name,  $general_rank, $general_pts, $eco_rank, $eco_pts, $tech_rank, $tech_pts, $mil_rank, $mil_pts, $milb_rank, $milb_pts, $mill_rank, $mill_pts, $mild_rank, $mild_pts, $milh_rank, $milh_pts) = $row_data;
            $ranking_content[$row]['postion'] = $position;
            $ranking_content[$row]['player_name'] = $player_name;
            $ranking_content[$row]['ally_name'] = $ally_name;
            $ranking_content[$row]['general_rank'] = $general_rank;
            $ranking_content[$row]['general_pts'] = $general_pts;
            $ranking_content[$row]['eco_rank'] = $eco_rank;
            $ranking_content[$row]['eco_pts'] = $eco_pts;
            $ranking_content[$row]['tech_rank'] = $tech_rank;
            $ranking_content[$row]['tech_pts'] = $tech_pts;
            $ranking_content[$row]['mil_rank'] = $mil_rank;
            $ranking_content[$row]['mil_pts'] = $mil_pts;
            $ranking_content[$row]['milb_rank'] = $milb_rank;
            $ranking_content[$row]['milb_pts'] = $milb_pts;
            $ranking_content[$row]['mill_rank'] = $mill_rank;
            $ranking_content[$row]['mill_pts'] = $mill_pts;
            $ranking_content[$row]['mild_rank'] = $mild_rank;
            $ranking_content[$row]['mild_pts'] = $mild_pts;
            $ranking_content[$row]['milh_rank'] = $milh_rank;
            $ranking_content[$row]['milh_pts'] = $milh_pts;
            $row++;
        }

        return $ranking_content;
    }

    public function get_all_ranktable_bydate($datadate, $higher_rank = 1, $lower_rank = 100, $ref = "general")
    {
        $datadate = (int)$datadate;
        $higher_rank = (int)$higher_rank;
        $lower_rank = (int)$lower_rank;
        $ref = $this->db->sql_escape_string($ref);
        $categories = array_combine($this->rank_table_ref, $this->rank_tables);
        if (!isset($categories[$ref])) {
            $ref = 'general';
        }

        $select = ['`selected`.`rank`', '`player`.`name` AS player_name', '`ally`.`name` AS ally_name'];
        foreach (array_keys($categories) as $alias) {
            $select[] = "`{$alias}`.`rank`";
            $select[] = "`{$alias}`.`points`";
        }

        $request = 'SELECT ' . implode(', ', $select) . " FROM `{$categories[$ref]}` AS `selected`";
        $request .= " LEFT JOIN " . TABLE_GAME_PLAYER . " AS `player` ON `selected`.`player_id` = `player`.`id`";
        $request .= " LEFT JOIN " . TABLE_GAME_ALLY . " AS `ally` ON `player`.`ally_id` = `ally`.`id`";
        foreach ($categories as $alias => $table) {
            $request .= " LEFT JOIN `{$table}` AS `{$alias}` ON `selected`.`player_id` = `{$alias}`.`player_id` AND `{$alias}`.`datadate` = '{$datadate}'";
        }
        $request .= " WHERE `selected`.`datadate` = '{$datadate}'";
        $request .= " AND `selected`.`rank` >= '{$higher_rank}' AND `selected`.`rank` <= '{$lower_rank}'";
        $request .= " ORDER BY `selected`.`rank` ASC";

        $result = $this->db->sql_query($request);
        $rankingContent = [];
        $outputAliases = ['techno' => 'tech', 'military' => 'mil', 'military_b' => 'milb', 'military_l' => 'mill', 'military_d' => 'mild', 'honor' => 'milh'];
        while (($rowData = $this->db->sql_fetch_row($result)) !== false && $rowData !== null) {
            $entry = [
                'postion' => array_shift($rowData),
                'player_name' => array_shift($rowData),
                'ally_name' => array_shift($rowData),
            ];
            foreach (array_keys($categories) as $alias) {
                $outputAlias = $outputAliases[$alias] ?? $alias;
                $entry[$outputAlias . '_rank'] = array_shift($rowData);
                $entry[$outputAlias . '_pts'] = array_shift($rowData);
            }
            $rankingContent[] = $entry;
        }

        return $rankingContent;
    }


    /**
     * Retrieves the rank, scores, and related data of a player across various categories such as economy,
     * technology, military, etc., by querying the corresponding tables and organizing the data into an array.
     *
     * This function accepts a player ID, looks up the player's name from the game_player table,
     * then queries all ranking tables using that player name (as ranking tables are indexed by player name, not ID).
     * Data is joined from all ranking category tables and returned organized by datadate.
     *
     * @param int $playerId The ID of the player whose ranking data is to be retrieved.
     * @return array Returns an associative array containing the ranking data for the specified player, organized by index,
     *               with keys: datadate, player_name, ally_name, and ranking data for each category
     *               (general_rank/pts, eco_rank/pts, tech_rank/pts, mil_rank/pts, milb_rank/pts, mill_rank/pts,
     *               mild_rank/pts, milh_rank/pts). Returns empty array if player not found.
     */
    public function get_all_ranktable_byplayer(int $playerId)
    {
        $playerId = (int)$playerId;

        $request  = "SELECT `general`.`datadate`, `player`.`name` as player_name, `ally`.`name` as ally_name, `general`.`rank`, `general`.`points`,
            `eco`.`rank`, `eco`.`points`,
            `techno`.`rank`, `techno`.`points`,
            `military`.`rank`, `military`.`points`,
            `military_b`.`rank`, `military_b`.`points`,
            `military_l`.`rank`, `military_l`.`points`,
            `military_d`.`rank`, `military_d`.`points`,
            `honor`.`rank`, `honor`.`points`";
        $request .= " FROM `" . TABLE_RANK_PLAYER_POINTS . "` AS `general`";
        $request .= " LEFT JOIN " . TABLE_GAME_PLAYER . " AS `player` ON `general`.`player_id` = `player`.`id`";
        $request .= " LEFT JOIN " . TABLE_GAME_ALLY . " AS `ally` ON `player`.`ally_id` = `ally`.`id`";
        $request .= " LEFT JOIN " . TABLE_RANK_PLAYER_ECO . " AS `eco` ON `general`.`player_id` = `eco`.`player_id` AND `eco`.`datadate` = `general`.`datadate`";
        $request .= " LEFT JOIN " . TABLE_RANK_PLAYER_TECHNOLOGY . " AS `techno` ON `general`.`player_id` = `techno`.`player_id` AND `techno`.`datadate` = `general`.`datadate`";
        $request .= " LEFT JOIN " . TABLE_RANK_PLAYER_MILITARY . " AS `military` ON `general`.`player_id` = `military`.`player_id` AND `military`.`datadate` = `general`.`datadate`";
        $request .= " LEFT JOIN " . TABLE_RANK_PLAYER_MILITARY_BUILT . " AS `military_b` ON `general`.`player_id` = `military_b`.`player_id` AND `military_b`.`datadate` = `general`.`datadate`";
        $request .= " LEFT JOIN " . TABLE_RANK_PLAYER_MILITARY_LOOSE . " AS `military_l` ON `general`.`player_id` = `military_l`.`player_id` AND `military_l`.`datadate` = `general`.`datadate`";
        $request .= " LEFT JOIN " . TABLE_RANK_PLAYER_MILITARY_DESTRUCT . " AS `military_d` ON `general`.`player_id` = `military_d`.`player_id` AND `military_d`.`datadate` = `general`.`datadate`";
        $request .= " LEFT JOIN " . TABLE_RANK_PLAYER_HONOR . " AS `honor` ON `general`.`player_id` = `honor`.`player_id` AND `honor`.`datadate` = `general`.`datadate`";
        $request .= " WHERE `general`.`player_id` = " . $playerId;
        $request .= " ORDER BY `general`.`datadate` DESC";

        $result = $this->db->sql_query($request);

        //Remplissage du ranking content. Toutes les valeurs doivent être présentes dans l'array sous peine de soucis d'affichages
        $ranking_content = array();
        $row = 0;


        while ($row_data = $this->db->sql_fetch_row($result)) {
            list($datadate, $player_name, $ally_name, $general_rank, $general_pts, $eco_rank, $eco_pts, $tech_rank, $tech_pts, $mil_rank, $mil_pts, $milb_rank, $milb_pts, $mill_rank, $mill_pts, $mild_rank, $mild_pts, $milh_rank, $milh_pts) = $row_data;

            $ranking_content[$row] = [
                'datadate' => $datadate,
                'player_name' => $player_name,
                'ally_name' => $ally_name,
                'general_rank' => $general_rank,
                'general_pts' => $general_pts,
                'eco_rank' => $eco_rank,
                'eco_pts' => $eco_pts,
                'tech_rank' => $tech_rank,
                'tech_pts' => $tech_pts,
                'mil_rank' => $mil_rank,
                'mil_pts' => $mil_pts,
                'milb_rank' => $milb_rank,
                'milb_pts' => $milb_pts,
                'mill_rank' => $mill_rank,
                'mill_pts' => $mill_pts,
                'mild_rank' => $mild_rank,
                'mild_pts' => $mild_pts,
                'milh_rank' => $milh_rank,
                'milh_pts' => $milh_pts,
            ];
            $row++;
        }
        return $ranking_content;
    }
}
