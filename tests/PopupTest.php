<?php

namespace Foorintodev\Popups\Tests;

use Foorintodev\Popups\Popup;
use Illuminate\Http\UploadedFile;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Facades\User;

class PopupTest extends TestCase
{
    // DEFAULTS et CHOICES de Popup doublent ceux du blueprint : ils ne doivent pas diverger.
    public function test_l_affichage_et_le_blueprint_ont_les_memes_valeurs_par_defaut_et_les_memes_choix(): void
    {
        $fields = $this->popupBlueprint()->fields()->all();

        foreach (Popup::DEFAULTS as $handle => $default) {
            $this->assertTrue($fields->has($handle), "Champ {$handle} absent du blueprint");
            $this->assertSame($default, $fields->get($handle)->defaultValue(), "Valeur par défaut de {$handle}");
        }

        foreach (Popup::CHOICES as $handle => $choices) {
            $this->assertSame($choices, array_keys($fields->get($handle)->get('options')), "Choix de {$handle}");
        }
    }

    public function test_une_popup_sans_reglage_prend_les_valeurs_par_defaut(): void
    {
        $popup = Popup::fromEntry($this->makePopup());

        $this->assertSame('modal', $popup->format());
        $this->assertTrue($popup->isModal());
        $this->assertTrue($popup->closesOnOverlay());
        $this->assertSame(560, $popup->width());
        $this->assertSame(
            '--pp-bg:#ffffff;--pp-text:#1a1a1a;--pp-btn-bg:#1a1a1a;--pp-btn-text:#ffffff;--pp-overlay:rgb(0 0 0 / 0.6);--pp-blur:0px;--pp-width:560px',
            $popup->style(),
        );
        $this->assertSame(
            'pp pp--modal pp--align-left pp--pad-normal pp--shadow-light pp--anim-fade pp--radius-medium pp--close-circle pp--close-medium',
            $popup->classes(),
        );
        $this->assertNull($popup->media());
        $this->assertNull($popup->mediaHeight());
        $this->assertSame([], $popup->buttons());
    }

    public function test_croix_forme_taille_et_couleurs(): void
    {
        $popup = Popup::fromEntry($this->makePopup([
            'close_style' => 'square',
            'close_size' => 'large',
            'close_colors' => true,
            'close_color' => '#FFFFFF',
            'close_background' => '#c0392b',
        ]));

        $this->assertStringContainsString('pp--close-square pp--close-large', $popup->classes());
        $this->assertStringEndsWith(';--pp-close-color:#ffffff;--pp-close-bg:#c0392b', $popup->style());
    }

    public function test_croix_seule_sans_fond(): void
    {
        $popup = Popup::fromEntry($this->makePopup([
            'close_style' => 'plain',
            'close_size' => 'small',
            'close_colors' => true,
            'close_color' => '#c0392b',
            'close_background' => '#000000',
        ]));

        $this->assertStringContainsString('pp--close-plain pp--close-small', $popup->classes());
        $this->assertStringContainsString('--pp-close-color:#c0392b', $popup->style());
        $this->assertStringNotContainsString('--pp-close-bg', $popup->style(), 'La croix seule n\'a pas de fond');
    }

    public function test_sans_couleurs_a_part_la_croix_suit_la_fenetre(): void
    {
        // Valeurs restées d'un réglage précédent : ignorées tant que l'interrupteur est éteint.
        $popup = Popup::fromEntry($this->makePopup([
            'close_colors' => false,
            'close_color' => '#c0392b',
            'close_background' => '#000000',
        ]));

        $this->assertStringNotContainsString('--pp-close', $popup->style());
    }

    public function test_croix_valeurs_inattendues(): void
    {
        $popup = Popup::fromEntry($this->makePopup([
            'close_style' => 'hexagone',
            'close_size' => 'xxl',
            'close_colors' => true,
            'close_color' => 'red;position:fixed',
            'close_background' => 'url(x)',
        ]));

        $this->assertStringContainsString('pp--close-circle pp--close-medium', $popup->classes());
        $this->assertStringEndsWith(';--pp-close-color:#1a1a1a;--pp-close-bg:#ffffff', $popup->style());
    }

