<?php

namespace Foorintodev\Popups;

use Carbon\CarbonInterface;
use Foorintodev\Popups\Support\Contrast;
use Foorintodev\Popups\Support\Lang;
use Foorintodev\Popups\Support\Video;
use Statamic\Contracts\Assets\Asset;
use Statamic\Contracts\Entries\Entry;
use Statamic\Contracts\Query\Builder;
use Statamic\Facades\Entry as Entries;
use Statamic\Facades\Form as Forms;
use Statamic\Facades\Image;
use Statamic\Fields\Value;
use Statamic\Fields\Values;
use Throwable;

/**
 * Une pop-up prête à afficher, lue dans son entrée.
 *
 * Tout ce qui finit dans la page est vérifié ici : couleurs (hexadécimal seulement, elles
 * vont dans un attribut style), choix connus (sinon valeur par défaut), nombres ramenés dans
 * leurs bornes, adresses des boutons limitées à http(s), mailto, tel et aux liens du site.
 * Une entrée écrite à la main, ou un blueprint modifié, ne peut donc pas casser la page.
 *
 * DEFAULTS et CHOICES reprennent les valeurs par défaut et les choix de PopupBlueprint
 * (un test vérifie qu'ils restent identiques).
 */
class Popup
{
    public const DEFAULTS = [
        'media_type' => 'none',
        'video_source' => 'file',
        'video_autoplay' => false,
        'media_position' => 'top',
        'format' => 'modal',
        'corner_position' => 'bottom_right',
        'bar_position' => 'bottom',
        'size' => 'medium',
        'width' => 560,
        'padding' => 'normal',
        'text_align' => 'left',
        'background_color' => '#ffffff',
        'text_color' => '#1a1a1a',
        'button_color' => '#1a1a1a',
        'button_text_color' => '#ffffff',
        'overlay' => true,
        'overlay_color' => '#000000',
        'overlay_opacity' => 60,
        'overlay_blur' => 0,
        'close_style' => 'circle',
        'close_size' => 'medium',
        'close_colors' => false,
        'close_color' => '#1a1a1a',
        'close_background' => '#ffffff',
        'corners' => 'rounded',
        'radius' => 'medium',
        'shadow' => 'light',
        'animation' => 'fade',
        'close_on_overlay' => true,
        'triggers' => ['delay'],
        'delay_seconds' => 3,
        'scroll_percent' => 50,
        'inactivity_seconds' => 30,
        'pages_mode' => 'all',
        'include_children' => false,
        'devices' => 'all',
        'visitors' => 'all',
        'min_pages' => 1,
        'after_close' => 'days',
        'close_days' => 7,
        'after_action' => 'never',
        'action_days' => 30,
        'max_views' => 0,
    ];

    public const CHOICES = [
        'media_type' => ['none', 'image', 'video'],
        'video_source' => ['file', 'embed'],
        'media_position' => ['top', 'left', 'right', 'background'],
        'format' => ['modal', 'corner', 'bar', 'fullscreen'],
        'corner_position' => ['bottom_right', 'bottom_left', 'top_right', 'top_left'],
        'bar_position' => ['bottom', 'top'],
        'size' => ['small', 'medium', 'large', 'custom'],
        'padding' => ['compact', 'normal', 'spacious'],
        'text_align' => ['left', 'center'],
        'close_style' => ['circle', 'square', 'plain'],
        'close_size' => ['small', 'medium', 'large'],
        'corners' => ['square', 'rounded'],
        'radius' => ['small', 'medium', 'large'],
        'shadow' => ['none', 'light', 'strong'],
        'animation' => ['fade', 'zoom', 'slide', 'none'],
        'triggers' => ['delay', 'scroll', 'exit', 'inactivity'],
        'pages_mode' => ['all', 'only', 'except'],
        'devices' => ['all', 'desktop', 'mobile'],
        'visitors' => ['all', 'new', 'returning'],
        'after_close' => self::FREQUENCIES,
        'after_action' => self::FREQUENCIES,
    ];

