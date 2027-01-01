<?php

declare(strict_types=1);

namespace ByTIC\MediaLibrary\Utility;

use ByTIC\MediaLibrary\Loaders\Database;
use ByTIC\MediaLibrary\MediaLibraryServiceProvider;
use ByTIC\MediaLibrary\Models\MediaProperties\MediaProperties;
use ByTIC\MediaLibrary\Models\MediaRecords\MediaRecords;
use Exception;
use Nip\Config\Config;
use Nip\Utility\Traits\SingletonTrait;

/**
 * Class PackageConfig.
 */
class PackageConfig extends \ByTIC\PackageBase\Utility\PackageConfig
{
    use SingletonTrait;

    protected $name = MediaLibraryServiceProvider::NAME;

    public static function configPath(): string
    {
        return dirname(__DIR__, 2) . '/config/media-library.php';
    }

    /**
     * @return mixed|Config|string|null
     * @throws Exception
     */
    public static function diskName(string $default = 'public')
    {
        return static::instance()->get('disk_name', $default);
    }

    /**
     * @return string|null the connection of the media tables, null for the default one of the application
     */
    public static function databaseConnection(): ?string
    {
        return static::instance()->get('database.connection') ?: null;
    }

    /**
     * @return mixed|Config|string|null
     * @throws Exception
     */
    public static function mediaModels(string $type, $default = null)
    {
        $config = static::instance();

        // media_models is the key from before 1.0
        return $config->get('models.' . $type) ?: $config->get('media_models.' . $type, $default);
    }

    /**
     * @return mixed|Config|string|null
     * @throws Exception
     */
    public static function mediaModelsRecords($default = MediaRecords::class)
    {
        return static::mediaModels('records', $default);
    }

    /**
     * @return mixed|Config|string|null
     * @throws Exception
     */
    public static function mediaModelsProperties($default = MediaProperties::class)
    {
        return static::mediaModels('properties', $default);
    }

    /**
     * @return mixed|Config|string|null
     * @throws Exception
     */
    public static function mediaLoader($default = Database::class)
    {
        return static::instance()->get('media_loader', $default);
    }

    public static function imageQuality(int $default = 95): int
    {
        $quality = static::instance()->get('images.quality', $default);

        return max(1, min(100, (int) $quality));
    }

    /**
     * @return mixed|Config|string|null
     * @throws Exception
     */
    public static function constraints(string $name, $default = null)
    {
        $configKey = 'contraints.' . $name;

        return static::instance()->get($configKey, $default);
    }
}
