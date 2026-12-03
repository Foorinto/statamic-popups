<?php

namespace Foorintodev\Popups\Listeners;

use Foorintodev\Popups\Support\Popups;
use Illuminate\Support\Str;
use Statamic\Events\CollectionTreeSaved;
use Statamic\Events\EntryDeleted;
use Statamic\Events\EntrySaved;
use Statamic\Facades\Site;
use Statamic\Facades\StaticCache;
use Statamic\StaticCaching\Cacher;
use Statamic\StaticCaching\Cachers\AbstractCacher;
use Throwable;

/**
 * Les pop-ups sont écrites dans chaque page (contenu et config). Avec le cache statique,
 * Statamic ne remet à jour que l'adresse d'une entrée enregistrée, et les pop-ups n'en ont
 * pas : une modification n'apparaîtrait qu'à la prochaine remise en cache. Quand une pop-up
 * est enregistrée ou supprimée, et quand leur ordre change (priorité), toutes les pages en
 * cache des sites de la collection sont donc mises à jour :
 *
 * - sans `statamic.static_caching.background_recache` : le cache est vidé (les visiteurs
 *   suivants attendent que chaque page soit recalculée) ;
 * - avec : chaque page en cache est remise en cache par Statamic (requête vers la page avec
 *   le jeton de remise en cache), et l'ancienne version reste servie en attendant. Avec une
 *   vraie file d'attente, les requêtes partent en tâche de fond ; avec la file `sync`, elles
 *   partent après l'envoi de la réponse (le CP n'attend pas), une seule fois par requête même
 *   si plusieurs événements arrivent. Si une remise en cache échoue (serveur injoignable…),
 *   l'erreur est signalée et cette page et les suivantes sont retirées du cache : jamais de
 *   page restée à l'ancienne version.
 *
 * À couper (flush_static_cache = false) sur un site qui le fait déjà lui-même.
 * Découvert par Statamic (src/Listeners) : ne pas l'ajouter aussi à $listen.
 */
class FlushStaticCache
{
    /** Posée dans le conteneur quand une remise en cache est prévue en fin de requête. */
    public const SCHEDULED = 'foorintodev-popups.recache-scheduled';

    public function handle(EntrySaved|EntryDeleted|CollectionTreeSaved $event): void
    {
        if (! config('foorintodev-popups.flush_static_cache') || ! config('statamic.static_caching.strategy')) {
            return;
        }

        $collection = $event instanceof CollectionTreeSaved
            ? $event->tree->collection()?->handle()
            : $event->entry->collectionHandle();

        if ($collection !== Popups::collection()) {
            return;
        }

        // Un cacher qui ne sait pas lister ses pages ne peut pas les remettre en cache. Le vidage
        // passe par StaticCache : il efface aussi les données des zones {{ nocache }}.
        if (! config('statamic.static_caching.background_recache') || ! app(Cacher::class) instanceof AbstractCacher) {
            StaticCache::flush();

            return;
        }

        $this->schedule();
    }

    /**
     * Dans une requête web : après l'envoi de la réponse, une seule fois. En ligne de commande
     * (import, tâche d'une file d'attente…), personne n'attend de réponse, et la fin de la
     * requête n'arrive pas pour une tâche : tout de suite.
     */
    private function schedule(): void
    {
        if (app()->runningInConsole()) {
            $this->recache();

            return;
        }

        if (app()->bound(self::SCHEDULED)) {
            return;
        }

        app()->instance(self::SCHEDULED, true);

        app()->terminating(function () {
            app()->forgetInstance(self::SCHEDULED);
            $this->recache();
        });
    }

    private function recache(): void
    {
        $cacher = app(Cacher::class);
        $pages = $this->cachedPages($cacher);

        foreach ($pages as $i => [$path, $domain]) {
            try {
                // Remet aussi en cache les variantes avec paramètres (« /page?x=1 »), et retire
                // une page dont la version en cache est une erreur (cache « half »).
                $cacher->refreshUrl($path, $domain);
            } catch (Throwable $e) {
                report($e);

                foreach (array_slice($pages, $i) as [$path, $domain]) {
                    $cacher->invalidateUrl($path, $domain);
                }

                return;
            }
        }
    }

    /**
     * Pages en cache des sites de la collection, chacune une seule fois (domaine sans port,
     * comme Statamic les range ; plusieurs sites peuvent partager un domaine).
     *
     * @return list<array{0: string, 1: string}> [chemin, domaine]
     */
    private function cachedPages(AbstractCacher $cacher): array
    {
        $sites = Popups::collectionInstance()?->sites()->all() ?? [];
        $pages = [];

        foreach ($cacher->getDomains()->unique() as $domain) {
            $paths = $cacher->getUrls($domain)->values()->unique()->all();
            $known = array_flip($paths);

            foreach ($paths as $path) {
                // Variante avec paramètres d'une page en cache : remise en cache avec elle.
                if (str_contains($path, '?') && isset($known[Str::before($path, '?')])) {
                    continue;
                }

                // Page d'un site qui n'a pas de pop-ups. Site introuvable (port en local…) :
                // remise en cache quand même, plutôt qu'une page oubliée.
                $site = Site::findByUrl($domain.$path);

                if ($site && ! in_array($site->handle(), $sites, true)) {
                    continue;
                }

                $pages[] = [$path, $domain];
            }
        }

        return $pages;
    }
}
