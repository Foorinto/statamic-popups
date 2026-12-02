<?php

namespace Foorintodev\Popups;

use Foorintodev\Popups\Support\Lang;
use Statamic\Contracts\Entries\Entry;
use Throwable;

/**
 * Rendu des pop-ups d'une page : le même HTML pour tous les visiteurs (compatible avec le
 * cache statique complet). Chaque pop-up est dans un <template> : son image ou sa vidéo ne
 * se charge qu'à l'ouverture. Ce qui dépend du visiteur (déjà vue, appareil…) se décide
 * dans le navigateur, par resources/dist/popups.js, à partir de la config JSON de la page.
 */
class Renderer
{
    public const ASSETS_DIR = __DIR__.'/../resources/dist';

    public const PUBLIC_PATH = '/vendor/statamic-popups';

    /**
     * @param  list<Popup>  $popups
     * @param  array  $options  styles (bool), page (Entry|null : entrée affichée),
     *                          path (adresse de la page, pour le ciblage),
     *                          preview (bool : aperçu du CP, voir Support\Preview)
     */
    public static function render(array $popups, array $options = []): string
    {
        if (! $popups) {
            return '';
        }

        $preview = ($options['preview'] ?? false) === true;

        return view('statamic-popups::popups', [
            'popups' => $popups,
            'config' => static::config($popups, $options['page'] ?? null, $options['path'] ?? '/', $preview),
            'styles' => ($options['styles'] ?? true) !== false,
            'preview' => $preview,
            'css' => static::assetUrl('popups.css'),
            'js' => static::assetUrl('popups.js'),
            'text' => fn (string $key, ?string $lang, array $replace = []) => Lang::get($key, $lang, $replace),
        ])->render();
    }

    /**
     * Formulaire Statamic de la pop-up (gabarit form.antlers.html), '' s'il n'y en a pas.
     *
     * Les identifiants des champs sont préfixés par la pop-up : le même formulaire peut être
     * aussi dans la page (lettre d'information en pied de page), et deux champs du même
     * identifiant rendraient les étiquettes fausses.
     */
    public static function form(Popup $popup): string
    {
        if (! $handle = $popup->form()) {
            return '';
        }

        try {
            $html = view('statamic-popups::form', [
                'form_handle' => $handle,
                'submit_label' => e($popup->formSubmit()),
            ])->render();
        } catch (Throwable $e) {
            // Formulaire cassé (blueprint, gabarit du site) : la pop-up s'affiche sans lui.
            report($e);

            return '';
        }

        // Identifiants des champs de Statamic : « <handle>-form-<champ>-field » (_ et . → -), en
        // début d'attribut (id, for, aria-describedby) ou après un autre identifiant.
        $prefix = str_replace(['.', '_'], '-', $handle).'-form-';
        $renamed = 'pp-'.$popup->slug().'-'.$prefix;

        return str_replace(['"'.$prefix, ' '.$prefix], ['"'.$renamed, ' '.$renamed], $html);
    }

    /**
     * Config lue par le navigateur. JSON_HEX_* : rien ne peut fermer la balise <script>.
     *
     * preview : aperçu du CP (la pop-up s'ouvre tout de suite, sans condition, sans rien
     * retenir ni envoyer).
     */
    public static function config(array $popups, ?Entry $page = null, string $path = '/', bool $preview = false): string
    {
        return json_encode([
            'preview' => $preview,
            'storageKey' => (string) config('foorintodev-popups.storage_key'),
            // Pas d'ouverture automatique tant que ceci est visible (bandeau cookies).
            'waitFor' => trim((string) config('foorintodev-popups.wait_for')),
            // Jeton des formulaires quand la page vient du cache statique complet.
            'csrfUrl' => static::actionUrl('csrf'),
            // Compteurs anonymes (Stats) ; null : statistiques coupées, rien n'est envoyé.
            'statsUrl' => config('foorintodev-popups.stats') ? static::actionUrl('statamic-popups/stats') : null,
            'popups' => array_map(
                fn (Popup $popup) => $popup->toConfig(Targeting::matches($popup, $page, $path)),
                $popups,
            ),
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /** Adresse publiée (public/vendor/…), avec une empreinte du fichier contre les vieux caches. */
    public static function assetUrl(string $file): string
    {
        static $hashes = [];

        $hashes[$file] ??= substr((string) @md5_file(static::ASSETS_DIR.'/'.$file), 0, 8);

        return static::path(ltrim(static::PUBLIC_PATH, '/').'/'.$file.'?v='.$hashes[$file]);
    }

    /** Route d'action de Statamic (/!/…), sans le domaine. */
    private static function actionUrl(string $path): string
    {
        return static::path(trim((string) config('statamic.routes.action', '!'), '/').'/'.$path);
    }

    /** Adresse sur ce site, sans le domaine, en gardant le dossier d'installation (/sous-dossier/…). */
    private static function path(string $path): string
    {
        return rtrim((string) parse_url(url('/'), PHP_URL_PATH), '/').'/'.$path;
    }
}
