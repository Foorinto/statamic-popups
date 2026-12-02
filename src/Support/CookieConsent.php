<?php

namespace Foorintodev\Popups\Support;

/**
 * Avec foorintodev/statamic-cookie-consent (1.2 ou plus) : la mémoire des pop-ups (stockage
 * local, clé storage_key) est déclarée « Nécessaire ». Elle est alors décrite dans la liste des
 * cookies, et la détection du bandeau ne la signale pas comme inconnue. Elle ne sert qu'à ne
 * pas réafficher sans cesse une pop-up, ne quitte jamais le navigateur et ne suit personne.
 *
 * Sans cet addon (ou avec une version plus ancienne) : rien à faire.
 */
final class CookieConsent
{
    public const NECESSARY = 'Foorintodev\\CookieConsent\\Necessary';

    public static function register(): void
    {
        if (class_exists(self::NECESSARY)) {
            app(self::NECESSARY)->add(fn (string $lang) => self::storage($lang));
        }
    }

    /** Ce qui est déclaré, dans la langue du site : rien tant que les pop-ups ne sont pas installées. */
    public static function storage(string $lang): array
    {
        if (! Popups::collectionInstance()) {
            return [];
        }

        return [[
            'name' => (string) config('foorintodev-popups.storage_key', 'popups'),
            'storage' => 'local',
            'duration' => Lang::get('storage.duration', $lang),
            'purpose' => Lang::get('storage.purpose', $lang),
        ]];
    }
}