    public function test_hauteur_de_l_image_au_dessus(): void
    {
        $this->mediaContainer();
        $this->upload(UploadedFile::fake()->image('paysage.jpg', 1600, 900));

        $image = ['media_type' => 'image', 'image' => 'paysage.jpg'];

        $popup = Popup::fromEntry($this->makePopup($image + ['media_height' => 240], 'haute'));
        $this->assertSame(240, $popup->mediaHeight());
        $this->assertStringContainsString('pp--media-top pp--media-height', $popup->classes());
        $this->assertStringEndsWith(';--pp-media-height:240px', $popup->style());

        // Ramenée dans ses bornes.
        $this->assertSame(Popup::MIN_MEDIA_HEIGHT, Popup::fromEntry($this->makePopup($image + ['media_height' => 10], 'basse'))->mediaHeight());
        $this->assertSame(Popup::MAX_MEDIA_HEIGHT, Popup::fromEntry($this->makePopup($image + ['media_height' => '5000'], 'immense'))->mediaHeight());

        // Sans effet : rien de saisi, valeur illisible, image à côté ou en fond, barre.
        foreach ([
            'vide' => $image,
            'illisible' => $image + ['media_height' => '300px;color:red'],
            'gauche' => $image + ['media_height' => 240, 'media_position' => 'left'],
            'fond' => $image + ['media_height' => 240, 'media_position' => 'background'],
            'barre' => $image + ['media_height' => 240, 'format' => 'bar'],
        ] as $slug => $data) {
            $popup = Popup::fromEntry($this->makePopup($data, $slug));

            $this->assertNull($popup->mediaHeight(), $slug);
            $this->assertStringNotContainsString('pp--media-height', $popup->classes(), $slug);
            $this->assertStringNotContainsString('--pp-media-height', $popup->style(), $slug);
        }
    }

    public function test_hauteur_sans_effet_sur_une_video(): void
    {
        $popup = Popup::fromEntry($this->makePopup([
            'media_type' => 'video',
            'video_source' => 'embed',
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'media_height' => 240,
        ]));

        $this->assertNotNull($popup->media());
        $this->assertNull($popup->mediaHeight());
    }

    public function test_point_d_interet_de_l_image(): void
    {
        $this->mediaContainer();
        $this->upload(UploadedFile::fake()->image('portrait.jpg', 900, 1200), ['focus' => '35-20-1.4']);

        $media = Popup::fromEntry($this->makePopup(['media_type' => 'image', 'image' => 'portrait.jpg']))->media();

        $this->assertSame('35% 20%', $media['focus']);

        // Centre (valeur de Statamic par défaut), décimales, bornes, valeurs illisibles.
        $this->assertNull(Popup::focus('50-50-1'));
        $this->assertSame('12.5% 80%', Popup::focus('12.5-80'));
        $this->assertSame('100% 0%', Popup::focus('250-0-2'));

        foreach ([null, '', 'centre', '30;color:red-20-1', '-10-20-1', ['30', '20'], '30-20px'] as $value) {
            $this->assertNull(Popup::focus($value), json_encode($value));
        }
    }

    // Une entrée écrite à la main (ou un blueprint modifié) ne peut rien glisser dans la page.
    public function test_les_valeurs_inattendues_sont_remplacees_ou_ramenees_dans_leurs_bornes(): void
    {
        $popup = Popup::fromEntry($this->makePopup([
            'format' => 'popover',
            'background_color' => 'red;position:fixed',
            'text_color' => '#ABC',
            'overlay_color' => 'url(javascript:alert(1))',
            'overlay_opacity' => 250,
            'overlay_blur' => -4,
            'size' => 'custom',
            'width' => 99999,
            'css_class' => 'promo "><script> ma-classe 2bad',
            'animation' => 'spin',
        ]));

        $this->assertSame('modal', $popup->format());
        $this->assertSame(Popup::MAX_WIDTH, $popup->width());
        $this->assertStringContainsString('--pp-bg:#ffffff;', $popup->style());
        $this->assertStringContainsString('--pp-text:#abc;', $popup->style());
        $this->assertStringContainsString('--pp-overlay:rgb(0 0 0 / 1);', $popup->style());
        $this->assertStringContainsString('--pp-blur:0px', $popup->style());
        $this->assertStringContainsString('pp--anim-fade', $popup->classes());
        $this->assertStringEndsWith(' promo ma-classe', $popup->classes());
    }

