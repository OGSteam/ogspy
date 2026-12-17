<?php



namespace Ogsteam\Ogspy\Model;

use Ogsteam\Ogspy\Abstracts\Model_Abstract;

class Spy_Model extends Model_Abstract
{
    /**
    * Retrieves the list of favorite spy reports for a user.
     *
     * @param int $user_id The ID of the user whose favorite spy reports are to be retrieved.
     * @param int $sort Optional parameter to specify the sorting criterion.
     *                  Values:
     *                  1 = coordinates
     *                  2 = ally
     *                  3 = player
     *                  4 = moon
     *                  Default: 5 (dateRE).
     * @param int $sort2 Optional parameter to specify the sorting order.
     *                   Values:
     *                   0 = descending (default).
     *                   1 = ascending.
     * @param array $filters Optional associative array of filter criteria:
     *                       - 'galaxy'        (int)    filter by galaxy coordinate
     *                       - 'system'        (int)    filter by system coordinate
     *                       - 'row'           (int)    filter by row coordinate
     *                       - 'date_from'     (int)    UNIX timestamp lower bound for dateRE
     *                       - 'date_to'       (int)    UNIX timestamp upper bound for dateRE
     *                       - 'recent_days'    (int)    reports observed within the last 1, 7 or 30 days
     *                       - 'resources_min' (int)    minimum total resources (metal+crystal+deuterium)
     *                       - 'defense'       (string) 'yes'=has defenses, 'no'=no defenses visible, 'unknown'=section not spied
     *                       - 'incomplete'    (int)    1=only incomplete reports (defense section not spied)
     * @return array An associative array of favorite spy reports, where each report contains details such as
     *               spy ID, galaxy, system, row, player, ally, moon, status, date, poster name, and resources.
     */
    public function get_favoriteSpyList(int $user_id, int $sort = 5, int $sort2 = 0, array $filters = [])
    {
        $order = $sort2 === 0 ? " desc" : " asc";

        $ordered_by = match ($sort) {
                1 => "`position`.`galaxy`" . $order . ", `position`.`system`" . $order . ", `position`.`row`",
                2 => "`ally_name`",
                3 => "`player_name`",
                4 => "`astro`.`type`",
                default => "`pspy`.`dateRE`"
            } . $order;

        $favorite = [];

        $request = "SELECT pspy.`id`, position.`galaxy`, position.`system`, position.`row`, `dateRE`, `user`.`name` AS `user_name`, `astro`.`type`, `ally`.`name` AS `ally_name`, `player`.`name` AS `player_name`, `player`.`status`";
        $request .= ", pspy.`metal`, pspy.`crystal`, pspy.`deuterium`";
        $request .= " FROM " . TABLE_PARSEDSPY . " `pspy`";
        $request .= " INNER JOIN " . TABLE_USER_SPY . " `favorite` ON `favorite`.`spy_id` = `pspy`.`id`";
        $request .= " INNER JOIN " . TABLE_USER_BUILDING . " `astro` ON `pspy`.`astro_object_id` = `astro`.`id`";
        $request .= " INNER JOIN " . TABLE_GAME_POSITION . " `position` ON `position`.`id` = `astro`.`position_id`";
        $request .= " INNER JOIN " . TABLE_GAME_PLAYER . " `player` ON `astro`.`player_id` = `player`.`id`";
        $request .= " LEFT JOIN " . TABLE_GAME_ALLY . " `ally` ON `player`.`ally_id` = `ally`.`id`";
        $request .= " INNER JOIN " . TABLE_USER . " `user` ON `user`.`id` = `pspy`.`sender_id`";
        $request .= " WHERE `favorite`.`user_id`=" . $user_id;

        // Coordinates filters
        if (!empty($filters['galaxy']) && is_numeric($filters['galaxy'])) {
            $request .= " AND `position`.`galaxy` = " . (int)$filters['galaxy'];
        }
        if (!empty($filters['system']) && is_numeric($filters['system'])) {
            $request .= " AND `position`.`system` = " . (int)$filters['system'];
        }
        if (!empty($filters['row']) && is_numeric($filters['row'])) {
            $request .= " AND `position`.`row` = " . (int)$filters['row'];
        }

        // Date range filters
        if (!empty($filters['date_from']) && is_numeric($filters['date_from'])) {
            $request .= " AND `pspy`.`dateRE` >= " . (int)$filters['date_from'];
        }
        if (!empty($filters['date_to']) && is_numeric($filters['date_to'])) {
            $request .= " AND `pspy`.`dateRE` <= " . (int)$filters['date_to'];
        }
        if (isset($filters['recent_days']) && in_array((int)$filters['recent_days'], [1, 7, 30], true)) {
            $request .= " AND `pspy`.`dateRE` >= " . (time() - (int)$filters['recent_days'] * 86400);
        }

        // Minimum total resources filter (only applies when resources are known, i.e. >= 0)
        if (isset($filters['resources_min']) && is_numeric($filters['resources_min']) && (int)$filters['resources_min'] > 0) {
            $min = (int)$filters['resources_min'];
            $request .= " AND pspy.`metal` >= 0 AND pspy.`crystal` >= 0 AND pspy.`deuterium` >= 0";
            $request .= " AND (pspy.`metal` + pspy.`crystal` + pspy.`deuterium`) >= " . $min;
        }

        // Defense filter
        if (!empty($filters['defense'])) {
            if ($filters['defense'] === 'yes') {
                // At least one defense field > 0 (defense section visible and non-empty)
                $request .= " AND (`pspy`.`LM` > 0 OR `pspy`.`LLE` > 0 OR `pspy`.`LLO` > 0 OR `pspy`.`CG` > 0 OR `pspy`.`AI` > 0 OR `pspy`.`LP` > 0 OR `pspy`.`PB` > 0 OR `pspy`.`GB` > 0 OR `pspy`.`MIC` > 0 OR `pspy`.`MIP` > 0)";
            } elseif ($filters['defense'] === 'no') {
                // Defense section was spied (LM >= 0) but all values are 0
                $request .= " AND `pspy`.`LM` >= 0 AND `pspy`.`LM` = 0 AND `pspy`.`LLE` = 0 AND `pspy`.`LLO` = 0 AND `pspy`.`CG` = 0 AND `pspy`.`AI` = 0 AND `pspy`.`LP` = 0 AND `pspy`.`PB` = 0 AND `pspy`.`GB` = 0 AND `pspy`.`MIC` = 0 AND `pspy`.`MIP` = 0";
            } elseif ($filters['defense'] === 'unknown') {
                // Defense section not visible (all fields = -1)
                $request .= " AND `pspy`.`LM` = -1";
            }
        }

        // Incomplete report filter: show only reports where the defense section was not spied
        if (!empty($filters['incomplete']) && (int)$filters['incomplete'] === 1) {
            $request .= " AND `pspy`.`LM` = -1";
        }

        $request .= " ORDER BY " . $ordered_by;
        $result = $this->db->sql_query($request);

        while (($row_data = $this->db->sql_fetch_row($result)) !== false && $row_data !== null) {
            list($spy_id, $galaxy, $system, $row, $datadate, $sender_name, $moon, $ally, $player, $status, $metal, $crystal, $deuterium) = $row_data;

            $total_resources = ($metal >= 0 && $crystal >= 0 && $deuterium >= 0)
                ? ($metal + $crystal + $deuterium)
                : -1;

            $favorite[$spy_id] = array(
                "spy_id" => $spy_id, "spy_galaxy" => $galaxy,
                "spy_system" => $system, "spy_row" => $row, "player" => $player,
                "ally" => $ally, "moon" => $moon, "status" => $status, "datadate" => $datadate,
                "poster" => $sender_name,
                "metal" => $metal, "crystal" => $crystal, "deuterium" => $deuterium,
                "total_resources" => $total_resources,
            );
        }
        return $favorite;
    }


