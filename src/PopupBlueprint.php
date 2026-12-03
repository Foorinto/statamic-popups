<?php

namespace Foorintodev\Popups;

use Foorintodev\Popups\Rules\CloseContrast;
use Foorintodev\Popups\Rules\Contrast;
use Foorintodev\Popups\Stats\Report;
use Foorintodev\Popups\Support\Lang;
use Foorintodev\Popups\Support\Popups;
use Statamic\Contracts\Entries\Entry;
use Statamic\Facades\AssetContainer;
use Statamic\Statamic;

/**
 * Blueprint d'une pop-up (entrée de la collection des pop-ups), fourni par l'addon.
 *
 * Statamic ne propose pas de blueprint « de secours » pour une collection : quand la
 * collection n'a aucun fichier de blueprint, Statamic prend son blueprint « default », et le
 * listener ProvidePopupBlueprint le remplit avec ce contenu. Un fichier
 * resources/blueprints/collections/<collection>/*.yaml du site (créé par exemple depuis
 * « Modifier le blueprint » dans le CP) reste prioritaire.
 *
 * Libellés et aides : lang/<langue>/blueprint.php, dans la langue de l'utilisateur du CP.
 * Les noms de champs (handles) forment le contrat avec l'affichage : ne pas les renommer.
 */
