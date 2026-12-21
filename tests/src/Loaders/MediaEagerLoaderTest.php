<?php

namespace ByTIC\MediaLibrary\Tests\Loaders;

use ByTIC\MediaLibrary\Loaders\MediaEagerLoader;
use ByTIC\MediaLibrary\Models\MediaProperties\MediaProperties;
use ByTIC\MediaLibrary\Models\MediaProperties\MediaProperty;
use ByTIC\MediaLibrary\Models\MediaRecords\MediaRecord;
use ByTIC\MediaLibrary\Models\MediaRecords\MediaRecords;
use ByTIC\MediaLibrary\Tests\AbstractTest;
use ByTIC\MediaLibrary\Tests\Fixtures\Models\Articles\Article;
use ByTIC\MediaLibrary\Tests\Fixtures\Models\Articles\Articles;
use Mockery;
use Nip\Records\Collections\Collection;
use Nip\Records\Locator\ModelLocator;

class MediaEagerLoaderTest extends AbstractTest
{
    public function test_loads_media_for_multiple_owners_in_two_queries()
    {
        $mediaRecords = new MediaRecords();
        $mediaRecords->setPrimaryKey('id');
        $mediaProperties = new MediaProperties();
        $mediaProperties->setPrimaryKey('id');
        ModelLocator::set(MediaRecords::class, $mediaRecords);
        ModelLocator::set(MediaProperties::class, $mediaProperties);
        $manager = new Articles();
        $owners = new Collection();
        $owners->setManager($manager);
        foreach ([1, 2, 3] as $id) {
            $article = new Article();
            $article->setManager($manager);
            $article->writeData(['id' => $id, 'default_image' => $id === 2 ? 'two.jpg' : null]);
            $owners->add($article);
        }

        $properties = new Collection();
        foreach ([1, 2, 3] as $id) {
            $property = new MediaProperty();
            $property->setManager(ModelLocator::get(MediaProperties::class));
            $property->writeData([
                'id' => $id,
                'model_id' => $id,
                'collection_name' => 'images',
                'custom_properties' => json_encode(['dbLoaded' => true] + ($id === 1 ? ['defaultMedia' => 'one.jpg'] : [])),
            ]);
            $properties->add($property);
        }
        $logoProperty = new MediaProperty();
        $logoProperty->setManager($mediaProperties);
        $logoProperty->writeData([
            'id' => 4,
            'model_id' => 1,
            'collection_name' => 'logos',
            'custom_properties' => json_encode(['dbLoaded' => true]),
        ]);
        $properties->add($logoProperty);

        $media = new Collection();
        $extra = new MediaRecord();
        $extra->setManager($mediaRecords);
        $extra->writeData(['id' => 5, 'model_id' => 1, 'collection_name' => 'images', 'path' => 'images/extra.jpg']);
        $media->add($extra);
        foreach ([1 => 'one.jpg', 2 => 'two.jpg'] as $id => $file) {
            $item = new MediaRecord();
            $item->setManager($mediaRecords);
            $item->writeData(['id' => $id, 'model_id' => $id, 'collection_name' => 'images', 'path' => 'images/' . $file]);
            $media->add($item);
        }
        $other = new MediaRecord();
        $other->setManager($mediaRecords);
        $other->writeData(['id' => 4, 'model_id' => 1, 'collection_name' => 'logos', 'path' => 'logos/logo.jpg']);
        $media->add($other);

        $propertyManager = Mockery::mock(MediaProperties::class)->makePartial();
        $propertyManager->shouldReceive('findByQuery')->once()->andReturnUsing(function ($query) use ($properties) {
            self::assertStringContainsString('model_id IN (1, 2, 3)', $query->getString());
            self::assertStringContainsString('model =', $query->getString());
            return $properties;
        });
        $mediaManager = Mockery::mock(MediaRecords::class)->makePartial();
        $mediaManager->shouldReceive('findByQuery')->once()->andReturnUsing(function ($query) use ($media) {
            self::assertStringContainsString('model_id IN (1, 2, 3)', $query->getString());
            self::assertStringContainsString('model =', $query->getString());
            return $media;
        });
        $manager->getRelation('MediaProperties')->setWith($propertyManager);
        $manager->getRelation('Media')->setWith($mediaManager);

        MediaEagerLoader::load($owners);

        self::assertSame('one.jpg', $owners->get(1)->getImage()->getName());
        self::assertSame('two.jpg', $owners->get(2)->getImage()->getName());
        self::assertCount(0, $owners->get(3)->getImages());
        self::assertCount(2, $owners->get(1)->getImages());
        self::assertCount(1, $owners->get(1)->getLogos());
    }

    public function test_empty_collection_does_not_need_a_manager()
    {
        MediaEagerLoader::load(new Collection());
        self::assertTrue(true);
    }
}