    /**
    * Retrieves detailed information for a spy report.
     *
     * @param int $id_RE The unique identifier of the spy report to retrieve.
     * @return array An associative array containing detailed information about the spy report,
     *               including resources, activities, structures, fleet, technologies, probabilities,
     *               and report date.
     */
    public function get_spy_Id(int $id_RE)
    {
        $query = "SELECT `astro_object_id`, `metal`, `crystal`, `deuterium`, `energie`, `activite`, `M`, `C`, `D`, `CES`, `CEF`, `UdR`, `UdN`, `CSp`, `HM`, `HC`,
        `HD`, `Lab`, `Ter`, `Silo`, `Dock`, `DdR`, `BaLu`, `Pha`, `PoSa`, `LM`, `LLE`, `LLO`, `CG`, `AI`, `LP`, `PB`, `GB`, `MIC`, `MIP`, `PT`, `GT`, `CLE`, `CLO`, `CR`, `VB`, `VC`, `REC`, `SE`, `BMD`,
        `DST`, `EDLM`, `SAT`, `TRA`, `FOR`, `FAU`, `ECL`, `Esp`, `Ordi`, `Armes`, `Bouclier`, `Protection`, `NRJ`, `Hyp`, `RC`, `RI`, `PH`, `Laser`, `Ions`, `Plasma`, `RRI`, `Graviton`, `Astrophysique`,
        `dateRE`, `proba` FROM " . TABLE_PARSEDSPY . " WHERE `id`= {$id_RE}";
        $result = $this->db->sql_query($query);

        return $this->db->sql_fetch_assoc($result);
    }