class PopupBlueprint
{
    /** @param  Entry|null  $entry  pop-up affichée dans le CP (onglet Statistiques) */
    public static function contents(?Entry $entry = null): array
    {
        return [
            'title' => Lang::cp('title'),
            'tabs' => [
                'content' => static::tab('content', [
                    static::section('text', [
                        static::field('title', 'text', ['required' => true, 'validate' => ['max:200']]),
                        static::field('heading', 'text', ['validate' => ['max:200']]),
                        static::field('description', 'bard', [
                            'buttons' => ['bold', 'italic', 'anchor', 'unorderedlist', 'orderedlist'],
                            'save_html' => false,
                            'toolbar_mode' => 'fixed',
                            'remove_empty_nodes' => 'trim',
                            'link_noopener' => true,
                            'link_noreferrer' => true,
                        ]),
                    ]),
                    static::section('media', [
                        static::field('media_type', 'button_group', [
                            'options' => static::options('media_type', ['none', 'image', 'video']),
                            'default' => 'none',
                        ]),
                        static::assetField('image', [
                            'validate' => ['image'],
                            'if' => ['media_type' => 'equals image'],
                        ]),
                        static::field('video_source', 'button_group', [
                            'options' => static::options('video_source', ['file', 'embed']),
                            'default' => 'file',
                            'if' => ['media_type' => 'equals video'],
                        ]),
                        static::assetField('video_file', [
                            'validate' => ['mimes:mp4,webm'],
                            'if' => ['media_type' => 'equals video', 'video_source' => 'equals file'],
                        ]),
                        static::field('video_url', 'video', [
                            'if' => ['media_type' => 'equals video', 'video_source' => 'equals embed'],
                        ]),
                        static::assetField('video_poster', [
                            'validate' => ['image'],
                            'width' => 50,
                            'if' => ['media_type' => 'equals video'],
                        ]),
                        static::field('video_autoplay', 'toggle', [
                            'default' => false,
                            'width' => 50,
                            'if' => ['media_type' => 'equals video', 'video_source' => 'equals file'],
                        ]),
                        static::field('media_position', 'button_group', [
                            'options' => static::options('media_position', ['top', 'left', 'right', 'background']),
                            'default' => 'top',
                            'unless' => ['media_type' => 'equals none'],
                        ]),
                        // Vide : l'image garde ses proportions. Pas pour une barre (image à côté
                        // du texte sur un écran large).
                        static::field('media_height', 'integer', [
                            'width' => 50,
                            'validate' => ['nullable', 'integer', 'min:'.Popup::MIN_MEDIA_HEIGHT, 'max:'.Popup::MAX_MEDIA_HEIGHT],
                            'if' => ['media_type' => 'equals image', 'media_position' => 'equals top', 'format' => 'not bar'],
                        ]),
                    ]),
                    static::section('buttons', [
                        static::field('buttons', 'grid', [
                            'mode' => 'stacked',
                            'max_rows' => 2,
                            'add_row' => Lang::cp('fields.buttons.add_row'),
                            'fields' => [
                                static::field('label', 'text', ['required' => true, 'width' => 50, 'validate' => ['max:80']], 'buttons.fields.label'),
                                static::field('action', 'button_group', [
                                    'options' => static::options('buttons.fields.action', ['link', 'close']),
                                    'default' => 'link',
                                    'width' => 50,
                                ], 'buttons.fields.action'),
                                static::field('url', 'link', [
                                    'collections' => Popups::routableCollections(),
                                    'if' => ['action' => 'equals link'],
                                ], 'buttons.fields.url'),
                                static::field('new_tab', 'toggle', [
                                    'default' => false,
                                    'width' => 50,
                                    'if' => ['action' => 'equals link'],
                                ], 'buttons.fields.new_tab'),
                                static::field('style', 'button_group', [
                                    'options' => static::options('buttons.fields.style', ['primary', 'secondary', 'custom']),
                                    'default' => 'primary',
                                    'width' => 50,
                                ], 'buttons.fields.style'),
                                // Bouton à ses propres couleurs : n'importe laquelle (sélecteur du
                                // système ou code), le texte doit rester lisible dessus.
                                static::field('custom_background', 'color', static::color('#1a1a1a', 50) + [
                                    'if' => ['style' => 'equals custom'],
                                ], 'buttons.fields.custom_background'),
                                static::field('custom_text_color', 'color', static::color('#ffffff', 50, 'custom_background') + [
                                    'if' => ['style' => 'equals custom'],
                                ], 'buttons.fields.custom_text_color'),
                            ],
                        ]),
                    ]),
                    static::section('form', [
                        static::field('form_handle', 'form', ['max_items' => 1]),
                        static::field('form_submit', 'text', [
                            'placeholder' => Lang::get('form.submit'),
                            'width' => 50,
                            'validate' => ['max:80'],
                        ]),
                        static::field('form_success', 'text', [
                            'placeholder' => Lang::get('form.success'),
                            'width' => 50,
                            'validate' => ['max:200'],
                        ]),
                    ]),
                    static::section('footnote', [
                        static::field('footnote', 'bard', [
                            'buttons' => ['bold', 'italic', 'anchor'],
                            'save_html' => false,
                            'toolbar_mode' => 'fixed',
                            'remove_empty_nodes' => 'trim',
                            'link_noopener' => true,
                            'link_noreferrer' => true,
                        ]),
                    ]),
                ]),

                'appearance' => static::tab('appearance', [
                    static::section('shape', [
                        static::field('format', 'button_group', [
                            'options' => static::options('format', ['modal', 'corner', 'bar', 'fullscreen']),
                            'default' => 'modal',
                        ]),
                        static::field('corner_position', 'button_group', [
                            'options' => static::options('corner_position', ['bottom_right', 'bottom_left', 'top_right', 'top_left']),
                            'default' => 'bottom_right',
                            'if' => ['format' => 'equals corner'],
                        ]),
                        static::field('bar_position', 'button_group', [
                            'options' => static::options('bar_position', ['bottom', 'top']),
                            'default' => 'bottom',
                            'if' => ['format' => 'equals bar'],
                        ]),
                        static::field('size', 'button_group', [
                            'options' => static::options('size', ['small', 'medium', 'large', 'custom']),
                            'default' => 'medium',
                        ]),
                        static::field('width', 'integer', [
                            'default' => 560,
                            'width' => 50,
                            'validate' => ['nullable', 'integer', 'min:240', 'max:1600'],
                            'if' => ['size' => 'equals custom'],
                        ]),
                        static::field('padding', 'button_group', [
                            'options' => static::options('padding', ['compact', 'normal', 'spacious']),
                            'default' => 'normal',
                            'width' => 50,
                        ]),
                        static::field('text_align', 'button_group', [
                            'options' => static::options('text_align', ['left', 'center']),
                            'default' => 'left',
                            'width' => 50,
                        ]),
                    ]),
                    static::section('colors', [
                        static::field('background_color', 'color', static::color('#ffffff', 50)),
                        static::field('text_color', 'color', static::color('#1a1a1a', 50, 'background_color')),
                        static::field('button_color', 'color', static::color('#1a1a1a', 50)),
                        static::field('button_text_color', 'color', static::color('#ffffff', 50, 'button_color')),
                        static::field('overlay', 'toggle', ['default' => true]),
                        static::field('overlay_color', 'color', static::color('#000000', 33) + [
                            'if' => ['overlay' => true],
                        ]),
                        static::field('overlay_opacity', 'range', [
                            'min' => 0,
                            'max' => 100,
                            'step' => 5,
                            'default' => 60,
                            'width' => 33,
                            'if' => ['overlay' => true],
                        ]),
                        static::field('overlay_blur', 'range', [
                            'min' => 0,
                            'max' => 20,
                            'step' => 1,
                            'default' => 0,
                            'width' => 33,
                            'if' => ['overlay' => true],
                        ]),
                    ]),
                    static::section('close', [
                        static::field('close_style', 'button_group', [
                            'options' => static::options('close_style', ['circle', 'square', 'plain']),
                            'default' => 'circle',
                            'width' => 50,
                        ]),
                        static::field('close_size', 'button_group', [
                            'options' => static::options('close_size', ['small', 'medium', 'large']),
                            'default' => 'medium',
                            'width' => 50,
                        ]),
                        // Éteint : la croix suit les couleurs de la fenêtre (texte et fond).
                        static::field('close_colors', 'toggle', ['default' => false]),
                        static::field('close_color', 'color', static::color('#1a1a1a', 50) + [
                            'validate' => ['nullable', 'new '.CloseContrast::class],
                            'if' => ['close_colors' => true],
                        ]),
                        // Pas de fond pour la croix seule.
                        static::field('close_background', 'color', static::color('#ffffff', 50) + [
                            'if' => ['close_colors' => true, 'close_style' => 'not plain'],
                        ]),
                        static::field('close_on_overlay', 'toggle', ['default' => true]),
                    ]),
                    static::section('finish', [
                        static::field('corners', 'button_group', [
                            'options' => static::options('corners', ['square', 'rounded']),
                            'default' => 'rounded',
                            'width' => 50,
                        ]),
                        static::field('radius', 'button_group', [
                            'options' => static::options('radius', ['small', 'medium', 'large']),
                            'default' => 'medium',
                            'width' => 50,
                            'if' => ['corners' => 'equals rounded'],
                        ]),
                        static::field('shadow', 'button_group', [
                            'options' => static::options('shadow', ['none', 'light', 'strong']),
                            'default' => 'light',
                            'width' => 50,
                        ]),
                        static::field('animation', 'button_group', [
                            'options' => static::options('animation', ['fade', 'zoom', 'slide', 'none']),
                            'default' => 'fade',
                            'width' => 50,
                        ]),
                        static::field('css_class', 'text', [
                            // Une ou plusieurs classes CSS, rien d'autre (la valeur va dans un attribut).
                            'validate' => ['nullable', 'regex:/^[A-Za-z_][A-Za-z0-9_\- ]*$/', 'max:100'],
                        ]),
                    ]),
                ]),

                'trigger' => static::tab('trigger', [
                    static::section('auto', [
                        // « Après un délai » coché à la création seulement. Statamic n'écrit pas une liste
                        // vide : une pop-up enregistrée sans déclencheur n'a pas de valeur, et avec une
                        // valeur par défaut le formulaire d'édition la montrerait cochée (puis
                        // l'enregistrerait au passage suivant).
                        static::field('triggers', 'checkboxes', [
                            'options' => static::options('triggers', ['delay', 'scroll', 'exit', 'inactivity']),
                            'default' => $entry?->id() ? [] : ['delay'],
                        ]),
                        static::field('delay_seconds', 'integer', [
                            'default' => 3,
                            'width' => 33,
                            'validate' => ['nullable', 'integer', 'min:0', 'max:3600'],
                            'if' => ['triggers' => 'contains delay'],
                        ]),
                        static::field('scroll_percent', 'range', [
                            'min' => 5,
                            'max' => 100,
                            'step' => 5,
                            'default' => 50,
                            'width' => 33,
                            'if' => ['triggers' => 'contains scroll'],
                        ]),
                        static::field('inactivity_seconds', 'integer', [
                            'default' => 30,
                            'width' => 33,
                            'validate' => ['nullable', 'integer', 'min:5', 'max:3600'],
                            'if' => ['triggers' => 'contains inactivity'],
                        ]),
                    ]),
                    // Statamic n'affiche pas une section sans champ : l'exemple porte l'explication.
                    static::section('manual', [
                        static::field('manual_example', 'html', [
                            'html' => '<pre><code>'.e('<button type="button" data-popup="slug">…</button>')
                                ."\n".e('<a href="#popup-slug">…</a>').'</code></pre>',
                        ]),
                    ]),
                ]),

                'targeting' => static::tab('targeting', [
                    static::section('pages', [
                        static::field('pages_mode', 'button_group', [
                            'options' => static::options('pages_mode', ['all', 'only', 'except']),
                            'default' => 'all',
                        ]),
                        static::field('pages', 'entries', [
                            'collections' => Popups::routableCollections(),
                            'mode' => 'default',
                            'create' => false,
                            'width' => 66,
                            'unless' => ['pages_mode' => 'equals all'],
                        ]),
                        static::field('include_children', 'toggle', [
                            'default' => false,
                            'width' => 33,
                            'unless' => ['pages_mode' => 'equals all'],
                        ]),
                        static::field('target_collections', 'collections', [
                            'mode' => 'select',
                            'unless' => ['pages_mode' => 'equals all'],
                        ]),
                        static::field('url_patterns', 'list', [
                            'unless' => ['pages_mode' => 'equals all'],
                        ]),
                    ]),
                    static::section('visitors', [
                        static::field('devices', 'button_group', [
                            'options' => static::options('devices', ['all', 'desktop', 'mobile']),
                            'default' => 'all',
                            'width' => 50,
                        ]),
                        static::field('visitors', 'button_group', [
                            'options' => static::options('visitors', ['all', 'new', 'returning']),
                            'default' => 'all',
                            'width' => 50,
                        ]),
                        static::field('min_pages', 'integer', [
                            'default' => 1,
                            'width' => 50,
                            'validate' => ['nullable', 'integer', 'min:1', 'max:100'],
                        ]),
                        static::field('url_param', 'text', [
                            'placeholder' => 'utm_source=newsletter',
                            'width' => 50,
                            'validate' => ['nullable', 'max:200'],
                        ]),
                    ]),
                    static::section('period', [
                        static::field('starts_at', 'date', ['time_enabled' => true, 'width' => 50]),
                        static::field('ends_at', 'date', ['time_enabled' => true, 'width' => 50]),
                    ]),
                ]),

                'frequency' => static::tab('frequency', [
                    static::section('after', [
                        static::field('after_close', 'button_group', [
                            'options' => static::options('after_close', ['every_page', 'next_visit', 'days', 'never']),
                            'default' => 'days',
                        ]),
                        static::field('close_days', 'integer', [
                            'default' => 7,
                            'width' => 33,
                            'validate' => ['nullable', 'integer', 'min:1', 'max:3650'],
                            'if' => ['after_close' => 'equals days'],
                        ]),
                        static::field('after_action', 'button_group', [
                            // Mêmes choix qu'après une fermeture.
                            'options' => static::options('after_close', ['every_page', 'next_visit', 'days', 'never']),
                            'default' => 'never',
                        ]),
                        static::field('action_days', 'integer', [
                            'default' => 30,
                            'width' => 33,
                            'validate' => ['nullable', 'integer', 'min:1', 'max:3650'],
                            'if' => ['after_action' => 'equals days'],
                        ]),
                    ]),
                    static::section('limits', [
                        static::field('max_views', 'integer', [
                            'default' => 0,
                            'width' => 50,
                            'validate' => ['nullable', 'integer', 'min:0', 'max:1000'],
                        ]),
                        static::field('reset_seen', 'toggle', ['default' => false, 'width' => 50]),
                        // Incrémenté par ResetSeenVersion quand « Réafficher à tout le monde » est coché :
                        // le navigateur oublie ce que le visiteur avait fait d'une version précédente.
                        [
                            'handle' => 'version',
                            'field' => ['type' => 'integer', 'visibility' => 'hidden', 'default' => 1],
                        ],
                    ]),
                ]),
                'stats' => static::tab('stats', [
                    static::section('stats', array_values(array_filter([
                        // Calculé seulement pour le CP (le blueprint sert aussi à l'affichage).
                        static::field('stats_report', 'html', [
                            'html' => Statamic::isCpRoute() ? Report::forEntry($entry) : '',
                        ]),
                        // Effacement fait par ResetStats à l'enregistrement.
                        config('foorintodev-popups.stats') ? static::field('reset_stats', 'toggle', ['default' => false]) : null,
                    ]))),
                ]),
                // Colonne de droite : Statamic y ajoute ses champs (slug…). Déclarée pour son nom,
                // montré quand elle devient un onglet sur un écran étroit (sinon « Sidebar »).
                'sidebar' => [
                    'display' => Lang::cp('tabs.sidebar'),
                    'sections' => [['fields' => static::priorityNotice($entry)]],
                ],
            ],
        ];
    }

