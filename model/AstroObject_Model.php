<?php

/**
 * Database Model
 *
 * @package OGSpy
 * @subpackage Model
 * @author Itori
 * @copyright Copyright &copy; 2016, https://ogsteam.eu/
 * @license https://opensource.org/licenses/gpl-license.php GNU Public License
 * @version 3.4.0
 */

namespace Ogsteam\Ogspy\Model;

use Ogsteam\Ogspy\Abstracts\Model_Abstract;
use Ogsteam\Ogspy\Helper\SearchCriteria_Helper;

class AstroObject_Model extends Model_Abstract
{
    /**
     * Resizes the universe by removing entries in the user building table that exceed the specified galaxy and system limits.
     *
     * This method executes a SQL query to delete records from the database where the galaxy number is greater than the specified new galaxy limit
     * or the system number is greater than the specified new system limit.
     *
     * @param int $newGalaxy The maximum allowed galaxy value. Entries with a galaxy number greater than this value will be deleted.
     * @param int $newSystem The maximum allowed system value. Entries with a system number greater than this value will be deleted.
     *
     * @return void This method does not return any value.
     */
    public function resize_universe($newGalaxy, $newSystem)
    {
        $newGalaxy = (int)$newGalaxy;
        $newSystem = (int)$newSystem;

        $positionFilter = "SELECT `id` FROM " . TABLE_GAME_POSITION
            . " WHERE `galaxy` > $newGalaxy OR `system` > $newSystem";
        $objects = $this->fetchIntegerColumn(
            "SELECT `id` FROM " . TABLE_USER_BUILDING . " WHERE `position_id` IN ($positionFilter)",
            'id'
        );
        $this->delete_objects($objects);
        $this->db->sql_query("DELETE FROM " . TABLE_GAME_POSITION . " WHERE `galaxy` > $newGalaxy OR `system` > $newSystem");
        $this->db->sql_query("DELETE FROM " . TABLE_GAME_DEBRIS_FIELD . " WHERE `galaxy` > $newGalaxy OR `system` > $newSystem");
    }