    public function test_fenetre_modale_ou_flottante(): void
    {
        $floating = Popup::fromEntry($this->makePopup(['overlay' => false], 'flottante'));
        $this->assertFalse($floating->isModal(), 'Sans voile, la page reste utilisable');
        $this->assertFalse($floating->closesOnOverlay());
        $this->assertStringContainsString('pp--floating', $floating->classes());

        $fullscreen = Popup::fromEntry($this->makePopup(['overlay' => false, 'format' => 'fullscreen'], 'plein-ecran'));
        $this->assertTrue($fullscreen->isModal(), 'Le plein écran couvre tout : toujours modal');
        $this->assertNull($fullscreen->width());
        $this->assertStringContainsString('pp--radius-none', $fullscreen->classes());

        $sticky = Popup::fromEntry($this->makePopup(['close_on_overlay' => false], 'collante'));
        $this->assertTrue($sticky->isModal());
        $this->assertFalse($sticky->closesOnOverlay());
    }

    public function test_formats_coin_et_barre(): void
    {
        $corner = Popup::fromEntry($this->makePopup(['format' => 'corner', 'corner_position' => 'top_left', 'size' => 'small'], 'coin'));
        $this->assertSame(300, $corner->width());
        $this->assertStringContainsString('pp--corner pp--align-left', $corner->classes());
        $this->assertStringContainsString('pp--top-left', $corner->classes());

        $bar = Popup::fromEntry($this->makePopup(['format' => 'bar', 'bar_position' => 'top'], 'barre'));
        $this->assertNull($bar->width());
        $this->assertStringContainsString('pp--bar-top', $bar->classes());
        $this->assertStringContainsString('pp--radius-none', $bar->classes());
    }

    public function test_angles_droits_ou_arrondis(): void
    {
        $this->assertStringContainsString('pp--radius-none', Popup::fromEntry($this->makePopup(['corners' => 'square'], 'carree'))->classes());
        $this->assertStringContainsString('pp--radius-large', Popup::fromEntry($this->makePopup(['corners' => 'rounded', 'radius' => 'large'], 'ronde'))->classes());
    }

    public function test_les_boutons(): void
    {
        Collection::make('pages')->routes('/{slug}')->save();
        $page = Entry::make()->collection('pages')->slug('a-propos')->data(['title' => 'À propos']);
        $page->save();

        $popup = Popup::fromEntry($this->makePopup(['buttons' => [
            ['label' => 'En savoir plus', 'action' => 'link', 'url' => 'entry::'.$page->id(), 'style' => 'primary'],
            ['label' => 'Plus tard', 'action' => 'close', 'style' => 'secondary'],
        ]]));

        $this->assertSame([
            ['label' => 'En savoir plus', 'url' => '/a-propos', 'close' => false, 'new_tab' => false, 'style' => 'primary', 'colors' => null],
            ['label' => 'Plus tard', 'url' => null, 'close' => true, 'new_tab' => false, 'style' => 'secondary', 'colors' => null],
        ], $popup->buttons());
    }

    public function test_un_bouton_sans_texte_ou_sans_adresse_sure_n_est_pas_affiche(): void
    {
        $popup = Popup::fromEntry($this->makePopup(['buttons' => [
            ['label' => '', 'action' => 'close'],
            ['label' => 'Piège', 'action' => 'link', 'url' => 'javascript:alert(1)'],
            ['label' => 'Vide', 'action' => 'link', 'url' => null],
            ['label' => 'Boutique', 'action' => 'link', 'url' => 'https://exemple.lu/boutique', 'new_tab' => true, 'style' => 'inconnu'],
        ]]));

        $this->assertSame([
            ['label' => 'Boutique', 'url' => 'https://exemple.lu/boutique', 'close' => false, 'new_tab' => true, 'style' => 'primary', 'colors' => null],
        ], $popup->buttons());
    }