    /**
     * Avertissement « d'autres pop-ups passent avant celle-ci » (Priority), dans la colonne de
     * droite pour être vu depuis tous les onglets. Seulement sur la page d'édition du CP : le
     * blueprint sert aussi à la liste des pop-ups et à l'affichage du site, où le calcul (pages
     * du site comparées) n'a pas lieu d'être. Rien quand aucune pop-up ne passe avant.
     */
    private static function priorityNotice(?Entry $entry): array
    {
        if (! $entry?->id() || ! request()->routeIs('statamic.cp.collections.entries.edit')) {
            return [];
        }

        $html = Priority::notice($entry);

        return $html === '' ? [] : [static::field('priority_notice', 'html', ['html' => $html, 'hide_display' => true])];
    }

    private static function tab(string $handle, array $sections): array
    {
        return [
            'display' => Lang::cp("tabs.{$handle}"),
            'sections' => $sections,
        ];
    }

    private static function section(string $key, array $fields): array
    {
        $section = ['display' => Lang::cp("sections.{$key}.display")];

        if (Lang::hasCp("sections.{$key}.instructions")) {
            $section['instructions'] = Lang::cp("sections.{$key}.instructions");
        }

        return $section + ['fields' => $fields];
    }

    /** Un champ ; libellé et aide lus dans lang/<langue>/blueprint.php sous fields.<clé>. */
    private static function field(string $handle, string $type, array $config = [], ?string $key = null): array
    {
        $key ??= $handle;

        $field = ['type' => $type, 'display' => Lang::cp("fields.{$key}.display")];

        if (Lang::hasCp("fields.{$key}.instructions")) {
            $field['instructions'] = Lang::cp("fields.{$key}.instructions");
        }

        return ['handle' => $handle, 'field' => $field + $config];
    }

