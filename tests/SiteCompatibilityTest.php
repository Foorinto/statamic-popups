<?php

namespace Foorintodev\Popups\Tests;

use Statamic\Facades\Antlers;

/**
 * La pop-up s'affiche pareil quelle que soit la CSS du site (reset, framework, règles
 * globales) : popups.css n'est rangée dans aucun @layer, n'oublie rien de ce que la feuille
 * du navigateur donnait (une règle du site passe toujours devant elle) et ses sélecteurs
 * passent devant les règles globales du site. Le reste (défilement, rendu réel) est vérifié
 * dans Chrome : tools/popups/essai-hostile.mjs du bac à sable.
 */
class SiteCompatibilityTest extends TestCase
{
    private const CSS = __DIR__.'/../resources/dist/popups.css';

    public function test_la_css_est_pure_et_hors_de_tout_layer(): void
    {
        $css = preg_replace('#/\*.*?\*/#s', '', $this->css());

        // Une règle hors layer passe devant toute règle rangée dans un layer (Tailwind 4…).
        foreach (['@layer', '@import', '@tailwind', '@apply', '@config', '@plugin'] as $directive) {
            $this->assertStringNotContainsString($directive, $css);
        }
    }

    public function test_rien_de_la_mise_en_page_n_est_laisse_au_navigateur(): void
    {
        $rules = $this->rules();

        $expected = [
            // Fenêtre centrée, avec ou sans voile (pas de dialog:modal du navigateur).
            '.pp' => ['position' => 'fixed', 'inset' => '0', 'margin' => 'auto', 'height' => 'fit-content', 'max-width' => 'none', 'padding' => '0', 'border' => '0', 'transform' => 'none'],
            '.pp[open]' => ['display' => 'flex'],
            '.pp:not([open])' => ['display' => 'none'],
            '.pp [hidden]' => ['display' => 'none !important'],
            '.pp::backdrop' => ['position' => 'fixed', 'inset' => '0'],
            '.pp--fullscreen' => ['inset' => '0', 'margin' => '0', 'width' => '100vw', 'height' => '100dvh'],
            '.pp--corner' => ['inset' => 'auto'],
            '.pp--bar' => ['inset' => 'auto 0 0 0', 'margin' => '0'],
            // Croix.
            '.pp .pp__close' => ['position' => 'absolute', 'margin' => '0', 'padding' => '0', 'border' => '0', 'min-width' => '0', 'min-height' => '0', 'appearance' => 'none'],
            '.pp .pp__close:is(:hover, :focus, :active)' => ['color' => 'var(--pp-close-color, var(--pp-text))', 'background' => 'var(--pp-close-bg, var(--pp-bg))'],
            '.pp__close path' => ['fill' => 'none', 'stroke' => 'currentColor'],
            // Titre (un reset met h2 { font-weight: inherit; font-size: inherit }).
            '.pp__title' => ['padding' => '0', 'color' => 'inherit', 'font-size' => '1.5em', 'font-weight' => '700', 'text-align' => 'inherit'],
            // Texte Bard : marges, puces, retraits et couleur de la fenêtre.
            ':is(.pp__text, .pp__note) :is(p, ul, ol, li, strong, b, em, i)' => ['color' => 'inherit'],
            ':is(.pp__text, .pp__note) p' => ['margin' => '0 0 0.75em', 'padding' => '0'],
            ':is(.pp__text, .pp__note) :is(ul, ol)' => ['padding-inline-start' => '1.5em'],
            ':is(.pp__text, .pp__note) ul' => ['list-style' => 'disc outside'],
            ':is(.pp__text, .pp__note) ol' => ['list-style' => 'decimal outside'],
            ':is(.pp__text, .pp__note) li' => ['display' => 'list-item'],
            ':is(.pp__text, .pp__note) :is(strong, b)' => ['font-weight' => '700'],
            '.pp a:not(.pp-btn)' => ['color' => 'inherit', 'text-decoration' => 'underline'],
            // Boutons.
            '.pp .pp-btn' => ['display' => 'inline-flex', 'width' => 'auto', 'height' => 'auto', 'margin' => '0', 'color' => 'var(--pp-btn-text)', 'background' => 'var(--pp-btn-bg)', 'appearance' => 'none', 'opacity' => '1'],
            '.pp .pp-btn:is(:hover, :focus, :active, :visited)' => ['color' => 'var(--pp-btn-text)', 'background' => 'var(--pp-btn-bg)'],
            '.pp .pp-btn--secondary:is(:hover, :focus, :active, :visited)' => ['color' => 'var(--pp-text)', 'background' => 'transparent'],
            // Image et vidéo.
            '.pp__media img' => ['display' => 'block', 'width' => '100%', 'height' => 'auto', 'margin' => '0', 'border' => '0'],
            '.pp .pp__play' => ['appearance' => 'none', 'margin' => '0', 'padding' => '0'],
            '.pp__embed iframe' => ['display' => 'block', 'height' => '100%'],
            // Formulaire.
            '.pp-field__label' => ['margin' => '0', 'color' => 'inherit', 'font-weight' => '600'],
            '.pp .pp-field input:not([type="checkbox"], [type="radio"], [type="file"])' => ['width' => '100%', 'margin' => '0', 'color' => 'var(--pp-text)', 'background' => 'var(--pp-bg)', 'box-shadow' => 'none', 'appearance' => 'none'],
            '.pp .pp-field select' => ['appearance' => 'auto'],
            '.pp .pp-field input[type="checkbox"]' => ['appearance' => 'auto', 'margin' => '0.15em 0 0'],
            '.pp-field__help' => ['color' => 'inherit'],
            '.pp-field__error' => ['color' => 'inherit'],
            '.pp__status' => ['color' => 'inherit'],
            '.pp__notice' => ['color' => 'inherit'],
        ];

        foreach ($expected as $selector => $declarations) {
            $this->assertArrayHasKey($selector, $rules, "Règle absente : {$selector}");

            foreach ($declarations as $property => $value) {
                $this->assertSame($value, $rules[$selector][$property] ?? null, "{$selector} { {$property} }");
            }
        }

        // Aucun format ne remet la fenêtre ailleurs qu'en position fixe.
        foreach ($rules as $selector => $declarations) {
            if (preg_match('/^\.pp--[a-z-]+$/', $selector) && isset($declarations['position'])) {
                $this->assertSame('fixed', $declarations['position'], $selector);
            }
        }
    }

