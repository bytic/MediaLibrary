<?php

declare(strict_types=1);

namespace ByTIC\MediaLibrary\Loaders;

use Nip\Records\Collections\Collection;

final class MediaEagerLoader
{
    public static function load(Collection $records): void
    {
        $records->loadRelations(['MediaProperties', 'Media']);

        foreach ($records as $record) {
            foreach ($record->getRelation('MediaProperties')->getResults() as $property) {
                $property->getRelation('Model')->setResults($record);
            }
        }
    }
}