    /** Options traduites, dans l'ordre donné : [valeur => libellé]. */
    private static function options(string $key, array $values): array
    {
        return collect($values)
            ->mapWithKeys(fn ($value) => [$value => Lang::cp("fields.{$key}.options.{$value}")])
            ->all();
    }

    private static function color(string $default, int $width, ?string $contrastWith = null): array
    {
        $config = [
            'default' => $default,
            'width' => $width,
            'swatches' => ['#ffffff', '#f5f1ea', '#1a1a1a', '#000000'],
            // N'importe quelle couleur : sélecteur du système et code hexadécimal (défaut de
            // Statamic, écrit pour qu'il ne dépende pas d'un changement de leur côté).
            'allow_any' => true,
        ];

        if ($contrastWith) {
            $config['validate'] = ['nullable', 'new '.Contrast::class."({$contrastWith})"];
        }

        return $config;
    }

    /**
     * Un seul fichier, dans le container choisi en config (sinon le premier du site).
     * Sans container, un champ « assets » ferait planter le formulaire : on affiche à la
     * place un message qui explique quoi faire.
     */
    private static function assetField(string $handle, array $config): array
    {
        $container = static::assetContainer();

        if (! $container) {
            return static::field($handle, 'html', array_filter([
                'html' => '<p>'.e(Lang::cp('fields.no_container')).'</p>',
                'width' => $config['width'] ?? null,
                'if' => $config['if'] ?? null,
            ]));
        }

        return static::field($handle, 'assets', [
            'max_files' => 1,
            'mode' => 'list',
            'container' => $container,
        ] + $config);
    }

    private static function assetContainer(): ?string
    {
        $configured = config('foorintodev-popups.asset_container');

        if ($configured && AssetContainer::find($configured)) {
            return $configured;
        }

        return AssetContainer::all()->first()?->handle();
    }
}
