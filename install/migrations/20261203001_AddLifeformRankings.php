<?php

require_once __DIR__ . '/../SchemaFileMigration.php';

class Migration_20261203001_AddLifeformRankings extends SchemaFileMigration // NOSONAR - migration discovery requires this versioned class name
{
    public function getVersion(): string
    {
        return '20261203001';
    }

    public function getDescription(): string
    {
        return 'Store player and alliance lifeform rankings and player achievements';
    }
}
