<?php

namespace Foorintodev\Popups\Listeners;

use Foorintodev\Popups\Support\Popups;
use Statamic\Events\EntrySaving;

/**
 * « Réafficher à tout le monde » : à l'enregistrement, la case cochée fait passer la pop-up
 * à une nouvelle version et se décoche. Le navigateur des visiteurs oublie ce qu'ils avaient
 * fait d'une version précédente (fermée, action faite, nombre d'affichages).
 *
 * Découvert automatiquement par Statamic (src/Listeners) : ne pas l'enregistrer une seconde fois.
 */
class ResetSeenVersion
{
    public function handle(EntrySaving $event): void
    {
        $entry = $event->entry;

        if ($entry->collectionHandle() !== Popups::collection() || ! $entry->get('reset_seen')) {
            return;
        }

        $entry->set('version', max(1, (int) $entry->value('version')) + 1);
        $entry->remove('reset_seen');
    }
}
