<?php

namespace Foorintodev\Popups;

use Illuminate\Support\Str;
use Statamic\Contracts\Entries\Entry;
use Statamic\Facades\Entry as Entries;

/**
 * Onglet « Ciblage », partie « Pages » : la page affichée fait-elle partie des pages où la
 * pop-up s'ouvre toute seule ?
 *
 * Décidé ici, sur le serveur, parce que le cache statique garde une page par adresse. Le
 * reste du ciblage (appareil, visiteur, page n° X de la visite, paramètre d'adresse, dates)
 * dépend du visiteur ou du moment : décidé dans le navigateur (popups.js).
 *
 * Le ciblage ne vaut que pour l'ouverture automatique : un bouton du site ouvre la pop-up sur
 * toutes les pages.
 */
class Targeting
{
    /**
     * @param  Entry|null  $page  entrée affichée (null : page sans entrée, 404, route…)
     * @param  string  $path  adresse de la page sans le domaine, comme dans la barre d'adresse
     */
    public static function matches(Popup $popup, ?Entry $page, string $path): bool
    {
        return match ($popup->pagesMode()) {
            'only' => static::aimsAt($popup, $page, $path),
            'except' => ! static::aimsAt($popup, $page, $path),
            default => true,
        };
    }

    /** La page est-elle parmi les pages choisies, leurs sous-pages, les collections ou les adresses ? */
    private static function aimsAt(Popup $popup, ?Entry $page, string $path): bool
    {
        if ($page) {
            // En multisite, les pages choisies sont celles du site d'origine : on compare les racines.
            $chosen = static::rootIds($popup->pageIds());

            if (in_array($page->root()->id(), $chosen, true)) {
                return true;
            }

            if ($popup->includesChildren() && array_intersect(static::ancestorIds($page), $chosen)) {
                return true;
            }

            if (in_array($page->collectionHandle(), $popup->targetCollections(), true)) {
                return true;
            }
        }

        $path = static::path($path);

        foreach ($popup->urlPatterns() as $pattern) {
            if (Str::is(mb_strtolower(static::path($pattern)), mb_strtolower($path))) {
                return true;
            }
        }

        return false;
    }

    /** « https://site.lu/blog/ », « blog », « /blog/ » → « /blog » ; la racine reste « / ». */
    public static function path(string $value): string
    {
        $value = trim($value);

        if (preg_match('#^[a-z][a-z0-9+.-]*://#i', $value)) {
            $value = (string) parse_url($value, PHP_URL_PATH);
        }

        $value = preg_replace('/[?#].*$/', '', $value);

        return '/'.trim($value, '/');
    }

    private static function rootIds(array $ids): array
    {
        return collect($ids)
            ->map(fn ($id) => Entries::find($id)?->root()->id() ?? $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Pages au-dessus de celle-ci dans l'arbre (collection structurée), sans la racine :
     * l'accueil est le parent de toutes les pages, « Accueil avec ses sous-pages »
     * viserait sinon tout le site.
     */
    private static function ancestorIds(Entry $page): array
    {
        $ids = [];
        $node = $page->root()->page();

        while ($node && ($node = $node->parent()) && ! $node->isRoot()) {
            $ids[] = (string) $node->reference();
        }

        return $ids;
    }
}
