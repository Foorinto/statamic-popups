<?php

namespace Foorintodev\Popups\Support;

use Illuminate\Support\Facades\Lang as Translator;

/**
 * Raccourcis vers les textes de l'addon :
 * - lang/<langue>/messages.php : textes vus par les visiteurs du site ;
 * - lang/<langue>/blueprint.php : libellés et aides des réglages dans le CP.
 */
final class Lang
{
    public const NAMESPACE = 'statamic-popups';

    public static function get(string $key, ?string $lang = null, array $replace = []): string
    {
        return __(self::NAMESPACE.'::messages.'.$key, $replace, $lang);
    }

    public static function cp(string $key, array $replace = [], ?string $lang = null): string
    {
        return __(self::NAMESPACE.'::blueprint.'.$key, $replace, $lang);
    }

    /** Texte du CP qui change avec un nombre (« 1 autre page », « 2 autres pages »). */
    public static function cpChoice(string $key, int $count, array $replace = [], ?string $lang = null): string
    {
        return trans_choice(self::NAMESPACE.'::blueprint.'.$key, $count, $replace + ['count' => $count], $lang);
    }

    public static function hasCp(string $key): bool
    {
        return Translator::has(self::NAMESPACE.'::blueprint.'.$key);
    }
}
