<?php

namespace Foorintodev\Popups\Listeners;

use Foorintodev\Popups\Stats\Stats;
use Foorintodev\Popups\Support\Popups;
use Statamic\Events\EntryDeleted;
use Statamic\Events\EntrySaving;

/**
 * Compteurs d'une pop-up effacés :
 * - « Remettre les statistiques à zéro » cochée : à l'enregistrement, et la case se décoche ;
 * - pop-up supprimée : ses chiffres ne servent plus à rien.
 *
 * Découvert automatiquement par Statamic (src/Listeners) : ne pas l'enregistrer une seconde fois.
 */
class ResetStats
{
    public function handle(EntrySaving|EntryDeleted $event): void
    {
        $entry = $event->entry;

        if ($entry->collectionHandle() !== Popups::collection()) {
            return;
        }

        if ($event instanceof EntryDeleted) {
            Stats::forget((string) $entry->id());

            return;
        }

        if ($entry->get('reset_stats')) {
            if ($entry->id()) {
                Stats::forget((string) $entry->id());
            }

            $entry->remove('reset_stats');
        }
    }
}
