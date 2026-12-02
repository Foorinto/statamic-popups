<?php

namespace Foorintodev\Popups\Listeners;

use Foorintodev\Popups\PopupBlueprint;
use Foorintodev\Popups\Support\Popups;
use Statamic\Events\EntryBlueprintFound;
use Statamic\Facades\Blueprint;

/**
 * Donne aux pop-ups le blueprint de l'addon (PopupBlueprint).
 *
 * Découvert automatiquement par Statamic (src/Listeners, type de handle()) : ne pas
 * l'enregistrer une seconde fois. Statamic émet EntryBlueprintFound pour la création
 * d'une entrée, son édition, la liste du CP et l'éditeur de blueprint.
 *
 * Seulement si la collection n'a aucun fichier de blueprint : un fichier du site
 * (resources/blueprints/collections/<collection>/*.yaml) reste prioritaire.
 */
class ProvidePopupBlueprint
{
    public function handle(EntryBlueprintFound $event): void
    {
        $blueprint = $event->blueprint;

        if (! Popups::isPopupNamespace($blueprint->namespace())) {
            return;
        }

        if (Blueprint::in('collections/'.Popups::collection())->isNotEmpty()) {
            return;
        }

        $blueprint->setContents(PopupBlueprint::contents($event->entry));
    }
}