    /**
    * Retrieves spy data for a given astronomical object.
     *
     * @param int $astro_object_id The ID of the astronomical object for which the spy data is to be retrieved.
     * @return array An array of associative arrays, where each entry contains detailed spy report information
     *               such as planet name, resources (metal, crystal, deuterium, energy), activity, building levels,
     *               defenses, fleet composition, technology levels, report date, and probability.
     */
    public function get_spy_data(int $astro_object_id)
    {
        $query = "SELECT `planet_name`, `astro_object_id`, `metal`, `crystal`, `deuterium`, `energie`, `activite`, `M`, `C`, `D`, `CES`, `CEF`, `UdR`, `UdN`, `CSp`, `HM`, `HC`,
        `HD`, `Lab`, `Ter`, `Silo`, `Dock`, `DdR`, `BaLu`, `Pha`, `PoSa`, `LM`, `LLE`, `LLO`, `CG`, `AI`, `LP`, `PB`, `GB`, `MIC`, `MIP`, `PT`, `GT`, `CLE`, `CLO`, `CR`, `VB`, `VC`, `REC`, `SE`, `BMD`,
        `DST`, `EDLM`, `SAT`, `TRA`, `FOR`, `FAU`, `ECL`, `Esp`, `Ordi`, `Armes`, `Bouclier`, `Protection`, `NRJ`, `Hyp`, `RC`, `RI`, `PH`, `Laser`, `Ions`, `Plasma`, `RRI`, `Graviton`, `Astrophysique`,
        `dateRE`, `proba` FROM " . TABLE_PARSEDSPY . " WHERE `astro_object_id`='$astro_object_id' ORDER BY `dateRE` DESC ";
        $result = $this->db->sql_query($query);

        $tResult = array();
        while ($row = $this->db->sql_fetch_assoc($result)) {
            $tResult[] = $row;
        }
        return $tResult;
    }