    public function test_bouton_personnalise_a_ses_propres_couleurs(): void
    {
        $popup = Popup::fromEntry($this->makePopup(['buttons' => [
            ['label' => 'J\'en profite', 'action' => 'link', 'url' => '/offre', 'style' => 'custom', 'custom_background' => '#C0392B', 'custom_text_color' => '#ffffff'],
            ['label' => 'Non merci', 'action' => 'close', 'style' => 'custom', 'custom_background' => '#f5f1ea', 'custom_text_color' => '#1a1a1a'],
        ]]));

        $this->assertSame([
            ['label' => 'J\'en profite', 'url' => '/offre', 'close' => false, 'new_tab' => false, 'style' => 'custom', 'colors' => ['background' => '#c0392b', 'text' => '#ffffff']],
            ['label' => 'Non merci', 'url' => null, 'close' => true, 'new_tab' => false, 'style' => 'custom', 'colors' => ['background' => '#f5f1ea', 'text' => '#1a1a1a']],
        ], $popup->buttons());
    }

    public function test_bouton_personnalise_couleurs_illisibles_remplacees(): void
    {
        $popup = Popup::fromEntry($this->makePopup(['buttons' => [
            ['label' => 'Piège', 'action' => 'close', 'style' => 'custom', 'custom_background' => 'red;position:fixed', 'custom_text_color' => '"><script>'],
            ['label' => 'Sans couleurs', 'action' => 'close', 'style' => 'custom'],
        ]]));

        $default = ['background' => '#1a1a1a', 'text' => '#ffffff'];

        $this->assertSame([$default, $default], array_column($popup->buttons(), 'colors'));
    }

    public function test_adresses_acceptees_pour_un_bouton(): void
    {
        foreach (['/contact', '#inscription', '?ref=popup', 'https://exemple.lu', 'mailto:info@exemple.lu', 'tel:+352123456', '//cdn.exemple.lu/x'] as $url) {
            $this->assertSame($url, Popup::safeUrl($url));
        }

        foreach (['javascript:alert(1)', 'JaVaScRiPt:alert(1)', "java\tscript:alert(1)", 'data:text/html,<b>x</b>', 'vbscript:x', ''] as $url) {
            $this->assertNull(Popup::safeUrl($url), $url);
        }
    }

    public function test_le_texte_est_le_html_de_bard_echappe(): void
    {
        $popup = Popup::fromEntry($this->makePopup([
            'description' => [
                ['type' => 'paragraph', 'content' => [
                    ['type' => 'text', 'text' => 'Inscrivez-vous '],
                    ['type' => 'text', 'text' => 'maintenant', 'marks' => [['type' => 'bold']]],
                    ['type' => 'text', 'text' => ' <script>alert(1)</script>'],
                ]],
            ],
        ]));

        $this->assertSame(
            '<p>Inscrivez-vous <strong>maintenant</strong> &lt;script&gt;alert(1)&lt;/script&gt;</p>',
            $popup->description(),
        );
        $this->assertSame('', $popup->footnote());
    }

    public function test_image_reduite_par_glide_sans_l_agrandir(): void
    {
        $this->mediaContainer();
        $this->upload(UploadedFile::fake()->image('tasse.jpg', 1300, 900), ['alt' => 'Une tasse de café']);

        $media = Popup::fromEntry($this->makePopup(['media_type' => 'image', 'image' => 'tasse.jpg']))->media();

        $this->assertSame('image', $media['type']);
        $this->assertSame('Une tasse de café', $media['alt']);
        $this->assertSame([1300, 900], [$media['width'], $media['height']]);
        $this->assertSame(3, substr_count($media['srcset'], 'w, ') + 1, 'Versions 480, 800 et 1200 px seulement');
        $this->assertStringContainsString('w=480', $media['srcset']);
        $this->assertStringContainsString('w=1200', $media['srcset']);
        $this->assertStringNotContainsString('w=1600', $media['srcset']);
        $this->assertStringContainsString('fit=max', $media['src']);
        $this->assertSame('(max-width: 560px) 100vw, 560px', $media['sizes']);
    }

