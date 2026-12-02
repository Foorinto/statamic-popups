<?php

namespace Foorintodev\Popups\Tags;

use Foorintodev\Popups\Popup;
use Foorintodev\Popups\Renderer;
use Foorintodev\Popups\Support\Popups as PopupsCollection;
use Foorintodev\Popups\Support\Preview;
use Statamic\Contracts\Entries\Entry;
use Statamic\Facades\Entry as Entries;
use Statamic\Fields\Value;
use Statamic\Tags\Tags;

/**
 * {{ popups }} — les pop-ups de la page, à placer une fois dans le layout, juste avant </body>.
 *
 * Option : styles="false" pour ne pas charger la CSS de l'addon (le site fournit la sienne).
 *
 * Aperçu du CP (requête avec un jeton d'aperçu de pop-up) : seulement cette pop-up, ouverte
 * tout de suite, telle qu'elle est dans le formulaire (voir Support\Preview).
 */
class Popups extends Tags
{
    protected static $handle = 'popups';

    public function index(): string
    {
        $options = [
            'styles' => $this->params->bool('styles', true),
            'page' => $this->page(),
            'path' => '/'.ltrim(request()->path(), '/'),
        ];

        if ($preview = Preview::entry()) {
            return Renderer::render([Popup::fromEntry($preview)], ['preview' => true] + $options);
        }

        return Renderer::render(PopupsCollection::published(), $options);
    }

    /** Entrée affichée : « page » de la cascade, sinon l'« id » du contexte. */
    private function page(): ?Entry
    {
        $page = $this->context->get('page');
        $page = $page instanceof Value ? $page->value() : $page;

        if ($page instanceof Entry) {
            return $page;
        }

        $id = $this->context->get('id');
        $id = $id instanceof Value ? $id->value() : $id;

        return is_string($id) && $id !== '' ? Entries::find($id) : null;
    }
}
