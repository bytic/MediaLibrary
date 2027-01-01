# MediaLibrary

[![Latest Version on Packagist](https://img.shields.io/packagist/v/bytic/medialibrary.svg?style=flat-square)](https://packagist.org/packages/bytic/medialibrary)
[![Latest Stable Version](https://poser.pugx.org/bytic/medialibrary/v/stable)](https://packagist.org/packages/bytic/medialibrary)
[![Latest Unstable Version](https://poser.pugx.org/bytic/medialibrary/v/unstable)](https://packagist.org/packages/bytic/medialibrary)

[![Software License](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square)](LICENSE)
[![Build Status](https://github.com/bytic/MediaLibrary/actions/workflows/ci.yml/badge.svg)](https://github.com/bytic/MediaLibrary/actions/workflows/ci.yml)
[![SensioLabsInsight](https://insight.sensiolabs.com/projects/92329f47-7940-4b14-91e9-45330b887bdd/mini.png)](https://insight.sensiolabs.com/projects/92329f47-7940-4b14-91e9-45330b887bdd)
[![Quality Score](https://img.shields.io/scrutinizer/g/bytic/medialibrary.svg?style=flat-square)](https://scrutinizer-ci.com/g/bytic/medialibrary)
[![StyleCI](https://styleci.io/repos/92281140/shield?branch=master)](https://styleci.io/repos/92281140)
[![Total Downloads](https://img.shields.io/packagist/dt/bytic/medialibrary.svg?style=flat-square)](https://packagist.org/packages/bytic/medialibrary)

# Inspiration
https://github.com/spatie/laravel-medialibrary

## Configuration

Set these in `config/media-library.php` of the application:

- `models.records` and `models.properties`: the record managers of the media. Before 1.0 the key was `media_models`.
- `database.connection`: the connection of the `media-records` and `media-properties` tables, if it is not the default one of
  the application. The migrations of the package still run on the default connection.

## Eager loading media

For pages displaying media for multiple records, register the media relations on
the records' manager using `HasMediaRecordsTrait` and call `initRelationsMedia()`
from its `initRelations()` method:

```php
use ByTIC\MediaLibrary\HasMedia\HasMediaRecordsTrait;
use Nip\Records\RecordManager;

class Articles extends RecordManager
{
    use HasMediaRecordsTrait;

    protected function initRelations()
    {
        parent::initRelations();
        $this->initRelationsMedia();
    }
}
```

Then eager load a collection of records from that manager before accessing media:

```php
use ByTIC\MediaLibrary\Loaders\MediaEagerLoader;

$articles = $articlesManager->findByParams($params);
MediaEagerLoader::load($articles);

foreach ($articles as $article) {
    $image = $article->getImage();
}
```

For a non-empty collection of persisted records, this loads all media properties
and media records in two queries and reuses the owners for default-image lookup.
It loads every media collection for those owners, so paginate large result sets.
Call it before accessing media; it refreshes the ORM relations but does not
refresh media collections already loaded in memory. Collections not yet imported
into the database still use the filesystem fallback and may perform writes.
Load separate collections for different owner managers.