    /** Après une fermeture ou une action : quand la pop-up peut-elle revenir d'elle-même ? */
    private const FREQUENCIES = ['every_page', 'next_visit', 'days', 'never'];

    /** Largeur de la fenêtre (px) selon le format et la taille choisie. */
    public const WIDTHS = [
        'modal' => ['small' => 420, 'medium' => 560, 'large' => 800],
        'corner' => ['small' => 300, 'medium' => 360, 'large' => 440],
    ];

    public const MIN_WIDTH = 240;

    public const MAX_WIDTH = 1600;

    /** Hauteur choisie pour une image au-dessus du texte (px). */
    public const MIN_MEDIA_HEIGHT = 80;

    public const MAX_MEDIA_HEIGHT = 1000;

    /** Largeurs proposées au navigateur pour les images (srcset). */
    private const IMAGE_WIDTHS = [480, 800, 1200, 1600, 2000];

    /** Formats que Glide ne retravaille pas : servis tels quels. */
    private const ORIGINAL_FORMATS = ['svg', 'gif'];

    private const BUTTON_STYLES = ['primary', 'secondary', 'custom'];

    /** Couleurs d'un bouton personnalisé sans valeur lisible (celles du blueprint). */
    private const CUSTOM_BUTTON = ['background' => '#1a1a1a', 'text' => '#ffffff'];

    private const URL_SCHEMES = ['http', 'https', 'mailto', 'tel'];

    /** Média calculé une fois : null = pas encore lu, false = aucun. */
    private array|false|null $media = null;

    public function __construct(public readonly Entry $entry) {}

    public static function fromEntry(Entry $entry): static
    {
        return new static($entry);
    }

    public function id(): string
    {
        return (string) $this->entry->id();
    }

