<?php

namespace Foorintodev\Popups\Listeners;

use Foorintodev\Popups\Support\Popups;
use Statamic\Events\CollectionTreeSaved;
use Statamic\Events\EntryDeleted;
use Statamic\Events\EntrySaved;
use Statamic\Facades\StaticCache;

/**
 * Les pop-ups sont écrites dans chaque page (contenu et config). Avec le cache statique,
 * Statamic n'invalide que l'adresse d'une entrée enregistrée, et les pop-ups n'en ont pas :
 * une modification n'apparaîtrait qu'à la prochaine remise en cache. On vide donc tout le
 * cache quand une pop-up est enregistrée ou supprimée, et quand leur ordre change (priorité).
 *
 * À couper (flush_static_cache = false) sur un site qui le fait déjà lui-même.
 * Découvert par Statamic (src/Listeners) : ne pas l'ajouter aussi à $listen.
 */
class FlushStaticCache
{
    public function handle(EntrySaved|EntryDeleted|CollectionTreeSaved $event): void
    {
        if (! config('foorintodev-popups.flush_static_cache') || ! config('statamic.static_caching.strategy')) {
            return;
        }

        $collection = $event instanceof CollectionTreeSaved
            ? $event->tree->collection()?->handle()
            : $event->entry->collectionHandle();

        if ($collection === Popups::collection()) {
            StaticCache::flush();
        }
    }
}