    /**
    * Retrieves the number of active spy reports for a given planet.
     *
     * @param int $galaxy The galaxy number of the planet.
     * @param int $system The system number of the planet.
     * @param int $row The row number of the planet.
     * @return int The count of active spy reports for the specified planet.
     */
    public function get_nb_spy_by_planet(int $galaxy, int $system, int $row)
    {
        $request = "SELECT COUNT(pspy.id) as spy_count
                FROM " . TABLE_PARSEDSPY . " pspy
                INNER JOIN " . TABLE_USER_BUILDING . " astro ON pspy.astro_object_id = astro.id
                INNER JOIN " . TABLE_GAME_POSITION . " position ON position.id = astro.position_id
                AND position.galaxy = " . $galaxy . "
                AND position.system = " . $system . "
                AND position.row = " . $row;

        $result = $this->db->sql_query($request);
        $data = $this->db->sql_fetch_assoc($result);
        $nb_spy = $data ? (int)$data['spy_count'] : 0;

        return $nb_spy;
    }

    /**
    * Retrieves the list of active spy reports for an astronomical object.
     *
     * @param int $astroObjectId The ID of the astro object for which active spy reports are to be retrieved.
     * @return array An array of spy reports, where each report contains the spy ID, user name of the sender,
     *               and the date of the report.
     */
    public function get_spy_id_list_by_planet(int $astroObjectId)
    {
        $request = "SELECT spy.`id`, u.`name`, spy.`dateRE` "; //, `is_moon`";
        $request .= " FROM " . TABLE_PARSEDSPY . " spy LEFT JOIN " . TABLE_USER . " u ON u.`id` = spy.`sender_id`";
        $request .= " WHERE spy.`active` = '1'  AND spy.`astro_object_id` = '$astroObjectId'";
        $request .= " ORDER BY spy.`dateRE` DESC";
        $result = $this->db->sql_query($request);
        $tResult = array();
        while ($row = $this->db->sql_fetch_assoc($result)) {
            $tResult[] = array(
                'spy_id' => $row['id'],
                'user_name' => $row['name'],
                'dateRE' => $row['dateRE']
            );
            //   ,"is_moon" => $row['is_moon']);
        }
        return  $tResult;
    }

    /**
    * Deletes a spy report by its identifier.
     *
     * @param int $spy_id The ID of the spy report to be deleted.
     * @return void
     */
    public function delete_spy($spy_id)
    {
        $spy_id = (int)$spy_id;

        $request = "DELETE `pspy`, `favorite` FROM " . TABLE_PARSEDSPY . " `pspy`";
        $request .= " LEFT JOIN " . TABLE_USER_SPY . " `favorite` ON `favorite`.`spy_id` = `pspy`.`id`";
        $request .= " WHERE `pspy`.`id` = " . $spy_id;
        $this->db->sql_query($request);
    }

    /**
    * Deletes a spy report using its identifier and sender.
     *
     * @param int $spy_id The unique identifier of the spy report to be deleted.
     * @param int $user_id The ID of the sender associated with the spy report.
     * @return void This method does not return any value.
     */
    public function delete_spy_by_senderId($spy_id, $user_id)
    {
        $spy_id = (int)$spy_id;
        $user_id = (int)$user_id;

        $request = "DELETE `pspy`, `favorite` FROM " . TABLE_PARSEDSPY . " `pspy`";
        $request .= " LEFT JOIN " . TABLE_USER_SPY . " `favorite` ON `favorite`.`spy_id` = `pspy`.`id`";
        $request .= " WHERE `pspy`.`id` = " . $spy_id . " AND `pspy`.`sender_id` = " . $user_id;
        $this->db->sql_query($request);
    }


    /**
    * Deletes expired or inactive spy reports.
     *
     * @param int $limit_time The timestamp used to determine expiration. Spy reports with a date earlier than this value, or marked as inactive, will be deleted.
     * @return void
     */
    public function delete_expired_spies($limit_time)
    {
        $limit_time = (int)$limit_time;

        $request = "DELETE `pspy`, `favorite` FROM " . TABLE_PARSEDSPY . " `pspy`";
        $request .= " LEFT JOIN " . TABLE_USER_SPY . " `favorite` ON `favorite`.`spy_id` = `pspy`.`id`";
        $request .= " WHERE `pspy`.`active` = '0' OR `pspy`.`dateRE` < " . $limit_time;
        $this->db->sql_query($request);
    }
}
