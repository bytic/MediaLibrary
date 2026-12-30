<?php

namespace ByTIC\MediaLibrary\Tests\Models\MediaRecords;

use ByTIC\MediaLibrary\Media\Media;
use ByTIC\MediaLibrary\Models\MediaRecords\MediaRecord;
use ByTIC\MediaLibrary\Models\MediaRecords\MediaRecords;
use ByTIC\MediaLibrary\Tests\AbstractTest;
use ByTIC\MediaLibrary\Tests\Fixtures\Models\Articles\Article;
use ByTIC\MediaLibrary\Tests\Fixtures\Models\Articles\Articles;
use Mockery;
use Nip\Filesystem\File;
use Nip\Records\Collections\Collection;
use Nip\Records\Locator\ModelLocator;

class MediaRecordsTest extends AbstractTest
{
    protected function setUp(): void
    {
        parent::setUp();
        ModelLocator::set(MediaRecords::class, new MediaRecords());
    }

    public function test_create_and_delete_keep_loaded_relation_in_sync()
    {
        $article = new Article();
        $article->setManager(new Articles());
        $article->id = 1;
        $records = new Collection();
        $article->getRelation('Media')->setResults($records);

        $manager = Mockery::mock(MediaRecords::class)->makePartial();
        $manager->setPrimaryKey('id');
        $record = Mockery::mock(MediaRecord::class)->makePartial();
        $record->setManager($manager);
        $record->id = 10;
        $record->shouldReceive('insert')->once()->andReturn(true);
        $manager->shouldReceive('getNew')->once()->andReturn($record);
        $manager->shouldReceive('deleteByParams')->once()->andReturnSelf();

        $collection = $article->getMediaRepository()->getCollection('images');
        $file = new File($article->getMediaFilesystemDisk(), 'images/one.jpg');
        $manager->createFor($file, $article, $collection);
        self::assertCount(1, $manager->for($article, 'images'));

        $other = new MediaRecord();
        $other->setManager($manager);
        $other->writeData(['id' => 11, 'collection_name' => 'logos', 'path' => 'images/one.jpg']);
        $records->add($other);

        $media = new Media();
        $media->setModel($article);
        $media->setCollection($collection);
        $media->setFile($file);
        $manager->deteleMedia($media);
        self::assertCount(0, $manager->for($article, 'images'));
        self::assertCount(1, $manager->for($article, 'logos'));
    }

    public function test_cancelled_insert_does_not_change_loaded_relation()
    {
        $article = new Article();
        $article->setManager(new Articles());
        $article->id = 1;
        $article->getRelation('Media')->setResults(new Collection());
        $manager = Mockery::mock(MediaRecords::class)->makePartial();
        $record = Mockery::mock(MediaRecord::class)->makePartial();
        $record->shouldReceive('insert')->once()->andReturn(false);
        $manager->shouldReceive('getNew')->once()->andReturn($record);

        $file = new File($article->getMediaFilesystemDisk(), 'images/one.jpg');
        $manager->createFor($file, $article, 'images');

        self::assertCount(0, $article->getRelation('Media')->getResults());
    }
}
