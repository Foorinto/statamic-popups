<?php

namespace Foorintodev\Popups\Support;

use Facades\Statamic\CP\LivePreview;
use Foorintodev\Popups\Popup;
use Foorintodev\Popups\Targeting;
use Illuminate\Http\Request;
use Statamic\Contracts\Entries\Entry;
use Statamic\Facades\Entry as Entries;
use Statamic\Facades\URL;
use Illuminate\Support\Str;
use Statamic\Tokens\Handlers\LivePreview as LivePreviewHandler;

/**
 * Aperçu d'une pop-up depuis le CP (bouton « Aperçu en direct » de Statamic, et « Visiter »).
 *
 * Statamic ne propose l'aperçu en direct qu'aux collections qui ont une adresse : la collection
 * des pop-ups reçoit donc une adresse technique (ROUTE), servie par PreviewController, qui
 * renvoie vers une vraie page du site en gardant le jeton d'aperçu. Sur cette page, la balise
 * {{ popups }} reconnaît le jeton et n'affiche que la pop-up en cours de modification, ouverte
 * tout de suite, telle qu'elle est dans le formulaire (même brouillon, hors période ou ciblée
 * ailleurs). Personne d'autre ne la voit : sans jeton valable (une heure), rien ne change, et
 * le cache statique de Statamic ne garde jamais une page demandée avec un jeton.
 */
final class Preview
{
    /**
     * Début de l'adresse technique. Statamic ne garde que lettres, chiffres, « - » et « . » dans
     * l'adresse d'une entrée : pas de « /!/… » des routes d'action.
     */
    public const SEGMENT = 'statamic-popups-preview';

    /** Adresse technique des pop-ups : /statamic-popups-preview/{id} (routes/web.php). */
    public static function route(): string
    {
        return '/'.self::SEGMENT.'/{id}';
    }

    /** Identifiant d'une adresse technique (« fr/statamic-popups-preview/abc » → « abc »). */
    public static function idFromPath(string $path): ?string
    {
        return preg_match('#(?:^|/)'.self::SEGMENT.'/([A-Za-z0-9_-]+)/?$#', $path, $m) ? $m[1] : null;
    }

    /**
     * Pop-up de l'aperçu en direct demandé par cette requête, avec les valeurs du formulaire du
     * CP (pas encore enregistrées) ; null hors aperçu, ou pour l'aperçu d'une autre entrée.
     */
    public static function entry(?Request $request = null): ?Entry
    {
        $request ??= request();

        if (! $request || ! ($token = $request->statamicToken()) || $token->handler() !== LivePreviewHandler::class) {
            return null;
        }

        $item = LivePreview::item($token);

        if (! $item instanceof Entry || $item->collectionHandle() !== Popups::collection()) {
            return null;
        }

        // Modification d'une pop-up existante : Statamic pose les valeurs du formulaire en
        // « supplements », que Popup ne lit pas (il lit les données). On les recopie sur un
        // clone ; un champ vidé reprend la valeur d'origine (multisite), comme à l'enregistrement.
        $entry = clone $item;
        $blueprint = $entry->blueprint();

        foreach ($item->supplements() ?? [] as $handle => $value) {
            if (! $blueprint?->hasField($handle)) {
                continue;
            }

            $value === null ? $entry->remove($handle) : $entry->set($handle, $value);
        }

        return $entry;
    }

    /**
     * Page où montrer la pop-up : la première des pages qu'elle vise (« seulement sur… »), pour
     * la voir dans son vrai décor, sinon l'accueil de son site.
     */
    public static function pageUrl(Entry $entry): string
    {
        $site = $entry->site();
        $popup = Popup::fromEntry($entry);

        if ($popup->pagesMode() === 'only') {
            foreach ($popup->pageIds() as $id) {
                $page = Entries::find($id);
                $page = $page?->in($site->handle()) ?? $page;

                if ($url = static::publicUrl($page)) {
                    return $url;
                }
            }

            foreach ($popup->targetCollections() as $handle) {
                $page = Entries::query()
                    ->where('collection', $handle)
                    ->where('site', $site->handle())
                    ->whereStatus('published')
                    ->get()
                    ->first(fn ($entry) => static::publicUrl($entry));

                if ($page) {
                    return static::publicUrl($page);
                }
            }

            foreach ($popup->urlPatterns() as $pattern) {
                if (! str_contains($pattern, '*')) {
                    return URL::tidy($site->absoluteUrl().Targeting::path($pattern));
                }
            }
        }

        return $site->absoluteUrl();
    }

    /** Adresse d'une page que tout le monde peut voir (publiée, avec une adresse), sinon null. */
    private static function publicUrl(?Entry $page): ?string
    {
        if (! $page || $page->status() !== 'published' || $page->collectionHandle() === Popups::collection()) {
            return null;
        }

        return $page->absoluteUrl() ?: null;
    }

    /** Ajoute le jeton d'aperçu à une adresse (live-preview : valeur au hasard contre les caches). */
    public static function withToken(string $url, string $token): string
    {
        return $url.(str_contains($url, '?') ? '&' : '?').http_build_query([
            'live-preview' => Str::random(),
            'token' => $token,
        ]);
    }
}
