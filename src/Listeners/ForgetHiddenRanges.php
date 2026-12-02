<?php

namespace Foorintodev\Popups\Listeners;

use Foorintodev\Popups\Support\Popups;
use Statamic\Events\EntrySaving;

/**
 * Un curseur (fieldtype « range ») caché par une condition s'enregistre à 0 : le CP n'envoie
 * pas sa valeur, et Range::process() transforme ce vide en (int) 0. Rouvert plus tard, il
 * afficherait 0 (ou son minimum) au lieu de sa valeur par défaut — vu dans le bac à sable :
 * « Au défilement » coché après coup, curseur à 5 % au lieu de 50 %.
 *
 * On oublie donc la valeur des curseurs cachés : sans valeur, Statamic reprend la valeur
 * par défaut à l'affichage du formulaire (Field::preProcess()).
 *
 * Découvert automatiquement par Statamic (src/Listeners) : ne pas l'enregistrer une seconde fois.
 */
class ForgetHiddenRanges
{
    public function handle(EntrySaving $event): void
    {
        $entry = $event->entry;

        if ($entry->collectionHandle() !== Popups::collection()) {
            return;
        }

        // Mêmes conditions que dans PopupBlueprint.
        $hidden = [
            'scroll_percent' => ! in_array('scroll', (array) ($entry->value('triggers') ?? ['delay']), true),
            'overlay_opacity' => $entry->value('overlay') === false,
            'overlay_blur' => $entry->value('overlay') === false,
        ];

        foreach (array_keys(array_filter($hidden)) as $handle) {
            $entry->remove($handle);
        }
    }
}
