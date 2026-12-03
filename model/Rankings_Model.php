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

use Ogsteam\Ogspy\Abstracts\Model_Abstract;

abstract class Rankings_Model extends Model_Abstract
{
    /* Liste des Tables en BDD */
    protected  $rank_tables;
    protected  $rank_tables_sql_table;
    protected  $rank_table_ref;

    public function get_rank_tables()
    {
        return $this->rank_tables;
    }
    public function get_rank_table_ref()
    {
        return $this->rank_table_ref;
    }

    protected function getRankingsByDate(
        int $datadate,
        int $higherRank,
        int $lowerRank,
        string $reference,
        array $definition
    ): array {
        $entityIdColumn = $definition['entityIdColumn'];
        $identityColumns = $definition['identityColumns'];
        $reference = $this->db->sql_escape_string($reference);
        $categories = array_combine($this->rank_table_ref, $this->rank_tables);
        if (!isset($categories[$reference])) {
            $reference = 'general';
        }

        $select = array_merge(['`selected`.`rank`'], array_values($identityColumns));
        foreach (array_keys($categories) as $alias) {
            $select[] = "`{$alias}`.`rank`";
            $select[] = "`{$alias}`.`points`";
        }

        $request = 'SELECT ' . implode(', ', $select) . " FROM `{$categories[$reference]}` AS `selected`";
        $request .= $definition['identityJoins'];
        foreach ($categories as $alias => $table) {
            $request .= " LEFT JOIN `{$table}` AS `{$alias}` ON `selected`.`{$entityIdColumn}` = `{$alias}`.`{$entityIdColumn}` AND `{$alias}`.`datadate` = '{$datadate}'";
        }
        $request .= " WHERE `selected`.`datadate` = '{$datadate}'";
        $request .= " AND `selected`.`rank` >= '{$higherRank}' AND `selected`.`rank` <= '{$lowerRank}'";
        $request .= ' ORDER BY `selected`.`rank` ASC';

        $result = $this->db->sql_query($request);
        $rankingContent = [];
        while (($rowData = $this->db->sql_fetch_row($result)) !== false && $rowData !== null) {
            $rankingContent[] = $this->mapRankingRow($rowData, array_keys($categories), array_keys($identityColumns), $definition['calculatePerMember'] ?? false);
        }

        return $rankingContent;
    }

