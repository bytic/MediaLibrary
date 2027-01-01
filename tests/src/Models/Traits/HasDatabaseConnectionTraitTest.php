<?php

declare(strict_types=1);

namespace ByTIC\MediaLibrary\Tests\Models\Traits;

use ByTIC\MediaLibrary\Models\MediaProperties\MediaProperties;
use ByTIC\MediaLibrary\Models\MediaRecords\MediaRecords;
use ByTIC\MediaLibrary\Tests\AbstractTest;
use ByTIC\MediaLibrary\Utility\PackageConfig;
use Nip\Config\Config;
use Nip\Container\Container;
use Nip\Database\Connections\Connection;
use PHPUnit\Framework\Attributes\DataProvider;

class HasDatabaseConnectionTraitTest extends AbstractTest
{
    protected function tearDown(): void
    {
        $this->setConfig([]);
        parent::tearDown();
    }

    public static function managers(): array
    {
        return [[MediaRecords::class], [MediaProperties::class]];
    }

    #[DataProvider('managers')]
    public function test_default_connection_without_config(string $class)
    {
        $this->setConfig([]);

        self::assertSame(Container::getInstance()->get('db.connection'), (new $class())->getDB());
    }

    #[DataProvider('managers')]
    public function test_connection_from_config(string $class)
    {
        $this->setConfig(['media-library' => ['database' => ['connection' => 'main']]]);
        $main = new Connection(false);
        $databases = \Mockery::mock();
        $databases->shouldReceive('connection')->once()->with('main')->andReturn($main);
        Container::getInstance()->set('db', $databases);

        self::assertSame($main, (new $class())->getDB());
    }

    /**
     * The config keeps the values that it already read
     */
    protected function setConfig(array $config): void
    {
        Container::getInstance()->set('config', new Config($config));
        (new \ReflectionProperty(PackageConfig::class, 'cache'))->setValue(PackageConfig::instance(), []);
    }
}
