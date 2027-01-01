<?php

declare(strict_types=1);

namespace ByTIC\MediaLibrary\Models\Traits;

use ByTIC\MediaLibrary\Utility\PackageConfig;
use Nip\Database\Connections\Connection;

/**
 * Trait HasDatabaseConnectionTrait.
 */
trait HasDatabaseConnectionTrait
{
    /**
     * @return Connection
     */
    protected function newDbConnection()
    {
        $connection = PackageConfig::databaseConnection();

        return $connection === null ? parent::newDbConnection() : app('db')->connection($connection);
    }
}