    private function mapRankingRow(array $rowData, array $categories, array $identities, bool $calculatePerMember): array
    {
        // sql_fetch_row() currently wraps mysqli::fetch_array() (MYSQLI_BOTH), so keep only
        // the numeric half before consuming the row sequentially.
        $rowData = array_values(array_filter($rowData, is_int(...), ARRAY_FILTER_USE_KEY));
        $entry = ['postion' => array_shift($rowData)];
        foreach ($identities as $identity) {
            $entry[$identity] = array_shift($rowData);
        }

        $outputAliases = ['techno' => 'tech', 'military' => 'mil', 'military_b' => 'milb', 'military_l' => 'mill', 'military_d' => 'mild', 'honor' => 'milh'];
        foreach ($categories as $alias) {
            $outputAlias = $outputAliases[$alias] ?? $alias;
            $pointsKey = $outputAlias . '_pts';
            $entry[$outputAlias . '_rank'] = array_shift($rowData);
            $entry[$pointsKey] = array_shift($rowData);
            if ($calculatePerMember) {
                $entry[$pointsKey . '_mb'] = is_numeric($entry[$pointsKey]) && $entry['member'] > 0
                    ? (int)($entry[$pointsKey] / $entry['member'])
                    : null;
            }
        }
        return $entry;
    }
    /**
     * Selection of the max rank for définir la taille des tableaux parmi tous the classements
     * @return mixed
     */
    public function select_max_rank_row()
    {
        $max_rank = array();
        $i = 0;
        foreach ($this->rank_tables as $table) {
            $request = "SELECT MAX(`rank`) FROM `" . $table . "` LIMIT 0,1";
            $result = $this->db->sql_query($request);
            $max = $this->db->sql_fetch_row($result);
            $max_rank[$i] = $max[0];
            $i++;
        }
        return $max_rank;
    }
    /**
     * @param $rank_table
     */
    public function get_rank_latest_table_date($rank_table)
    {
        $rank_table = $this->db->sql_escape_string($rank_table);

        $request = "SELECT MAX(`datadate`) FROM `" . $rank_table . "` LIMIT 0,1";
        $result = $this->db->sql_query($request);
        $row = $this->db->sql_fetch_row($result);
        $max = (is_array($row) && isset($row[0])) ? $row[0] : null;
        return $max;
    }
    /**
     * get distinct datatable available
     *
     * @return array
     */
    public function get_all_distinct_date_ranktable($rank_table)
    {
        $rank_table = $this->db->sql_escape_string($rank_table);

        $ranking_available = array();
        $request = "SELECT DISTINCT `datadate` FROM `" . $rank_table . "`  ORDER BY `datadate` DESC";
        $result = $this->db->sql_query($request);
        while ($row = $this->db->sql_fetch_assoc($result)) {
            $ranking_available[] = $row['datadate'];
        }
        return $ranking_available;
    }
    /**
     * Gets the Selected Ranktable
     * @param $rank_table
     * @param $datadate
     * @param $bydate
     * @param int $higher_rank
     * @param int $lower_rank
     * @return array
     */
    public function get_ranktable($rank_table, $datadate, $bydate = false, $higher_rank = 1, $lower_rank = 100)
    {
        $rank_table = $this->db->sql_escape_string($rank_table);
        $datadate = (int)$datadate;
        $bydate = (bool)$bydate;
        $higher_rank = (int)$higher_rank;
        $lower_rank = (int)$lower_rank;


        $request  = "SELECT `" . implode("`,`", $this->rank_tables_sql_table) . "`";
        $request .= " FROM `" . $rank_table . "`";
        if ($bydate) {
            $request .= " WHERE `datadate` = '" . $datadate . "'" . " AND `rank` >= '" . $higher_rank . "' AND `rank` <= '" . $lower_rank . "'";
        }
        $result = $this->db->sql_query($request);
        $ranking_content = [];
        while ($row = $this->db->sql_fetch_assoc($result)) {
            $ranking_content[] = $row;
        }
        return $ranking_content;
    }

    /**
     * Removes old ranking entries.
     * @param datadate Time in seconds
     * @param $table Name of the impacted table
     * Removes database entries when datadate is outdated
     */
    public function remove_all_rank_older_than($datadate, $table = null)
    {
        $datadate = (int)$datadate;
        $table = $this->db->sql_escape_string($table);

        $tTables = $this->rank_tables;
        if (in_array($table, $this->rank_tables)) {
            // suppression pour une seule table
            $tTables = array($table);
        }

        foreach ($tTables as $table) {
            $request = "DELETE FROM " . $table . " WHERE `datadate` < " . $datadate;
            $this->db->sql_query($request);
        }
    }

    /**
     * Remove ranking by one datadate
     * @param datadate  temps en seconde
     * remove entry from database by datadate
     */
    public function remove_all_rank_by_datadate($datadate, $table = null)
    {
        $datadate = (int)$datadate;
        $table = $this->db->sql_escape_string($table);
        $tTables = $this->rank_tables;
        if (in_array($table, $this->rank_tables)) {
            // suppression pour une seule table
            $tTables = array($table);
        }

        foreach ($tTables as $table) {
            $request = "DELETE FROM " . $table . " WHERE `datadate` = " . $datadate;
            $this->db->sql_query($request);
        }
    }

    /**
     * @param $datadate
     * @param int $higher_rank
     * @param int $lower_rank
     * @return array
     */
    abstract public function get_all_ranktable_bydate($datadate, $higher_rank = 1, $lower_rank = 100);
}
