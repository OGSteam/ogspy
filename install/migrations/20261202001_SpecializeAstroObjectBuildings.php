<?php

require_once __DIR__ . '/../SchemaFileMigration.php';

class Migration_20261202001_SpecializeAstroObjectBuildings extends SchemaFileMigration // NOSONAR - migration discovery requires this versioned class name
{
    public function getVersion(): string
    {
        return '20261202001';
    }

    public function getDescription(): string
    {
        return 'Move planet and moon building data out of generic astro object identities';
    }
}