    /**
     * Deletes astro objects and every row whose meaning depends on them.
     * Combat reports are removed as a whole when a deleted object is either
     * the report target or one of its round participants.
     *
     * @param int[] $astroObjectIds
     * @param bool $manageTransaction Set to false when the caller already owns the transaction.
     * @param bool $cleanupEmptyPositions Set to false when positions are reused in the same transaction.
     */
    public function delete_objects(
        array $astroObjectIds,
        bool $manageTransaction = true,
        bool $cleanupEmptyPositions = true
    ): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $astroObjectIds), static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return;
        }

        $idList = implode(',', $ids);
        if ($manageTransaction) {
            $this->db->sql_transaction('begin');
        }
        try {
            $positionIds = $this->fetchIntegerColumn(
                "SELECT DISTINCT `position_id` FROM " . TABLE_USER_BUILDING . " WHERE `id` IN ($idList)",
                'position_id'
            );
            $combatReportIds = $this->fetchIntegerColumn(
                "SELECT `id_rc` FROM " . TABLE_PARSEDRC . " WHERE `astro_object_id` IN ($idList)"
                . " UNION SELECT round.`id_rc` FROM " . TABLE_PARSEDRCROUND . " round"
                . " INNER JOIN " . TABLE_ROUND_ATTACK . " attack ON attack.`id_rcround` = round.`id_rcround`"
                . " WHERE attack.`astro_object_id` IN ($idList)"
                . " UNION SELECT round.`id_rc` FROM " . TABLE_PARSEDRCROUND . " round"
                . " INNER JOIN " . TABLE_ROUND_DEFENSE . " defense ON defense.`id_rcround` = round.`id_rcround`"
                . " WHERE defense.`astro_object_id` IN ($idList)",
                'id_rc'
            );
            $this->deleteCombatReports($combatReportIds);

            $spyIds = $this->fetchIntegerColumn(
                "SELECT `id` FROM " . TABLE_PARSEDSPY . " WHERE `astro_object_id` IN ($idList)",
                'id'
            );
            if ($spyIds !== []) {
                $spyIdList = implode(',', $spyIds);
                $this->db->sql_query("DELETE FROM " . TABLE_USER_SPY . " WHERE `spy_id` IN ($spyIdList)");
            }
            $this->db->sql_query("DELETE FROM " . TABLE_PARSEDSPY . " WHERE `astro_object_id` IN ($idList)");

            foreach ([
                TABLE_GAME_ASTRO_OBJECT_BUILDING,
                TABLE_GAME_LIFEFORM_BUILDING,
                TABLE_GAME_LIFEFORM_RESEARCH,
                TABLE_GAME_LIFEFORM_RESOURCE,
                TABLE_GAME_LIFEFORM_RESOURCE_HISTORY,
                TABLE_GAME_PLAYER_DEFENSE,
                TABLE_GAME_PLAYER_FLEET,
            ] as $table) {
                $this->db->sql_query("DELETE FROM {$table} WHERE `astro_object_id` IN ($idList)");
            }

            // Remove pre-existing orphan participant rows as well.
            $this->db->sql_query("DELETE FROM " . TABLE_ROUND_ATTACK . " WHERE `astro_object_id` IN ($idList)");
            $this->db->sql_query("DELETE FROM " . TABLE_ROUND_DEFENSE . " WHERE `astro_object_id` IN ($idList)");
            $this->db->sql_query("DELETE FROM " . TABLE_USER_BUILDING . " WHERE `id` IN ($idList)");
            if ($cleanupEmptyPositions && $positionIds !== []) {
                $positionIdList = implode(',', $positionIds);
                $this->db->sql_query(
                    "DELETE position FROM " . TABLE_GAME_POSITION . " position"
                    . " LEFT JOIN " . TABLE_USER_BUILDING . " object ON object.`position_id` = position.`id`"
                    . " WHERE position.`id` IN ($positionIdList) AND object.`id` IS NULL"
                );
            }
            if ($manageTransaction) {
                $this->db->sql_transaction('commit');
            }
        } catch (\Throwable $exception) {
            if ($manageTransaction) {
                $this->db->sql_transaction('rollback');
            }
            throw $exception;
        }
    }

    /** @param int[] $combatReportIds */
    private function deleteCombatReports(array $combatReportIds): void
    {
        if ($combatReportIds === []) {
            return;
        }

        $reportIdList = implode(',', $combatReportIds);
        $roundIds = $this->fetchIntegerColumn(
            "SELECT `id_rcround` FROM " . TABLE_PARSEDRCROUND . " WHERE `id_rc` IN ($reportIdList)",
            'id_rcround'
        );
        if ($roundIds !== []) {
            $roundIdList = implode(',', $roundIds);
            $this->db->sql_query("DELETE FROM " . TABLE_ROUND_ATTACK . " WHERE `id_rcround` IN ($roundIdList)");
            $this->db->sql_query("DELETE FROM " . TABLE_ROUND_DEFENSE . " WHERE `id_rcround` IN ($roundIdList)");
        }
        $this->db->sql_query("DELETE FROM " . TABLE_PARSEDRCROUND . " WHERE `id_rc` IN ($reportIdList)");
        $this->db->sql_query("DELETE FROM " . TABLE_PARSEDRC . " WHERE `id_rc` IN ($reportIdList)");
    }

    /** @return int[] */
    private function fetchIntegerColumn(string $query, string $column): array
    {
        $result = $this->db->sql_query($query);
        $values = [];
        while ($row = $this->db->sql_fetch_assoc($result)) {
            $values[] = (int)$row[$column];
        }
        return $values;
    }

    /**
     * Retrieves a detailed overview of planets and moons within a specified galaxy and system range.
     *
     * This method fetches data for all slots (1-15) in each system within a specified range,
     * including information about planets, players, alliances, and moons. The data is returned
     * in a multi-dimensional array, organized by system and slot, with each entry containing
     * attributes such as player status, phalanx level, gate level, and update metadata.
     *
     * @param int $galaxy The galaxy number for which data should be retrieved.
     * @param int $system_down The starting system number of the range.
     * @param int $system_up The ending system number of the range.
     *
     * @return array A multi-dimensional array representing the population in the given galaxy and system range.
     *               Each entry contains associated data for planets, moons, players, and alliances.
     */
    public function get_system(int $galaxy, int $system_down, int $system_up)
    {
        $population = array();
        // Initialize population array for all slots
        for ($s_idx = $system_down; $s_idx <= $system_up; $s_idx++) {
            foreach (range(1, 15) as $r_idx) {
                $population[$s_idx][$r_idx] = array(
                    "type" => "planet", // Actual data, can override default type
                    "galaxy" => $galaxy,
                    "system" => $s_idx,
                    "row" => $r_idx,
                    "ally_id" => "", // Ally ID from game_ally table
                    "ally_name" => "",
                    "player_id" => "", // Player ID from game_player table
                    "player_name" => "",
                    "Pha" => "",
                    "PoSa" => "",
                    "planet_name" => "", // Planet name
                    "status" => "",
                    "last_update" => "", // Planet last update (p.last_update)
                    "last_update_moon" => "", // From planet's record: p.last_update_moon
                    "last_update_user_id" => "", // Added for user ID of last update
                    "last_update_user_name" => "", // Added for user name of last update
                    "player_last_active" => "" // Player's datadate: gp.datadate
                );
            }
        }

        // 1. Fetch Planets and their direct associated data (player, ally)
        $planet_request = "
                SELECT
                    position.`galaxy`,
                    position.`system`,
                    position.`row`,
                    p.`name` AS planet_name,
                    building.`Pha` AS phalanx,
                    building.`PoSa` AS gate,
                    p.`last_update` AS planet_last_update,
                    p.`last_update_user_id`,
                    u.name AS last_update_user_name,
                    gp.`name` AS player_name,
                    gp.`id` AS player_id,
                    gp.`status` AS player_status,
                    gp.`datadate` AS player_datadate,
                    ga.`id` AS ally_id,
                    ga.`name` AS ally_name,
                    ga.`tag` AS ally_tag
                FROM `" . TABLE_USER_BUILDING . "` p
                INNER JOIN `" . TABLE_GAME_POSITION . "` position ON position.`id` = p.`position_id`
                LEFT JOIN `" . TABLE_GAME_ASTRO_OBJECT_BUILDING . "` building ON building.`astro_object_id` = p.`id`
                LEFT JOIN `" . TABLE_GAME_PLAYER . "` gp ON gp.`id` = p.`player_id`
                LEFT JOIN `" . TABLE_GAME_ALLY . "` ga ON ga.`id` = gp.`ally_id`
                LEFT JOIN `" . TABLE_USER . "` u ON u.`id` = p.`last_update_user_id`
                WHERE
                    p.`type` = 'planet'
                    AND position.`galaxy` = " . $galaxy . "
                    AND position.`system` BETWEEN " . $system_down . " AND " . $system_up . "
                ORDER BY
                    position.`system`,
                    position.`row`
            ";

        $planet_result = $this->db->sql_query($planet_request);

        if ($this->db->sql_numrows($planet_result) > 0) {
            while ($p_row = $this->db->sql_fetch_assoc($planet_result)) {
                $s = $p_row['system'];
                $r = $p_row['row'];

                // $population[$s][$r] is guaranteed to exist due to pre-initialization
                $population[$s][$r]['planet_name'] = $p_row['planet_name'] ?? "";
                $population[$s][$r]['ally_name'] = $p_row['ally_tag'] ?? "";
                $population[$s][$r]['ally_id'] = $p_row['ally_id'] ?? "";
                $population[$s][$r]['player_name'] = $p_row['player_name'] ?? "";
                $population[$s][$r]['player_id'] = $p_row['player_id'] ?? "";
                $population[$s][$r]['status'] = $p_row['player_status'] ?? "";
                $population[$s][$r]['Pha'] = $p_row['phalanx'] ?? "0";
                $population[$s][$r]['PoSa'] = $p_row['gate'] ?? "0";
                $population[$s][$r]['last_update'] = $p_row['planet_last_update'] ?? "";
                $population[$s][$r]['last_update_user_id'] = $p_row['last_update_user_id'] ?? ""; // Added user ID
                $population[$s][$r]['last_update_user_name'] = $p_row['last_update_user_name'] ?? ""; // Added user ID
                $population[$s][$r]['player_last_active'] = $p_row['player_datadate'] ?? "";
            }
        }
        // 2. Fetch Moons in the same range
        $moon_request = "SELECT position.`galaxy`, position.`system`, position.`row`, moon.`name` AS moon_name, building.`Pha` AS phalanx_level, building.`PoSa` AS gate_level, moon.`last_update_moon` " .
            "FROM `" . TABLE_USER_BUILDING . "` moon " .
            "INNER JOIN `" . TABLE_GAME_POSITION . "` position ON position.`id` = moon.`position_id` " .
            "LEFT JOIN `" . TABLE_GAME_ASTRO_OBJECT_BUILDING . "` building ON building.`astro_object_id` = moon.`id` " .
            "WHERE moon.`type` = 'moon' " .
            "  AND position.`galaxy` = " . $galaxy .
            "  AND position.`system` BETWEEN " . $system_down . " AND " . $system_up;

        $moon_result = $this->db->sql_query($moon_request);
        $moons_details = [];
        if ($this->db->sql_numrows($moon_result) > 0) {
            while ($m_row = $this->db->sql_fetch_assoc($moon_result)) {
                $s = $m_row['system'];
                $r = $m_row['row'];
                if (!isset($moons_details[$s])) {
                    $moons_details[$s] = [];
                }
                $moons_details[$s][$r] = $m_row;
            }
        }

        // 3. Merge Moon data into Population array
        for ($s_idx = $system_down; $s_idx <= $system_up; $s_idx++) {
            foreach (range(1, 15) as $r_idx) {
                if (isset($moons_details[$s_idx][$r_idx])) {
                    $moon_info = $moons_details[$s_idx][$r_idx];
                    $population[$s_idx][$r_idx]['type'] = 'moon'; // Set type to 'moon' for moon entries
                    // $population[$s_idx][$r_idx]['moon_name'] = $moon_info['moon_name'] ?? ""; // Uncomment if moon name is needed in the view
                    $population[$s_idx][$r_idx]['Pha'] = $moon_info['phalanx_level'] ?? "";
                    $population[$s_idx][$r_idx]['PoSa'] = $moon_info['gate_level'] ?? "";
                    $population[$s_idx][$r_idx]['last_update_moon'] = $moon_info['last_update_moon'] ?? "";
                }
            }
        }
        return $population;
    }

    public function getDebrisFields(int $galaxy, int $system): array
    {
        $result = $this->db->sql_query('SELECT `position`, `metal`, `crystal`, `deuterium`, `observed_at` FROM '
            . TABLE_GAME_DEBRIS_FIELD . ' WHERE `galaxy` = ' . $galaxy . ' AND `system` = ' . $system);
        $fields = [];
        while ($field = $this->db->sql_fetch_assoc($result)) {
            $fields[$field['position']] = $field;
        }
        return $fields;
    }

    /**
     * Retrieves the number of planets within a specified galaxy and system range.
     *
     * This method counts the number of entries in the user building table
     * that are of type 'planet' and fall within the specified galaxy and
     * system range.
     *
     * @param int $galaxy The galaxy to search within.
     * @param int $system_down The lower bound of the system range.
     * @param int $system_up The upper bound of the system range.
     * @return int The number of planets found within the specified parameters.
     */
    public function get_nb_planets(int $galaxy, int $system_down, int $system_up)
    {
        $request = "SELECT count(*) FROM " . TABLE_USER_BUILDING . " object";
        $request .= " INNER JOIN " . TABLE_GAME_POSITION . " position ON position.`id` = object.`position_id`";
        $request .= " WHERE object.`type` = 'planet' AND position.`galaxy` = " . $galaxy;
        $request .= " AND position.`system` BETWEEN " . $system_down . " AND " . ($system_up);

        $result = $this->db->sql_query($request);
        $row = $this->db->sql_fetch_row($result);
        $nb_planet = (is_array($row) && isset($row[0])) ? (int)$row[0] : 0;

        return $nb_planet;
    }

    /**
     * Calculates the number of empty planets within a specified range of systems in a galaxy.
     *
     * This method determines the total number of potential planets in the given systems
     * and subtracts the number of planets already occupied. The data is retrieved by
     * querying the database to count the occupied planets in the specified range.
     *
     * @param int $galaxy The galaxy in which to count empty planets.
     * @param int $system_down The starting system in the range.
     * @param int $system_up The ending system in the range.
     * @return int The total number of empty planets in the specified galaxy and system range.
     */
    public function get_nb_empty_planets(int $galaxy, int $system_down, int $system_up)
    {
        $totalPlanets = (1 + ($system_up - $system_down)) * 15;

        $request = "SELECT count(*) FROM " . TABLE_USER_BUILDING . " object";
        $request .= " INNER JOIN " . TABLE_GAME_POSITION . " position ON position.`id` = object.`position_id`";
        $request .= " WHERE object.`type` = 'planet' AND position.`galaxy` = " . $galaxy;
        $request .= " AND position.`system` BETWEEN " . $system_down . " AND " . ($system_up);

        $result = $this->db->sql_query($request);
        $row = $this->db->sql_fetch_row($result);
        $nb_planet_used = (is_array($row) && isset($row[0])) ? (int)$row[0] : 0;

        return $totalPlanets - $nb_planet_used;
    }

    /**
     * Retrieves the last update timestamp for systems within a specified range in a galaxy.
     *
     * This method executes a SQL query to fetch the maximum value of the `last_update`
     * column from the user building table for a specified galaxy and a range of systems.
     *
     * @param int $galaxy The galaxy identifier to filter the query results.
     * @param int $system_down The lower bound of the system range.
     * @param int $system_up The upper bound of the system range.
     * @return string|null The last update timestamp retrieved from the database, or null if no data is found.
     */
    public function get_last_update(int $galaxy, int $system_down, int $system_up)
    {
        $request = "SELECT MAX(object.`last_update`) FROM " . TABLE_USER_BUILDING . " object";
        $request .= " INNER JOIN " . TABLE_GAME_POSITION . " position ON position.`id` = object.`position_id`";
        $request .= " WHERE position.`galaxy` = " . $galaxy;
        $request .= " AND position.`system` BETWEEN " . $system_down . " AND " . ($system_up);

        $result = $this->db->sql_query($request);
        $row = $this->db->sql_fetch_row($result);
        $last_update = (is_array($row) && isset($row[0])) ? $row[0] : null;

        return $last_update;
    }

    /**
     * Retrieves a list of ally tags from the database.
     *
     * This method executes a SQL query to fetch distinct ally tags
     * from the user building and game ally tables, where the tags are
     * not null or empty. The results are ordered alphabetically by ally tag.
     *
     * @return array An array of ally tags retrieved from the database.
     */
    public function get_ally_list()
    {
        $ally_list = [];

        $request = "SELECT DISTINCT ally.`tag` AS `ally` FROM `" . TABLE_USER_BUILDING . "` aub ";
        $request .= "INNER JOIN `" . TABLE_GAME_PLAYER . "` player ON aub.`player_id` = player.`id` ";
        $request .= "INNER JOIN `" . TABLE_GAME_ALLY . "` ally ON player.`ally_id` = ally.`id` ";
        $request .= "WHERE ally.`tag` IS NOT NULL AND ally.`tag` != '' ";
        $request .= "ORDER BY `ally` ASC"; // Order by the alias

        $result = $this->db->sql_query($request);

        if ($result) {
            while ($row = $this->db->sql_fetch_assoc($result)) {
                $ally_list[] = $row["ally"];
            }
        }
        return $ally_list;
    }

    /**
     * Retrieves the positions of ally members within a specific galaxy and system range.
     *
     * This method performs a SQL query to fetch positional data and player names
     * for members of a specified alliance within a given galaxy and system range.
     * The results are ordered by player name, galaxy, system, and row.
     *
     * @param int $galaxy The galaxy number to search within.
     * @param int $system_down The lower bound of the system range.
     * @param int $system_up The upper bound of the system range.
     * @param string $ally_tag_filter The tag of the ally to filter positions by.
     *
     * @return array An array of positions, where each position contains the "galaxy",
     *               "system", "row", and "player" keys.
     */
    public function get_ally_position(int $galaxy, int $system_down, int $system_up, string $ally_tag_filter)
    {
        global $log;
        $escaped_ally_tag = $this->db->sql_escape_string($ally_tag_filter);

        $request = "SELECT position.`galaxy`, position.`system`, position.`row`, gp.`name` AS player_name ";
        $request .= "FROM `" . TABLE_USER_BUILDING . "` aub ";
        $request .= "INNER JOIN `" . TABLE_GAME_POSITION . "` position ON position.`id` = aub.`position_id` ";
        $request .= "INNER JOIN `" . TABLE_GAME_PLAYER . "` gp ON aub.`player_id` = gp.`id` ";
        $request .= "INNER JOIN `" . TABLE_GAME_ALLY . "` ga ON gp.`ally_id` = ga.`id` ";
        $request .= "WHERE position.`galaxy` = " . $galaxy . " ";
        $request .= "AND position.`system` BETWEEN " . $system_down . " AND " . $system_up . " ";
        $request .= "AND ga.`tag` LIKE '" . $escaped_ally_tag . "' ";
        $request .= "ORDER BY gp.`name`, position.`galaxy`, position.`system`, position.`row`";

        $result = $this->db->sql_query($request);
        $population = array();

        if (!$result) {
            $log->error("[OGSpy_AstroObject_Model] get_ally_position - SQL Query FAILED!", ['error' => $this->db->sql_error()]);
        } else {
            while ($row_data = $this->db->sql_fetch_row($result)) {
                $population[] = array(
                    "galaxy" => $row_data[0],
                    "system" => $row_data[1],
                    "row" => $row_data[2],
                    "player" => $row_data[3] // player_name from gp.name is stored in 'player' key for consistency
                );
            }
            $log->info("[OGSpy_AstroObject_Model] get_ally_position - Number of positions found: " . count($population));
            $log->debug("[OGSpy_AstroObject_Model] get_ally_position - Returned population data:", ['population' => $population]); // Changed to debug for potentially large data
        }

        return $population;
    }

    /**
     * Retrieves the name of a planet by its astronomical object ID.
     *
     * This method executes a SQL query to fetch the name of a planet
     * from the user building table where the ID matches the provided
     * astronomical object ID and the type is set to 'planet'.
     *
     * @param int $astroObjectId The unique ID of the astronomical object used to identify the planet.
     * @return array|null An associative array containing the planet's name if found, or null if no match is found.
     */
    public function getPlanetNameByObjectId(int $astroObjectId)
    {
        $request_astre_name = "SELECT `name` FROM " . TABLE_USER_BUILDING . " WHERE `id` = " . $astroObjectId . " AND `type` = 'planet'";
        $result_astre_name = $this->db->sql_query($request_astre_name);
        [$astre_name] = $this->db->sql_fetch_row($result_astre_name); //Récupère le nom de la planète

        return $astre_name;
    }

    /**
     * Retrieves the name of a player associated with a specific astronomical object.
     *
     * This method executes a SQL query to fetch the name of the player
     * linked to the given astronomical object's ID by joining the user building
     * and game player tables.
     *
     * @param int $astroObject_id The ID of the astronomical object used to identify the player.
     * @return string The string containing the player's name retrieved from the database.
     */
    public function get_player_name(int $astroObject_id): string
    {
        $request_player_name = "SELECT p.`name` FROM " . TABLE_USER_BUILDING . " obj INNER JOIN " . TABLE_GAME_PLAYER . " p ON obj.player_id = p.id WHERE obj.`id` = " . $astroObject_id;
        $result_player_name = $this->db->sql_query($request_player_name);
        [$playerName] = $this->db->sql_fetch_row($result_player_name); //Récupère le nom du joueur
        return $playerName;
    }

    /**
     * Retrieves the planet ID based on given galaxy, system, and row coordinates.
     *
     * This method executes a SQL query to fetch the ID of a planet from the database
     * that matches the provided galaxy, system, and row coordinates.
     *
     * @param int $galaxy The galaxy coordinate of the planet.
     * @param int $system The system coordinate of the planet.
     * @param int $row The row coordinate of the planet.
     * @return int|null The ID of the planet if found, or null if no match is found.
     */
    public function get_planetId_by_coordinates(int $galaxy, int $system, int $row)
    {
        $request_planet_id = "SELECT object.`id` FROM " . TABLE_USER_BUILDING . " object"
            . " INNER JOIN " . TABLE_GAME_POSITION . " position ON position.`id` = object.`position_id`"
            . " WHERE object.`type` = 'planet' AND position.`galaxy` = " . $galaxy
            . " AND position.`system` = " . $system . " AND position.`row` = " . $row;
        $result_planet_id = $this->db->sql_query($request_planet_id);
        return $this->db->sql_fetch_row($result_planet_id)[0] ?? null;
    }

    /**
     * Retrieves the coordinates of a planet based on its object ID.
     *
     * This method executes a SQL query to fetch the galaxy, system, and row
     * values associated with a specific astronomical object ID from the user
     * building database table.
     *
     * @param int $astroObject_id The ID of the astronomical object for which to retrieve the coordinates.
     * @return array An array containing the galaxy, system, and row coordinates of the planet.
     */
    public function getPlanetCoordsByObjectId(int $astroObject_id): array
    {
        $galaxy = 0;
        $system = 0;
        $row = 0;

        $request_planet_id = "SELECT position.`galaxy`, position.`system`, position.`row`"
            . " FROM " . TABLE_USER_BUILDING . " object"
            . " INNER JOIN " . TABLE_GAME_POSITION . " position ON position.`id` = object.`position_id`"
            . " WHERE object.`id` = " . $astroObject_id;
        $result_planet_id = $this->db->sql_query($request_planet_id);
        if ($result_planet_id) {
            [$galaxy, $system, $row] = $this->db->sql_fetch_row($result_planet_id);
        }

        return [$galaxy, $system, $row];
    }


    /**
     * Retrieves a list of phalanxes in a specific galaxy.
     *
     * This method executes a SQL query to fetch information about moons equipped with phalanxes
     * in the specified galaxy. The result includes details such as galaxy, system, row, moon name,
     * player name, ally tag, gate level, and phalanx level.
     *
     * @param int $galaxy The galaxy number to search for phalanxes.
     * @return array An array of data about phalanxes, where each item contains the galaxy, system, row,
     *               moon name, ally tag, player name, gate level, and phalanx level.
     */
    public function get_phalanx(int $galaxy): array
    {
        $req = "SELECT position.`galaxy`, position.`system`, position.`row`, building.`Pha`, building.`PoSa`, ub.`name`, gp.`name` AS player_name, ga.`tag` AS ally_tag
                FROM " . TABLE_USER_BUILDING . " ub
                INNER JOIN " . TABLE_GAME_POSITION . " position ON position.`id` = ub.`position_id`
                INNER JOIN " . TABLE_GAME_ASTRO_OBJECT_BUILDING . " building ON building.`astro_object_id` = ub.`id`
                LEFT JOIN " . TABLE_GAME_PLAYER . " gp ON ub.`player_id` = gp.`id`
                LEFT JOIN " . TABLE_GAME_ALLY . " ga ON gp.`ally_id` = ga.`id`
                WHERE position.`galaxy` = '" . $galaxy . "' AND ub.`type` = 'moon' AND building.`Pha` > 0";

        $result = $this->db->sql_query($req);
        $data = array();
        //Construction liste phalanges
        while ($row = $this->db->sql_fetch_assoc($result)) {
            $data[] = array(
                'galaxy' => $row["galaxy"],
                'system' => $row["system"],
                'row' => $row["row"],
                'name' => $row["name"],
                'ally' => $row["ally_tag"], // Changed from $row["ally"]
                'player' => $row["player_name"], // Changed from $row["player"]
                'gate' => $row["PoSa"], // Assuming PoSa is gate, if not, this might need adjustment based on actual DB schema for gate
                'level' => $row["Pha"] // Assuming Pha is phalanx, if not, this might need adjustment
            );
        }

        return $data;
    }

    /**
    * Retrieves solar systems considered obsolete according to the specified criteria.
    * A system is considered obsolete when its last update is older
    * than a defined cutoff date.
     *
    * @param int $galaxy Galaxy number to check. If 0, searches across all galaxies.
    * @param int $system_down Lower bound of the solar system range to check.
    * @param int $system_up Upper bound of the solar system range to check.
    * @param int $indice Index of the obsolescence period to use from the $since array.
    * @param array $since Array containing available obsolescence periods.
    * @param bool $forMoon If true, searches obsolete moons. If false, searches obsolete planets.
    * @return array Associative array grouping obsolete systems by period, with galaxy, system, position, and last update.
     */
    public function get_galaxy_obsolete(int $galaxy, int $system_down, int $system_up, int $indice, array $since, bool $forMoon = false)
    {
        $obsolete = array();

        $field = $forMoon ? "last_update_moon" : "last_update";
        $type = $forMoon ? "moon" : "planet";
        $rowField = $forMoon ? ", position.`row`" : "";

        $request = "SELECT DISTINCT position.`galaxy`, position.`system`" . $rowField
            . " FROM " . TABLE_USER_BUILDING . " object"
            . " INNER JOIN " . TABLE_GAME_POSITION . " position ON position.`id` = object.`position_id`"
            . " WHERE object.`type` = '" . $type . "' AND object.`" . $field . "` BETWEEN " . $system_up . " AND " . $system_down;
        if ($galaxy != 0) {
            $request .= " AND position.`galaxy` = " . (int)$galaxy;
        }
        $request .= " ORDER BY position.`galaxy`, position.`system`";
        if ($forMoon) {
            $request .= ", position.`row`";
        }
        $request .= " LIMIT 0, 51";
        $result = $this->db->sql_query($request);


        while ($row = $this->db->sql_fetch_assoc($result)) {
            $request = "SELECT MIN(object.`" . $field . "`) FROM " . TABLE_USER_BUILDING . " object"
                . " INNER JOIN " . TABLE_GAME_POSITION . " position ON position.`id` = object.`position_id`"
                . " WHERE object.`type` = '" . $type . "' AND position.`galaxy` = " . $row["galaxy"]
                . " AND position.`system` = " . $row["system"];
            $result2 = $this->db->sql_query($request);
            $row_last_update = $this->db->sql_fetch_row($result2);
            $last_update = (is_array($row_last_update) && isset($row_last_update[0])) ? $row_last_update[0] : null;
            $row["last_update"] = $last_update;

            $obsolete[$since[$indice]][] = $row;
        }
        return $obsolete;
    }


    public function find(SearchCriteria_Helper $criteria, array $order_by = [], int $start = 0, int $number = 30)
    {
        // Modifié pour inclure les champs nécessaires et les alias correspondants à get_system
        $isMoonSearch = $criteria->getIsMoon();
        $objectDetails = $isMoonSearch
            ? "uni_building.`Pha`, uni_building.`PoSa`, uni.`last_update_moon`, NULL AS moon_id,"
            : "COALESCE(moon_building.`Pha`, uni_building.`Pha`) AS Pha, COALESCE(moon_building.`PoSa`, uni_building.`PoSa`) AS PoSa,"
                . " moon.`last_update_moon`, moon.`id` AS moon_id,";

        $select = "SELECT uni.`type`, position.`galaxy`, position.`system`, position.`row`, " . $objectDetails .
            " ally.`tag` AS ally_name, ally.`id` AS ally_id, player.`name` AS player_name, player.`id` AS player_id, player.`status` AS player_status," .
            " uni.`last_update`, user.`name` AS last_update_user_name, uni.`name` AS planet_name," .
            " uni.`last_update_user_id`, player.`datadate` AS player_last_active," .
            " debris.`metal`, debris.`crystal`, debris.`deuterium`, debris.`observed_at` AS debris_observed_at";
        $moonJoin = $isMoonSearch ? '' :
            " LEFT JOIN " . TABLE_USER_BUILDING . " moon"
            . " ON moon.`position_id` = uni.`position_id` AND moon.`type` = 'moon'"
            . " LEFT JOIN " . TABLE_GAME_ASTRO_OBJECT_BUILDING . " moon_building"
            . " ON moon_building.`astro_object_id` = moon.`id`";
        $request = " FROM " . TABLE_USER_BUILDING . " uni"
            . " INNER JOIN " . TABLE_GAME_POSITION . " position ON position.`id` = uni.`position_id`"
            . " LEFT JOIN " . TABLE_GAME_ASTRO_OBJECT_BUILDING . " uni_building ON uni_building.`astro_object_id` = uni.`id`"
            . $moonJoin .
            " LEFT JOIN " . TABLE_USER . "  user  ON uni.`last_update_user_id` = user.`id`" . // uni.last_update_user_id
            " LEFT JOIN " . TABLE_GAME_PLAYER . "  player  ON player.`id`  = uni.`player_id`" .
            " LEFT JOIN " . TABLE_GAME_ALLY . "  ally  ON ally.`id` = player.`ally_id`";

        $where = $isMoonSearch ? "uni.`type` = 'moon'" : "uni.`type` = 'planet'";
        if ($criteria->getPlayerName() != null) {
            if ($where != "") {
                $where .= " AND ";
            }
            $where .= " player.`name` LIKE '" . $this->db->sql_escape_string($criteria->getPlayerName()) . "'";
        }

        if ($criteria->getAllyName() != null) {
            if ($where != "") {
                $where .= " AND ";
            }
            $allyName = $this->db->sql_escape_string($criteria->getAllyName());
            $where .= " (ally.`name` LIKE '$allyName' OR ally.`tag` LIKE '$allyName')";
        }
        //Binu : changement de la comparaison
        if ($criteria->getPlanetName() !== null) {
            if ($where != "") {
                $where .= " AND ";
            }
            $where .= " uni.`name` LIKE '" . $this->db->sql_escape_string($criteria->getPlanetName()) . "'";
        }

        if ($criteria->getGalaxyDown() != null && $criteria->getGalaxyUp() != null) {
            if ($where != "") {
                $where .= " AND ";
            }
            $where .= " position.`galaxy` BETWEEN " . $criteria->getGalaxyDown() . " AND " . $criteria->getGalaxyUp();
        }

        if ($criteria->getSystemDown() != null && $criteria->getSystemUp() != null) {
            if ($where != "") {
                $where .= " AND ";
            }
            $where .= " position.`system` BETWEEN " . $criteria->getSystemDown() . " AND " . $criteria->getSystemUp();
        }

        if ($criteria->getRowDown() != null && $criteria->getRowUp() != null) {
            if ($where != "") {
                $where .= " AND ";
            }
            $where .= " position.`row` BETWEEN " . $criteria->getRowDown() . " AND " . $criteria->getRowUp();
        }

        if ($criteria->getIsInactive()) {
            if ($where != "") {
                $where .= " AND ";
            }
            $where .= " player.`status` LIKE ('%i%')";
        }

        if ($criteria->getIsSpied()) {
            $where .= " AND EXISTS (SELECT 1 FROM " . TABLE_USER_BUILDING . " target"
                . " INNER JOIN " . TABLE_PARSEDSPY . " spy ON spy.`astro_object_id` = target.`id`"
                . " WHERE target.`position_id` = uni.`position_id` AND spy.`active` = 1)";
        }

        if ($criteria->getUpdatedSince() !== null) {
            $updateField = $isMoonSearch ? 'uni.`last_update_moon`' : 'uni.`last_update`';
            $where .= " AND " . $updateField . " >= " . $criteria->getUpdatedSince();
        }

        $query = $select . $request . " LEFT JOIN " . TABLE_GAME_DEBRIS_FIELD . " debris"
            . " ON debris.`galaxy` = position.`galaxy` AND debris.`system` = position.`system` AND debris.`position` = position.`row`";
        if ($where != "") {
            $query .= " WHERE " . $where;
        }

        $i = 0;
        foreach ($order_by as $key => $value) {
            if ($i == 0) {
                $query .= " ORDER BY ";
            } else {
                $query .= ", ";
            }

            $column = in_array($key, ['galaxy', 'system', 'row'], true)
                ? "position.`{$key}`"
                : "`{$this->db->sql_escape_string($key)}`";
            $query .= $column;
            if ($value == 'DESC') {
                $query .= ' DESC';
            }
            $i++;
        }

        $query .= " LIMIT $start, $number";

        $queryCount = "SELECT count(*) " . $request;
        if ($where != "") {
            $queryCount .= " WHERE " . $where;
        }
        $result = $this->db->sql_query($queryCount);
        $row_count = $this->db->sql_fetch_row($result);
        $total_row = (is_array($row_count) && isset($row_count[0])) ? (int)$row_count[0] : 0;

        $result = $this->db->sql_query($query);

        // Transformation des résultats pour correspondre au format de get_system
        $raw_planets_data = array();
        while ($row = $this->db->sql_fetch_assoc($result)) {
            $raw_planets_data[] = $row;
        }

        $formatted_planets = array();
        foreach ($raw_planets_data as $planet_data) {
            $s = $planet_data['system'];
            $r = $planet_data['row'];

            // Initialiser l'entrée planète/lune avec la structure de type get_system
            $formatted_planets[] = array(
                "galaxy" => $planet_data['galaxy'],
                "system" => $s,
                "row" => $r,
                "ally_name" => $planet_data['ally_name'] ?? "",
                "ally_id" => $planet_data['ally_id'] ?? "",
                "player_name" => $planet_data['player_name'] ?? "",
                "player_id" => $planet_data['player_id'] ?? "",
                "type" => $planet_data['type'],
                "has_moon" => $planet_data['type'] === 'moon' || !empty($planet_data['moon_id']),
                "Pha" => $planet_data['Pha'] ?? "",
                "PoSa" => $planet_data['PoSa'] ?? "",
                "planet_name" => $planet_data['planet_name'] ?? "",
                "debris" => isset($planet_data['debris_observed_at']) ? [
                    'metal' => $planet_data['metal'],
                    'crystal' => $planet_data['crystal'],
                    'deuterium' => $planet_data['deuterium'],
                    'observed_at' => $planet_data['debris_observed_at'],
                ] : null,
                "status" => $planet_data['player_status'] ?? "", // de player.status
                "last_update" => $isMoonSearch ? ($planet_data['last_update_moon'] ?? "") : ($planet_data['last_update'] ?? ""),
                "last_update_moon" => $planet_data['last_update_moon'] ?? ($planet_data['last_update'] ?? ""),
                "last_update_user_id" => $planet_data['last_update_user_id'] ?? "",
                "last_update_user_name" => $planet_data['last_update_user_name'] ?? "", // de user.name
                "player_last_active" => $planet_data['player_last_active'] ?? "" // de player.datadate
            );
        }

        return array('total_row' => $total_row, 'planets' => $formatted_planets);
    }
}