    public function test_image_svg_servie_telle_quelle_et_image_sans_texte_alternatif(): void
    {
        $this->mediaContainer();
        $this->upload(UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="40" height="20"></svg>'));

        $media = Popup::fromEntry($this->makePopup(['media_type' => 'image', 'image' => 'logo.svg']))->media();

        $this->assertSame('/medias/logo.svg', $media['src']);
        $this->assertNull($media['srcset']);
        $this->assertSame('', $media['alt'], 'Sans texte alternatif, l\'image est décorative');
    }

    public function test_image_disparue_ou_type_de_media_aucun(): void
    {
        $this->mediaContainer();

        $this->assertNull(Popup::fromEntry($this->makePopup(['media_type' => 'image', 'image' => 'absente.jpg'], 'absente'))->media());

        $this->upload(UploadedFile::fake()->image('tasse.jpg', 600, 400));
        $popup = Popup::fromEntry($this->makePopup(['media_type' => 'none', 'image' => 'tasse.jpg', 'media_position' => 'left'], 'aucun'));

        $this->assertNull($popup->media());
        $this->assertStringNotContainsString('pp--media', $popup->classes());
    }

    public function test_video_du_site(): void
    {
        $this->mediaContainer();
        $this->upload(UploadedFile::fake()->create('clip.mp4', 20, 'video/mp4'));
        $this->upload(UploadedFile::fake()->image('affiche.jpg', 1600, 900));

        $popup = Popup::fromEntry($this->makePopup([
            'media_type' => 'video',
            'video_source' => 'file',
            'video_file' => 'clip.mp4',
            'video_poster' => 'affiche.jpg',
            'video_autoplay' => true,
            'media_position' => 'background',
        ]));

        $media = $popup->media();

        $this->assertSame('video', $media['type']);
        $this->assertSame('/medias/clip.mp4', $media['src']);
        $this->assertSame('video/mp4', $media['mime']);
        $this->assertTrue($media['autoplay']);
        $this->assertStringContainsString('w=1200', $media['poster'], 'Affiche réduite à 1200 px');
        $this->assertStringContainsString('pp--media-background', $popup->classes());
    }

    public function test_video_youtube_jamais_en_fond(): void
    {
        $popup = Popup::fromEntry($this->makePopup([
            'media_type' => 'video',
            'video_source' => 'embed',
            'video_url' => 'https://youtu.be/dQw4w9WgXcQ',
            'media_position' => 'background',
        ]));

        $this->assertSame('embed', $popup->media()['type']);
        $this->assertSame('YouTube', $popup->media()['provider_name']);
        $this->assertNull($popup->media()['poster']);
        $this->assertSame('top', $popup->mediaPosition());
        $this->assertStringContainsString('pp--media-top', $popup->classes());
    }

    public function test_config_pour_le_navigateur(): void
    {
        $entry = $this->makePopup(['overlay' => false, 'animation' => 'slide', 'triggers' => ['delay']]);

        $this->assertEquals([
            'id' => $entry->id(),
            'slug' => 'essai',
            'version' => 1,
            'modal' => false,
            'closeOnOverlay' => false,
            'animation' => 'slide',
            'auto' => true,
            'triggers' => (object) ['delay' => 3],
            'start' => null,
            'end' => null,
            'devices' => 'all',
            'visitors' => 'all',
            'minPages' => 1,
            'param' => null,
            'afterClose' => 'days',
            'closeDays' => 7,
            'afterAction' => 'never',
            'actionDays' => 30,
            'maxViews' => 0,
        ], Popup::fromEntry($entry)->toConfig());
    }

    // Onglet « Fréquence » : appliqué par popups.js, à l'ouverture automatique seulement.
    public function test_frequence_reglee(): void
    {
        $config = Popup::fromEntry($this->makePopup([
            'after_close' => 'next_visit',
            'after_action' => 'days',
            'action_days' => 90,
            'max_views' => 3,
        ]))->toConfig();

        $this->assertSame('next_visit', $config['afterClose']);
        $this->assertSame(7, $config['closeDays'], 'Champ caché par la condition : valeur par défaut');
        $this->assertSame('days', $config['afterAction']);
        $this->assertSame(90, $config['actionDays']);
        $this->assertSame(3, $config['maxViews']);
    }

    public function test_frequence_valeurs_inattendues(): void
    {
        $config = Popup::fromEntry($this->makePopup([
            'after_close' => 'sometimes',
            'close_days' => 0,
            'after_action' => ['never'],
            'action_days' => 99999,
            'max_views' => -2,
        ]))->toConfig();

        $this->assertSame('days', $config['afterClose']);
        $this->assertSame(1, $config['closeDays']);
        $this->assertSame('never', $config['afterAction']);
        $this->assertSame(3650, $config['actionDays']);
        $this->assertSame(0, $config['maxViews']);
    }

    // « Réafficher à tout le monde » : la nouvelle version part dans la config, le navigateur
    // oublie alors ce que le visiteur avait fait de la précédente.
    public function test_reafficher_a_tout_le_monde_change_la_version_envoyee(): void
    {
        $entry = $this->makePopup();
        $this->assertSame(1, Popup::fromEntry($entry)->toConfig()['version']);

        $entry->set('reset_seen', true)->save();

        $this->assertSame(2, Popup::fromEntry($entry)->toConfig()['version']);
    }

    // Formulaire de création du CP : « après un délai » coché d'avance, 3 s.
    public function test_nouvelle_popup_du_cp_apres_3_secondes(): void
    {
        $values = $this->popupBlueprint()->fields()->preProcess()->process()->values();
        $entry = $this->makePopup($values->only(['triggers', 'delay_seconds'])->all());

        $this->assertSame(['delay' => 3], Popup::fromEntry($entry)->triggers());
    }

    // Tout décoché : la pop-up ne s'ouvre que par un bouton ou un lien du site.
    public function test_aucun_declencheur_coche_pas_d_ouverture_automatique(): void
    {
        $popup = Popup::fromEntry($this->makePopup(['triggers' => []]));

        $this->assertSame([], $popup->triggers());
        $this->assertFalse($popup->toConfig()['auto']);
        $this->assertEquals((object) [], $popup->toConfig()['triggers'], 'Objet vide en JSON, pas une liste');
    }

    // Vu en réel : Statamic n'écrit pas une liste vide dans le fichier. Relue, la pop-up n'a
    // donc plus de champ « triggers » : ce doit être « rien de coché », pas le réglage par défaut.
    public function test_tout_decoche_puis_enregistre_reste_sans_declencheur(): void
    {
        $entry = $this->makePopup(['triggers' => ['delay', 'scroll']]);

        $value = $this->popupBlueprint()->field('triggers')->setValue([])->process()->value();
        $entry->set('triggers', $value)->save();

        $this->assertArrayNotHasKey('triggers', $entry->fileData(), 'Comportement de Statamic');

        $relue = Entry::make()->collection('popups')->slug('relue')->data(collect($entry->fileData())->except('id')->all());
        $this->assertSame([], Popup::fromEntry($relue)->triggers());
    }

    // Vu en réel : une pop-up sans déclencheur se rouvrait dans le CP avec « Après un délai »
    // coché, et le moindre enregistrement la faisait s'ouvrir toute seule.
    public function test_le_formulaire_d_edition_montre_une_popup_sans_declencheur_telle_quelle(): void
    {
        $user = User::make()->email('redaction@example.com')->makeSuper();
        $user->save();
        $this->actingAs($user);

        $popup = $this->makePopup();
        $this->assertNull($popup->get('triggers'));
        $this->assertSame([], $this->formValues('/cp/collections/popups/entries/'.$popup->id())['triggers']);

        $other = $this->makePopup(['triggers' => ['scroll']], 'autre');
        $this->assertSame(['scroll'], $this->formValues('/cp/collections/popups/entries/'.$other->id())['triggers']);

        // Création : « Après un délai » proposé.
        $this->assertSame(['delay'], $this->formValues('/cp/collections/popups/entries/create/default')['triggers']);
    }

    /** Valeurs du formulaire d'une page du CP (données de la page Inertia). */
    private function formValues(string $url): array
    {
        $html = $this->get($url)->assertOk()->getContent();
        preg_match('/data-page="([^"]+)"/', $html, $m) || preg_match('#<script data-page="app" type="application/json">(.*?)</script>#s', $html, $m);

        return json_decode(html_entity_decode($m[1] ?? ''), true)['props']['values'] ?? [];
    }

    public function test_declencheurs_bornes_et_inconnus_ignores(): void
    {
        $popup = Popup::fromEntry($this->makePopup([
            'triggers' => ['inactivity', 'hover', 'scroll', 'exit', 'delay'],
            'delay_seconds' => -5,
            'scroll_percent' => 250,
            'inactivity_seconds' => 1,
        ]));

        // Toujours dans l'ordre du CP.
        $this->assertSame(['delay' => 0, 'scroll' => 100, 'exit' => true, 'inactivity' => 5], $popup->triggers());

        $popup = Popup::fromEntry($this->makePopup(['triggers' => ['scroll'], 'scroll_percent' => 0], 'peu'));
        $this->assertSame(['scroll' => 5], $popup->triggers());
    }

    public function test_conditions_du_visiteur_pour_le_navigateur(): void
    {
        $config = Popup::fromEntry($this->makePopup([
            'devices' => 'mobile',
            'visitors' => 'returning',
            'min_pages' => 3,
            'url_param' => ' ?utm_source=newsletter&utm_campaign=noel ',
        ]))->toConfig();

        $this->assertSame('mobile', $config['devices']);
        $this->assertSame('returning', $config['visitors']);
        $this->assertSame(3, $config['minPages']);
        $this->assertSame('utm_source=newsletter&utm_campaign=noel', $config['param']);

        $config = Popup::fromEntry($this->makePopup([
            'devices' => 'tablet',
            'visitors' => 'vip',
            'min_pages' => 500,
            'url_param' => str_repeat('a', 300),
        ], 'bornes'))->toConfig();

        $this->assertSame('all', $config['devices']);
        $this->assertSame('all', $config['visitors']);
        $this->assertSame(100, $config['minPages']);
        $this->assertSame(200, mb_strlen($config['param']));
    }

    // Hors de la page visée, la pop-up reste dans la page (bouton du site) mais ne s'ouvre pas seule.
    public function test_hors_des_pages_visees_pas_d_ouverture_automatique(): void
    {
        $config = Popup::fromEntry($this->makePopup(['triggers' => ['delay']]))->toConfig(targeted: false);

        $this->assertFalse($config['auto']);
        $this->assertEquals((object) ['delay' => 3], $config['triggers']);
    }

    public function test_periode_en_millisecondes_pour_le_navigateur(): void
    {
        $popup = Popup::fromEntry($this->makePopup([
            'starts_at' => '2030-01-15 08:30',
            'ends_at' => '2030-02-01 18:00',
        ]));

        $this->assertSame('2030-01-15 08:30', $popup->startsAt()->format('Y-m-d H:i'));
        $this->assertSame($popup->startsAt()->getTimestampMs(), $popup->toConfig()['start']);
        $this->assertSame($popup->endsAt()->getTimestampMs(), $popup->toConfig()['end']);
        $this->assertFalse($popup->hasEnded());
        $this->assertTrue($popup->hasEnded(now()->addYears(10)));
    }

    public function test_date_illisible_ignoree(): void
    {
        $popup = Popup::fromEntry($this->makePopup(['starts_at' => 'demain', 'ends_at' => ['x']]));

        $this->assertNull($popup->startsAt());
        $this->assertNull($popup->endsAt());
        $this->assertFalse($popup->hasEnded());
    }
}