    public static function siteRules(): array
    {
        return [
            // [règle de l'addon, règle globale d'un site qu'elle doit battre]
            'fenêtre / body > *' => ['.pp', 'body > *'],
            'fenêtre fermée / dialog' => ['.pp:not([open])', 'dialog'],
            'défilement bloqué / html' => ['html:has(.pp:modal)', 'html'],
            'titre / h2' => ['.pp__title', 'h2'],
            'puces / ul' => [':is(.pp__text, .pp__note) ul', 'ul'],
            'texte / p' => [':is(.pp__text, .pp__note) :is(p, ul, ol, li, strong, b, em, i)', 'p'],
            'lien / a:hover' => ['.pp a:not(.pp-btn)', 'a:hover'],
            'bouton / a:visited' => ['.pp .pp-btn', 'a:visited'],
            'bouton / button[type=submit]' => ['.pp .pp-btn', 'button[type="submit"]'],
            'bouton survolé / button[type=submit]:hover' => ['.pp .pp-btn:is(:hover, :focus, :active, :visited)', 'button[type="submit"]:hover'],
            'croix / button[type=button]' => ['.pp .pp__close', 'button[type="button"]'],
            'croix survolée / button[type=button]:hover' => ['.pp .pp__close:is(:hover, :focus, :active)', 'button[type="button"]:hover'],
            'dessin de la croix / svg path' => ['.pp__close path', 'svg path'],
            'image / img' => ['.pp__media img', 'img'],
            'champ / input[type=email]:focus' => ['.pp .pp-field input:not([type="checkbox"], [type="radio"], [type="file"])', 'input[type="email"]:focus'],
            'liste déroulante / select:focus' => ['.pp .pp-field select', 'select:focus'],
            'case / [type=checkbox]:checked' => ['.pp .pp-field input[type="checkbox"]', 'input[type="checkbox"]:checked'],
            'libellé / label' => ['.pp-field__label', 'label'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('siteRules')]
    public function test_les_selecteurs_passent_devant_les_regles_globales_du_site(string $ours, string $site): void
    {
        $this->assertArrayHasKey($ours, $this->rules(), "Règle absente : {$ours}");
        $this->assertGreaterThan(
            $this->specificity($site),
            $this->specificity($ours),
            "{$ours} (".implode(',', $this->specificity($ours)).") doit passer devant {$site} (".implode(',', $this->specificity($site)).')'
        );
    }

    public function test_la_fenetre_porte_data_lenis_prevent(): void
    {
        // Lenis (défilement « doux » d'un site) ignore la molette dans un élément qui le porte.
        $this->makePopup(['heading' => 'Bonjour']);

        $html = (string) Antlers::parse('{{ popups }}', [], true);

        $this->assertMatchesRegularExpression('#<dialog id="pp-essai" [^>]*\bdata-lenis-prevent\b#', $html);
    }

    public function test_le_calcul_de_specificite_de_ce_test(): void
    {
        $this->assertSame([0, 0, 1], $this->specificity('h2'));
        $this->assertSame([0, 0, 1], $this->specificity('body > *'));
        $this->assertSame([0, 0, 2], $this->specificity('svg path'));
        $this->assertSame([0, 1, 1], $this->specificity('a:hover'));
        $this->assertSame([0, 1, 1], $this->specificity('button[type="submit"]'));
        $this->assertSame([0, 2, 0], $this->specificity('.pp .pp-btn'));
        $this->assertSame([0, 3, 0], $this->specificity('.pp .pp-btn:is(:hover, :focus)'));
        $this->assertSame([0, 2, 1], $this->specificity('.pp a:not(.pp-btn)'));
        $this->assertSame([0, 2, 1], $this->specificity('html:has(.pp:modal)'));
        $this->assertSame([0, 1, 1], $this->specificity(':is(.pp__text, .pp__note) ul'));
        $this->assertSame([0, 1, 1], $this->specificity('.pp::backdrop'));
        $this->assertSame([0, 0, 1], $this->specificity(':where(.x, #y) p'));
        $this->assertSame([1, 0, 0], $this->specificity('#a'));
    }

    private function css(): string
    {
        return (string) file_get_contents(self::CSS);
    }

    /**
     * Règles de premier niveau de popups.css (hors @media et @container) : sélecteur =>
     * [propriété => valeur], la dernière déclaration l'emportant comme dans le navigateur.
     */
    private function rules(): array
    {
        $css = preg_replace('#/\*.*?\*/#s', '', $this->css());
        $rules = [];
        $length = strlen($css);
        $start = 0;
        $depth = 0;

        for ($i = 0; $i < $length; $i++) {
            if ($css[$i] === '{') {
                if ($depth === 0) {
                    $prelude = trim(substr($css, $start, $i - $start));
                    $open = $i;
                }

                $depth++;
            } elseif ($css[$i] === '}') {
                $depth--;

                if ($depth === 0) {
                    if (! str_starts_with($prelude, '@')) {
                        $body = substr($css, $open + 1, $i - $open - 1);

                        foreach ($this->splitList($prelude) as $selector) {
                            $rules[$selector] = array_merge($rules[$selector] ?? [], $this->declarations($body));
                        }
                    }

                    $start = $i + 1;
                }
            }
        }

        return $rules;
    }

    private function declarations(string $body): array
    {
        $declarations = [];

        foreach (explode(';', $body) as $declaration) {
            if (str_contains($declaration, ':')) {
                [$property, $value] = array_map('trim', explode(':', $declaration, 2));
                $declarations[$property] = preg_replace('/\s+/', ' ', $value);
            }
        }

        return $declarations;
    }

    /** Liste séparée par des virgules hors parenthèses : « a, b:is(c, d) » → [a, b:is(c, d)]. */
    private function splitList(string $list): array
    {
        $parts = [];
        $current = '';
        $depth = 0;

        foreach (str_split($list) as $char) {
            if ($char === ',' && $depth === 0) {
                $parts[] = trim(preg_replace('/\s+/', ' ', $current));
                $current = '';

                continue;
            }

            $depth += $char === '(' ? 1 : ($char === ')' ? -1 : 0);
            $current .= $char;
        }

        $parts[] = trim(preg_replace('/\s+/', ' ', $current));

        return array_values(array_filter($parts, 'strlen'));
    }

    /**
     * Spécificité [id, classe, élément] d'un sélecteur simple (sans virgule) : :is(), :not() et
     * :has() comptent pour leur argument le plus spécifique, :where() pour rien.
     */
    private function specificity(string $selector): array
    {
        $total = [0, 0, 0];

        while (preg_match('/:(is|not|has|where)\(/', $selector, $match, PREG_OFFSET_CAPTURE)) {
            $open = $match[0][1] + strlen($match[0][0]) - 1;
            $depth = 0;

            for ($close = $open; $close < strlen($selector); $close++) {
                $depth += $selector[$close] === '(' ? 1 : ($selector[$close] === ')' ? -1 : 0);

                if ($depth === 0) {
                    break;
                }
            }

            if ($match[1][0] !== 'where') {
                $best = [0, 0, 0];

                foreach ($this->splitList(substr($selector, $open + 1, $close - $open - 1)) as $argument) {
                    $best = max($best, $this->specificity($argument));
                }

                $total = [$total[0] + $best[0], $total[1] + $best[1], $total[2] + $best[2]];
            }

            $selector = substr($selector, 0, $match[0][1]).' '.substr($selector, $close + 1);
        }

        $selector = preg_replace('/\[[^\]]*\]/', ' .attribut ', $selector);
        $elements = preg_match_all('/::[a-z-]+/', $selector);
        $selector = preg_replace('/::[a-z-]+/', ' ', $selector);

        return [
            $total[0] + preg_match_all('/#[\w-]+/', $selector),
            $total[1] + preg_match_all('/\.[\w-]+|:[a-z-]+/', $selector),
            $total[2] + $elements + preg_match_all('/(?:^|[\s>+~])[a-z][\w-]*/i', $selector),
        ];
    }
}
