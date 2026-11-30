<?php

require_once __DIR__ . '/../SchemaFileMigration.php';

class Migration_20261130001_AddDebrisFields extends SchemaFileMigration // NOSONAR - migration discovery requires this versioned class name
{
    public function getVersion(): string
    {
        return '20261130001';
    }

    public function getDescription(): string
    {
        return 'Store galaxy debris observations';
    }
}
