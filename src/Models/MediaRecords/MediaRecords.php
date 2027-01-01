<?php

namespace ByTIC\MediaLibrary\Models\MediaRecords;

use ByTIC\MediaLibrary\Media\Media;
use ByTIC\MediaLibrary\Media\Traits\FileMethodsTrait;
use ByTIC\MediaLibrary\Models\MediaProperties\MediaProperty;
use ByTIC\MediaLibrary\Models\Traits\HasDatabaseConnectionTrait;
use Nip\Records\AbstractModels\Record;
use Nip\Records\Collections\Collection;
use Nip\Records\RecordManager;

/**
 * Class MediaRecords
 * @package ByTIC\MediaLibrary\Models\MediaRecords
 *
 * @method MediaRecord getNew
 */
class MediaRecords extends RecordManager
{
    use HasDatabaseConnectionTrait;

    /**
     * @param Record $model
     * @param $collection
     * @return MediaProperty[]|Collection
     */
    public function for(Record $model, $collection)
    {
        $collection = is_object($collection) ? $collection->getName() : $collection;

        if ($model->hasRelation('Media')) {
            return $model->getRelation('Media')->getResults()->filter(
                function ($item) use ($collection) {
                    return $item->collection_name == $collection;
                }
            );
        }

        return $this->findByParams([
            'where' => [
                ['model =?', $model->getManager()->getMorphName()],
                ['model_id =?', $model->getPrimaryKey()],
                ['collection_name=?', $collection]
            ]
        ]);
    }

    /**
     * @param Media|FileMethodsTrait $media
     */
    public function deteleMedia(Media $media)
    {
        $model = $media->getModel();
        $this->deleteByParams([
            'where' => [
                ['model =?', $model->getManager()->getMorphName()],
                ['model_id =?', $model->getPrimaryKey()],
                ['collection_name=?', $media->getCollection()->getName()],
                ['path=?', $media->getPath()]
            ]
        ]);

        if ($model->hasRelation('Media') && $model->getRelation('Media')->isPopulated()) {
            $records = $model->getRelation('Media')->getResults();
            foreach ($records as $key => $record) {
                if ($record->collection_name == $media->getCollection()->getName()
                    && $record->path == $media->getPath()) {
                    $records->unset($key);
                }
            }
        }
    }

    /**
     * @param $file
     * @param Record $model
     * @param $collection
     * @return Record
     */
    public function createFor($file, Record $model, $collection)
    {
        $record = $this->getNew();
        $record->populateFromFile($file);
        $record->populateFromModel($model);
        $record->populateFromCollection($collection);
        $inserted = $record->insert();
        if ($inserted !== false && $model->hasRelation('Media') && $model->getRelation('Media')->isPopulated()) {
            $model->getRelation('Media')->getResults()->add($record);
        }
        return $record;
    }

    /**
     * @inheritDoc
     * @noinspection PhpMissingParentCallCommonInspection
     */
    protected function generateTable()
    {
        return 'media-records';
    }
}
