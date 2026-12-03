<?php

namespace Foorintodev\Popups\Support;

/**
 * Contraste entre deux couleurs, selon la formule des WCAG 2.1 (de 1:1 à 21:1).
 * Un texte courant doit atteindre 4,5:1 pour être lisible par le plus grand nombre.
 */
final class Contrast
{
    public const MIN_TEXT = 4.5;

    /** Élément graphique d'interface (icône d'un bouton) : 3:1 (WCAG 1.4.11). */
    public const MIN_GRAPHIC = 3.0;

    /** Rapport de contraste, ou null si l'une des couleurs n'est pas lisible (#rgb, #rrggbb, #rrggbbaa). */
    public static function ratio(?string $a, ?string $b): ?float
    {
        $la = self::luminance($a);
        $lb = self::luminance($b);

        if ($la === null || $lb === null) {
            return null;
        }

        [$light, $dark] = $la > $lb ? [$la, $lb] : [$lb, $la];

        return ($light + 0.05) / ($dark + 0.05);
    }

    /** Luminance relative d'une couleur hexadécimale (la transparence est ignorée). */
    public static function luminance(?string $hex): ?float
    {
        $rgb = self::rgb($hex);

        if ($rgb === null) {
            return null;
        }

        $channels = array_map(function (int $value) {
            $c = $value / 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, $rgb);

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }

    /** @return array{0:int,1:int,2:int}|null */
    public static function rgb(?string $hex): ?array
    {
        $hex = ltrim(trim((string) $hex), '#');

        if (! preg_match('/^([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $hex)) {
            return null;
        }

        if (strlen($hex) <= 4) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }
}
