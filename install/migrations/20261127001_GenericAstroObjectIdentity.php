<?php

require_once __DIR__ . '/../SchemaFileMigration.php';

/**
 * Replaces the legacy OGame-keyed astro object table with internal identities.
 */
class Migration_20261127001_GenericAstroObjectIdentity extends SchemaFileMigration // NOSONAR - migration discovery requires this versioned class name
{
    public function getVersion(): string
    {
        return '20261127001';
    }

    public function getDescription(): string
    {
        return 'Introduce generic astro object identities and positions';
    }

    public function canRollback(): bool
    {
        return false;
    }

    public function down(): string
    {
        throw new MigrationRollbackException('Generic astro object identity migration cannot be rolled back');
    }
}