    /** Nom utilisé par les boutons du site (data-popup="…") et dans les attributs id. */
    public function slug(): string
    {
        $slug = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) $this->entry->slug());

        return trim($slug, '-') ?: 'popup-'.substr(md5($this->id()), 0, 8);
    }

    public function lang(): ?string
    {
        return $this->entry->site()?->lang();
    }

    /** Incrémentée par « Réafficher à tout le monde » (ResetSeenVersion). */
    public function version(): int
    {
        return max(1, (int) $this->entry->value('version'));
    }

    public function heading(): string
    {
        return trim((string) $this->entry->value('heading'));
    }

    public function description(): string
    {
        return $this->richText('description');
    }

    public function footnote(): string
    {
        return $this->richText('footnote');
    }

    public function format(): string
    {
        return $this->choice('format');
    }

    /**
     * Fenêtre modale (voile, page inerte, focus gardé dans la fenêtre) ou fenêtre flottante
     * (la page reste utilisable). Le plein écran couvre tout : toujours modal.
     */
    public function isModal(): bool
    {
        return $this->format() === 'fullscreen' || $this->bool('overlay');
    }

    public function closesOnOverlay(): bool
    {
        return $this->isModal() && $this->bool('overlay') && $this->bool('close_on_overlay');
    }

    public function animation(): string
    {
        return $this->choice('animation');
    }

    public function width(): ?int
    {
        $format = $this->format();

        if (! isset(self::WIDTHS[$format])) {
            return null;
        }

        $size = $this->choice('size');

        if ($size === 'custom') {
            return $this->integer('width', self::MIN_WIDTH, self::MAX_WIDTH);
        }

        return self::WIDTHS[$format][$size];
    }

    public function classes(): string
    {
        $format = $this->format();
        $media = $this->media();

        $classes = [
            'pp',
            'pp--'.$format,
            'pp--align-'.$this->choice('text_align'),
            'pp--pad-'.$this->choice('padding'),
            'pp--shadow-'.$this->choice('shadow'),
            'pp--anim-'.$this->animation(),
            'pp--radius-'.$this->radius(),
            'pp--close-'.$this->choice('close_style'),
            'pp--close-'.$this->choice('close_size'),
        ];

        if ($format === 'corner') {
            $classes[] = 'pp--'.str_replace('_', '-', $this->choice('corner_position'));
        }

        if ($format === 'bar') {
            $classes[] = 'pp--bar-'.$this->choice('bar_position');
        }

        if ($media) {
            $classes[] = 'pp--media-'.$this->mediaPosition();
        }

        if ($this->mediaHeight()) {
            $classes[] = 'pp--media-height';
        }

        if (! $this->isModal()) {
            $classes[] = 'pp--floating';
        }

        // Classes ajoutées par le rédacteur : même règle que la validation du champ.
        foreach (preg_split('/\s+/', trim((string) $this->entry->value('css_class'))) as $class) {
            if (preg_match('/^[A-Za-z_][A-Za-z0-9_-]*$/', $class)) {
                $classes[] = $class;
            }
        }

        return implode(' ', array_unique($classes));
    }

    /** Variables CSS de la fenêtre (attribut style) : seulement des couleurs et des nombres vérifiés. */
    public function style(): string
    {
        $vars = [
            '--pp-bg' => $this->color('background_color'),
            '--pp-text' => $this->color('text_color'),
            '--pp-btn-bg' => $this->color('button_color'),
            '--pp-btn-text' => $this->color('button_text_color'),
            '--pp-overlay' => $this->overlayColor(),
            '--pp-blur' => $this->integer('overlay_blur', 0, 20).'px',
        ];

        if ($width = $this->width()) {
            $vars['--pp-width'] = $width.'px';
        }

        // Croix à ses propres couleurs ; sinon elle suit le texte et le fond de la fenêtre.
        if ($this->bool('close_colors')) {
            $vars['--pp-close-color'] = $this->color('close_color');

            if ($this->choice('close_style') !== 'plain') {
                $vars['--pp-close-bg'] = $this->color('close_background');
            }
        }

        if ($height = $this->mediaHeight()) {
            $vars['--pp-media-height'] = $height.'px';
        }

        return collect($vars)->map(fn ($value, $name) => "{$name}:{$value}")->implode(';');
    }

    /**
     * Image ou vidéo de la pop-up, null s'il n'y en a pas (ou si le fichier a disparu).
     *
     * @return array{type: string}|null
     */
    public function media(): ?array
    {
        if ($this->media === null) {
            $this->media = match ($this->choice('media_type')) {
                'image' => $this->image(),
                'video' => $this->video(),
                default => null,
            } ?? false;
        }

        return $this->media ?: null;
    }

    /** Un lecteur YouTube ou Vimeo ne peut pas servir de fond : il passe au-dessus du texte. */
    public function mediaPosition(): string
    {
        $position = $this->choice('media_position');

        return $position === 'background' && ($this->media()['type'] ?? null) === 'embed' ? 'top' : $position;
    }

    /**
     * Hauteur choisie (px) d'une image au-dessus du texte, ramenée dans ses bornes ; null si
     * rien n'est saisi (l'image garde ses proportions) ou si elle ne s'applique pas : vidéo,
     * image à côté ou en fond, barre (image à côté du texte sur un écran large).
     */
    public function mediaHeight(): ?int
    {
        $value = $this->entry->value('media_height');

        if (! is_numeric($value) || $this->format() === 'bar' || $this->mediaPosition() !== 'top'
            || ($this->media()['type'] ?? null) !== 'image') {
            return null;
        }

        return max(self::MIN_MEDIA_HEIGHT, min(self::MAX_MEDIA_HEIGHT, (int) $value));
    }

    /**
     * colors : couleurs d'un bouton personnalisé (hexadécimal vérifié), null pour les autres.
     *
     * @return list<array{label: string, url: ?string, close: bool, new_tab: bool, style: string, colors: ?array{background: string, text: string}}>
     */
    public function buttons(): array
    {
        $rows = $this->entry->augmentedValue('buttons')->value();

        if (! is_iterable($rows)) {
            return [];
        }

        $buttons = [];

        foreach ($rows as $row) {
            $raw = fn (string $key) => $row instanceof Values ? $row->raw($key) : ($row[$key] ?? null);

            $label = trim((string) $raw('label'));
            $close = $raw('action') === 'close';
            $url = $close ? null : static::safeUrl($row instanceof Values ? $row['url'] : $raw('url'));

            if ($label === '' || (! $close && ! $url)) {
                continue;
            }

            $style = in_array($raw('style'), self::BUTTON_STYLES, true) ? $raw('style') : 'primary';

            $buttons[] = [
                'label' => $label,
                'url' => $url,
                'close' => $close,
                'new_tab' => ! $close && (bool) $raw('new_tab'),
                'style' => $style,
                'colors' => $style === 'custom' ? [
                    'background' => static::hex($raw('custom_background')) ?? self::CUSTOM_BUTTON['background'],
                    'text' => static::hex($raw('custom_text_color')) ?? self::CUSTOM_BUTTON['text'],
                ] : null,
            ];

            if (count($buttons) === 2) {
                break;
            }
        }

        return $buttons;
    }

    /** Formulaire Statamic à afficher (handle), s'il existe toujours. */
    public function form(): ?string
    {
        $handle = $this->strings('form_handle')[0] ?? null;

        return $handle && preg_match('/^[A-Za-z0-9_-]+$/', $handle) && Forms::find($handle) ? $handle : null;
    }

    /** Texte du bouton d'envoi (« Envoyer » dans la langue du site si rien n'est saisi). */
    public function formSubmit(): string
    {
        return $this->label('form_submit', 80) ?? Lang::get('form.submit', $this->lang());
    }

    /** Message affiché à la place du formulaire une fois envoyé. */
    public function formSuccess(): string
    {
        return $this->label('form_success', 200) ?? Lang::get('form.success', $this->lang());
    }

    /**
     * Ouvertures automatiques cochées, avec leur réglage :
     * ['delay' => secondes, 'scroll' => %, 'exit' => true, 'inactivity' => secondes].
     * Rien de coché : ouverture par un bouton du site seulement.
     */
    public function triggers(): array
    {
        // Absent = rien de coché : Statamic n'écrit pas une liste vide dans le fichier
        // (Arr::removeNullValues). « Après un délai » est coché d'avance à la création dans le
        // CP (DEFAULTS), donc une nouvelle pop-up l'enregistre bien.
        $checked = (array) ($this->entry->value('triggers') ?? []);

        $triggers = [];

        foreach (self::CHOICES['triggers'] as $trigger) {
            if (! in_array($trigger, $checked, true)) {
                continue;
            }

            $triggers[$trigger] = match ($trigger) {
                'delay' => $this->integer('delay_seconds', 0, 3600),
                'scroll' => $this->integer('scroll_percent', 5, 100),
                'exit' => true,
                'inactivity' => $this->integer('inactivity_seconds', 5, 3600),
            };
        }

        return $triggers;
    }

    public function startsAt(): ?CarbonInterface
    {
        return $this->date('starts_at');
    }

    public function endsAt(): ?CarbonInterface
    {
        return $this->date('ends_at');
    }

    /** Période terminée : la pop-up n'est plus mise dans les pages. */
    public function hasEnded(?CarbonInterface $now = null): bool
    {
        $end = $this->endsAt();

        return $end !== null && $end->lt($now ?? now());
    }

    public function pagesMode(): string
    {
        return $this->choice('pages_mode');
    }

    /** Pages choisies (identifiants). */
    public function pageIds(): array
    {
        return $this->strings('pages');
    }

    public function includesChildren(): bool
    {
        return $this->bool('include_children');
    }

    /** Collections entières choisies (handles). */
    public function targetCollections(): array
    {
        return $this->strings('target_collections');
    }

    /** Adresses (motifs avec *), une par ligne dans le CP. */
    public function urlPatterns(): array
    {
        return $this->strings('url_patterns');
    }

    public function devices(): string
    {
        return $this->choice('devices');
    }

    public function visitors(): string
    {
        return $this->choice('visitors');
    }

    public function minPages(): int
    {
        return $this->integer('min_pages', 1, 100);
    }

    /*
     * Onglet « Fréquence ». Appliqué dans le navigateur, à l'ouverture automatique seulement :
     * un bouton du site ouvre toujours la pop-up.
     */

    public function afterClose(): string
    {
        return $this->choice('after_close');
    }

    public function closeDays(): int
    {
        return $this->integer('close_days', 1, 3650);
    }

    public function afterAction(): string
    {
        return $this->choice('after_action');
    }

    public function actionDays(): int
    {
        return $this->integer('action_days', 1, 3650);
    }

    /** Affichages au plus pour un même visiteur (0 : pas de limite). */
    public function maxViews(): int
    {
        return $this->integer('max_views', 0, 1000);
    }

    /** Paramètre d'adresse exigé (« utm_source=newsletter »), sans « ? » au début. */
    public function urlParam(): ?string
    {
        $param = ltrim(trim((string) $this->entry->value('url_param')), '?');

        return $param === '' ? null : mb_substr($param, 0, 200);
    }

    /**
     * Ce que le navigateur doit savoir de la pop-up (config JSON de la page).
     *
     * @param  bool  $targeted  la page fait partie des pages visées (Targeting::matches()) :
     *                          seule l'ouverture automatique en dépend, un bouton du site
     *                          l'ouvre partout.
     */
    public function toConfig(bool $targeted = true): array
    {
        $triggers = $this->triggers();

        return [
            'id' => $this->id(),
            'slug' => $this->slug(),
            'version' => $this->version(),
            'modal' => $this->isModal(),
            'closeOnOverlay' => $this->closesOnOverlay(),
            'animation' => $this->animation(),
            'auto' => $targeted && $triggers !== [],
            'triggers' => (object) $triggers,
            // Dates en millisecondes : comparées à l'heure du visiteur, page en cache comprise.
            'start' => $this->startsAt() ? $this->startsAt()->getTimestamp() * 1000 : null,
            'end' => $this->endsAt() ? $this->endsAt()->getTimestamp() * 1000 : null,
            'devices' => $this->devices(),
            'visitors' => $this->visitors(),
            'minPages' => $this->minPages(),
            'param' => $this->urlParam(),
            'afterClose' => $this->afterClose(),
            'closeDays' => $this->closeDays(),
            'afterAction' => $this->afterAction(),
            'actionDays' => $this->actionDays(),
            'maxViews' => $this->maxViews(),
        ];
    }

    /**
     * Adresse d'un bouton, ou null si elle n'est pas sûre : seulement http(s), mailto, tel,
     * et les liens du site (/page, #ancre, ?param). Refuse javascript:, data:…
     */
    public static function safeUrl(mixed $value): ?string
    {
        if ($value instanceof Value) {
            $value = $value->value();
        }

        // Lien du fieldtype « link » (ArrayableLink), entrée ou média.
        if (is_object($value) && method_exists($value, 'url')) {
            $value = $value->url();
        }

        $url = preg_replace('/[\x00-\x1F\x7F]/', '', trim((string) $value));

        // Valeur brute d'un lien vers une entrée (blueprint sans fieldtype « link »).
        if (str_starts_with($url, 'entry::')) {
            $url = (string) Entries::find(substr($url, 7))?->url();
        }

        if ($url === '') {
            return null;
        }

        if (preg_match('/^([A-Za-z][A-Za-z0-9+.-]*):/', $url, $match)) {
            return in_array(strtolower($match[1]), self::URL_SCHEMES, true) ? $url : null;
        }

        return $url;
    }

    private function image(): ?array
    {
        $asset = $this->asset('image');

        if (! $asset || ! ($source = $this->imageSource($asset))) {
            return null;
        }

        return [
            'type' => 'image',
            'alt' => trim((string) $asset->get('alt')),
            'focus' => static::focus($asset->get('focus')),
        ] + $source;
    }

    /**
     * Point d'intérêt d'une image (réglé dans les médias, « x-y-zoom » en %) pour
     * object-position : une image recadrée le garde dans le cadre. Null au centre ou si la
     * valeur est illisible (elle va dans un attribut style).
     */
    public static function focus(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^(\d{1,3}(?:\.\d+)?)-(\d{1,3}(?:\.\d+)?)(?:-|$)/', $value, $match)) {
            return null;
        }

        [$x, $y] = array_map(fn ($v) => round(min(100, (float) $v), 2), [$match[1], $match[2]]);

        return $x == 50 && $y == 50 ? null : "{$x}% {$y}%";
    }

    private function video(): ?array
    {
        $poster = ($asset = $this->asset('video_poster')) ? ($this->imageSource($asset, 1200)['src'] ?? null) : null;

        if ($this->choice('video_source') === 'embed') {
            $embed = Video::embed((string) $this->entry->value('video_url'));

            return $embed ? ['type' => 'embed', 'poster' => $poster] + $embed : null;
        }

        $file = $this->asset('video_file');
        $url = $file?->url();

        if (! $file || ! $url) {
            return null;
        }

        return [
            'type' => 'video',
            'src' => $url,
            'mime' => (string) $file->mimeType(),
            'poster' => $poster,
            'autoplay' => $this->bool('video_autoplay'),
        ];
    }

    /**
     * Adresses d'une image : versions réduites par Glide (srcset), sans jamais l'agrandir.
     * SVG et GIF (animé) servis tels quels.
     *
     * @return array{src: string, srcset: ?string, sizes: ?string, width: ?int, height: ?int}|null
     */
    private function imageSource(Asset $asset, ?int $max = null): ?array
    {
        if (! $asset->isImage() && ! $asset->isSvg()) {
            return null;
        }

        $width = (int) $asset->width() ?: null;
        $height = (int) $asset->height() ?: null;

        if ($asset->extensionIsOneOf(self::ORIGINAL_FORMATS)) {
            $url = $asset->url();

            return $url ? ['src' => $url, 'srcset' => null, 'sizes' => null, 'width' => $width, 'height' => $height] : null;
        }

        $widths = array_values(array_filter(
            self::IMAGE_WIDTHS,
            fn ($w) => (! $width || $w <= $width) && (! $max || $w <= $max),
        ));

        // Image plus petite que la plus petite des largeurs : une seule version, à sa taille.
        if (! $widths) {
            $widths = [$width ?: ($max ?: self::IMAGE_WIDTHS[0])];
        }

        try {
            $urls = array_map(
                fn ($w) => ['w' => $w, 'url' => Image::manipulate($asset, ['w' => $w, 'fit' => 'max'])],
                $widths,
            );
        } catch (Throwable $e) {
            report($e);

            return null;
        }

        return [
            'src' => end($urls)['url'],
            'srcset' => count($urls) > 1 ? implode(', ', array_map(fn ($u) => "{$u['url']} {$u['w']}w", $urls)) : null,
            'sizes' => count($urls) > 1 ? $this->imageSizes() : null,
            'width' => $width,
            'height' => $height,
        ];
    }

    /** Place occupée par l'image, pour que le navigateur choisisse la bonne version. */
    private function imageSizes(): string
    {
        $width = $this->width();

        return match (true) {
            $this->format() === 'bar' => '160px',
            ! $width => '100vw',
            // (pas mediaPosition() : on est en train de calculer le média)
            in_array($this->choice('media_position'), ['left', 'right'], true) => '(max-width: 640px) 100vw, '.intdiv($width, 2).'px',
            default => "(max-width: {$width}px) 100vw, {$width}px",
        };
    }

    private function asset(string $handle): ?Asset
    {
        try {
            $value = $this->entry->augmentedValue($handle)->value();
        } catch (Throwable) {
            return null;
        }

        if ($value instanceof Builder) {
            $value = $value->first();
        }

        if (is_iterable($value)) {
            $value = collect($value)->first();
        }

        return $value instanceof Asset ? $value : null;
    }

    /** HTML d'un champ Bard (ou Markdown) ; tout autre champ est échappé. */
    private function richText(string $handle): string
    {
        $value = $this->entry->augmentedValue($handle);
        $content = $value->value();

        if (! is_string($content) && ! $content instanceof \Stringable) {
            return '';
        }

        $content = trim((string) $content);

        if ($content === '') {
            return '';
        }

        if (in_array($value->fieldtype()?->handle(), ['bard', 'markdown'], true)) {
            return $content;
        }

        return '<p>'.nl2br(e($content)).'</p>';
    }

    private function radius(): string
    {
        // Barre et plein écran collent aux bords de l'écran : angles droits.
        if (in_array($this->format(), ['bar', 'fullscreen'], true) || $this->choice('corners') === 'square') {
            return 'none';
        }

        return $this->choice('radius');
    }

    private function overlayColor(): string
    {
        [$r, $g, $b] = Contrast::rgb($this->color('overlay_color'));
        $alpha = $this->integer('overlay_opacity', 0, 100) / 100;

        return "rgb({$r} {$g} {$b} / {$alpha})";
    }

    private function date(string $handle): ?CarbonInterface
    {
        try {
            $value = $this->entry->augmentedValue($handle)->value();
        } catch (Throwable) {
            return null;
        }

        return $value instanceof CarbonInterface ? $value : null;
    }

    /** Liste de textes (identifiants, handles, adresses), vides retirés. */
    private function strings(string $handle): array
    {
        $values = $this->entry->value($handle);

        if (is_string($values)) {
            $values = preg_split('/\R/', $values);
        }

        return collect(is_iterable($values) ? $values : [])
            ->filter(fn ($value) => is_scalar($value))
            ->map(fn ($value) => trim((string) $value))
            ->filter(fn ($value) => $value !== '')
            ->unique()
            ->values()
            ->all();
    }

    /** Texte court saisi (null s'il est vide), coupé à $max caractères. */
    private function label(string $handle, int $max): ?string
    {
        $value = $this->entry->value($handle);
        $value = is_scalar($value) ? trim((string) $value) : '';

        return $value === '' ? null : mb_substr($value, 0, $max);
    }

    private function choice(string $handle): string
    {
        $value = $this->entry->value($handle);

        return in_array($value, self::CHOICES[$handle], true) ? $value : self::DEFAULTS[$handle];
    }

    private function color(string $handle): string
    {
        return static::hex($this->entry->value($handle)) ?? self::DEFAULTS[$handle];
    }

    /** Couleur hexadécimale en minuscules, ou null (elle va dans un attribut style). */
    private static function hex(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : '';

        return preg_match('/^#([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $value) ? strtolower($value) : null;
    }

    private function bool(string $handle): bool
    {
        $value = $this->entry->value($handle);

        return $value === null ? self::DEFAULTS[$handle] : (bool) $value;
    }

    /** Nombre ramené dans ses bornes ; valeur par défaut s'il manque ou n'en est pas un. */
    private function integer(string $handle, int $min, int $max): int
    {
        $value = $this->entry->value($handle);

        $value = is_numeric($value) ? (int) $value : self::DEFAULTS[$handle];

        return max($min, min($max, $value));
    }
}
