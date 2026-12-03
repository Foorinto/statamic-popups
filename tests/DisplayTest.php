<?php

namespace Foorintodev\Popups\Tests;

use Foorintodev\Popups\Renderer;
use Foorintodev\Popups\ServiceProvider;
use Statamic\Facades\Antlers;
use Statamic\Facades\Cascade;
use Statamic\Facades\Site;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;

class DisplayTest extends TestCase
{
    private function render(string $template = '{{ popups }}', array $context = []): string
    {
        return (string) Antlers::parse($template, $context, true);
    }

    /** Config JSON écrite dans la page pour popups.js. */
    private function config(string $html): array
    {
        preg_match('#<script type="application/json" data-popups-config>(.*?)</script>#s', $html, $match);

        return json_decode($match[1] ?? 'null', true);
    }

    public function test_rien_sans_collection_ni_pop_up(): void
    {
        $this->assertSame('', trim($this->render()));

        $this->installPopups();
        $this->assertSame('', trim($this->render()), 'Ni CSS ni JS sur une page sans pop-up');
    }

    public function test_seules_les_pop_ups_publiees_sont_dans_la_page(): void
    {
        $this->makePopup(['heading' => 'En ligne'], 'en-ligne');
        $this->makePopup(['heading' => 'Brouillon'], 'brouillon', published: false);

        $html = $this->render();

        $this->assertStringContainsString('<template data-popup-template="en-ligne">', $html);
        $this->assertStringNotContainsString('brouillon', $html);
        $this->assertSame(['en-ligne'], array_column($this->config($html)['popups'], 'slug'));
    }

    public function test_la_fenetre_est_un_dialog_dans_un_template(): void
    {
        $this->makePopup([
            'heading' => 'Restez informé',
            'description' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Une lettre par mois.']]]],
            'footnote' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Pas de spam.']]]],
            'buttons' => [
                ['label' => 'Je m\'inscris', 'action' => 'link', 'url' => '/inscription', 'new_tab' => true],
                ['label' => 'Non merci', 'action' => 'close', 'style' => 'secondary'],
            ],
        ]);

        $html = $this->render();

        // Le contenu d'un <template> n'est pas affiché et ses images ne se chargent pas.
        $this->assertMatchesRegularExpression('#<template data-popup-template="essai">\s*<dialog id="pp-essai" class="pp pp--modal[^"]*" style="--pp-bg:\#ffffff;[^"]*" data-pp-id="essai"#', $html);
        $this->assertStringContainsString('aria-labelledby="pp-essai-title"', $html);
        $this->assertStringContainsString('aria-describedby="pp-essai-text"', $html);
        $this->assertStringContainsString('<h2 class="pp__title" id="pp-essai-title">Restez informé</h2>', $html);
        $this->assertStringContainsString('<div class="pp__text" id="pp-essai-text"><p>Une lettre par mois.</p></div>', $html);
        $this->assertStringContainsString('<div class="pp__note"><p>Pas de spam.</p></div>', $html);
        $this->assertStringContainsString('<button type="button" class="pp__close" data-pp-close aria-label="Close">', $html);
        $this->assertStringContainsString('<a class="pp-btn pp-btn--primary" href="/inscription" data-pp-action  target="_blank" rel="noopener" >Je m&#039;inscris<span class="pp-sr"> (opens in a new tab)</span></a>', $html);
        $this->assertStringContainsString('<button type="button" class="pp-btn pp-btn--secondary" data-pp-close>Non merci</button>', $html);
        $this->assertStringContainsString('</dialog>', $html);
    }

    public function test_croix_et_hauteur_de_l_image_dans_la_page(): void
    {
        $this->mediaContainer();
        $this->upload(\Illuminate\Http\UploadedFile::fake()->image('paysage.jpg', 1600, 900), ['alt' => 'Un paysage', 'focus' => '30-70-1']);

        $this->makePopup([
            'media_type' => 'image',
            'image' => 'paysage.jpg',
            'media_height' => 260,
            'close_style' => 'plain',
            'close_size' => 'large',
            'close_colors' => true,
            'close_color' => '#c0392b',
        ]);

        $html = $this->render();

        $this->assertMatchesRegularExpression('#<dialog id="pp-essai" class="[^"]*pp--close-plain pp--close-large[^"]*pp--media-top pp--media-height[^"]*" style="[^"]*--pp-close-color:\#c0392b;--pp-media-height:260px"#', $html);
        $this->assertMatchesRegularExpression('#<img [^>]*alt="Un paysage"[^>]* style="object-position:30% 70%"#', $html);
    }

    public function test_bouton_personnalise_dans_la_page(): void
    {
        $this->makePopup(['buttons' => [
            ['label' => 'J\'en profite', 'action' => 'link', 'url' => '/offre', 'style' => 'custom', 'custom_background' => '#c0392b', 'custom_text_color' => '#ffffff'],
            ['label' => 'Plus tard', 'action' => 'close', 'style' => 'custom', 'custom_background' => '#f5f1ea', 'custom_text_color' => '#1a1a1a'],
        ]]);

        $html = $this->render();

        $this->assertStringContainsString('<a class="pp-btn pp-btn--custom" style="--pp-btn-bg:#c0392b;--pp-btn-text:#ffffff" href="/offre" data-pp-action >', $html);
        $this->assertStringContainsString('<button type="button" class="pp-btn pp-btn--custom" style="--pp-btn-bg:#f5f1ea;--pp-btn-text:#1a1a1a" data-pp-close>Plus tard</button>', $html);
    }

    public function test_sans_titre_la_fenetre_garde_un_nom_pour_les_lecteurs_d_ecran(): void
    {
        $this->makePopup(['title' => 'Nom interne à ne pas montrer']);

        $html = $this->render();

        $this->assertStringContainsString('aria-label="Site message"', $html);
        $this->assertStringNotContainsString('Nom interne', $html);
        $this->assertStringNotContainsString('aria-describedby', $html);
    }

    public function test_le_titre_est_echappe(): void
    {
        $this->makePopup(['heading' => '</template><script>alert(1)</script>']);

        $html = $this->render();

        $this->assertStringNotContainsString('<script>alert', $html);
        $this->assertStringContainsString('&lt;/template&gt;&lt;script&gt;', $html);
    }

    public function test_video_youtube_chargee_au_clic_seulement(): void
    {
        $this->makePopup(['heading' => 'Découvrez', 'media_type' => 'video', 'video_source' => 'embed', 'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ']);

        $html = $this->render();

        $this->assertStringNotContainsString('<iframe', $html);
        $this->assertStringContainsString('data-pp-embed="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay=1&amp;rel=0"', $html);
        $this->assertStringContainsString('data-pp-embed-title="Découvrez"', $html);
        // Le visiteur sait avant de cliquer à qui il s'adresse (le clic vaut accord pour cette vidéo).
        $this->assertStringContainsString('<p class="pp__notice" data-pp-neutral>Video hosted by YouTube: it only loads if you click. Your IP address is then sent to YouTube', $html);
        $this->assertStringContainsString('<a href="https://policies.google.com/privacy" target="_blank" rel="noopener">YouTube privacy policy<span class="pp-sr"> (opens in a new tab)</span></a>', $html);
    }

    public function test_video_vimeo_son_lien_de_confidentialite(): void
    {
        $this->makePopup(['media_type' => 'video', 'video_source' => 'embed', 'video_url' => 'https://vimeo.com/76979871'], 'vimeo');

        $html = $this->render();

        $this->assertStringContainsString('Video hosted by Vimeo', $html);
        $this->assertStringContainsString('<a href="https://vimeo.com/privacy" target="_blank" rel="noopener">Vimeo privacy policy', $html);
    }

    public function test_config_json_pour_le_navigateur(): void
    {
        $entry = $this->makePopup(['triggers' => ['delay']]);

        $config = $this->config($this->render());

        $this->assertSame('popups', $config['storageKey']);
        $this->assertSame('[data-cookie-consent]', $config['waitFor']);
        $this->assertSame('/!/csrf', $config['csrfUrl']);
        $this->assertSame([[
            'id' => $entry->id(),
            'slug' => 'essai',
            'version' => 1,
            'modal' => true,
            'closeOnOverlay' => true,
            'animation' => 'fade',
            'auto' => true,
            'triggers' => ['delay' => 3],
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
        ]], $config['popups']);

        // Sans déclencheur : un objet vide, que popups.js lit comme les autres.
        $this->makePopup([], 'manuelle');
        $this->assertStringContainsString('"slug":"manuelle","version":1,"modal":true,"closeOnOverlay":true,"animation":"fade","auto":false,"triggers":{}', $this->render());
    }

    // La période vaut pour toutes les ouvertures : une pop-up terminée n'est plus dans la page,
    // une pop-up à venir y est déjà (le navigateur attend son heure, même sur une page en cache).
    public function test_periode_terminee_hors_de_la_page_periode_a_venir_dedans(): void
    {
        $this->makePopup(['ends_at' => now()->subDay()->format('Y-m-d H:i')], 'terminee');
        $this->makePopup(['starts_at' => now()->addDay()->format('Y-m-d H:i')], 'a-venir');

        $html = $this->render();

        $this->assertStringNotContainsString('terminee', $html);
        $this->assertSame(['a-venir'], array_column($this->config($html)['popups'], 'slug'));
        $this->assertIsInt($this->config($html)['popups'][0]['start']);
    }

    // Le ciblage des pages lit l'entrée de la page affichée, fournie par la cascade.
    public function test_ciblage_selon_la_page_affichee(): void
    {
        Collection::make('pages')->routes('/{slug}')->save();
        $visee = tap(Entry::make()->collection('pages')->slug('visee')->data(['title' => 'Visée']))->save();
        $autre = tap(Entry::make()->collection('pages')->slug('autre')->data(['title' => 'Autre']))->save();

        $this->makePopup(['triggers' => ['delay'], 'pages_mode' => 'only', 'pages' => [$visee->id()]]);

        $auto = function ($page) {
            $cascade = Cascade::withSite(Site::default())->withContent($page)->hydrate()->toArray();
            $html = $this->render('{{ popups }}', $cascade);

            // Toujours dans la page : un bouton du site peut l'ouvrir partout.
            $this->assertStringContainsString('<template data-popup-template="essai">', $html);

            return $this->config($html)['popups'][0]['auto'];
        };

        $this->assertTrue($auto($visee));
        $this->assertFalse($auto($autre));
        $this->assertFalse($this->config($this->render())['popups'][0]['auto'], 'Page sans entrée');
    }

    // La première de la liste du CP a la priorité ; une pop-up jamais déplacée passe après.
    public function test_dans_l_ordre_de_la_liste_du_cp(): void
    {
        $abeille = $this->makePopup([], 'abeille');
        $castor = $this->makePopup([], 'castor');
        $zebre = $this->makePopup([], 'zebre');

        Collection::findByHandle('popups')->structure()->in('default')
            ->tree([['entry' => $zebre->id()], ['entry' => $castor->id()]])
            ->save();

        $this->assertSame(['zebre', 'castor', 'abeille'], array_column($this->config($this->render())['popups'], 'slug'));
    }

    public function test_css_et_js_de_l_addon_avec_empreinte(): void
    {
        $this->makePopup();

        $html = $this->render();

        $this->assertMatchesRegularExpression('#<link rel="stylesheet" href="/vendor/statamic-popups/popups\.css\?v=[0-9a-f]{8}">#', $html);
        $this->assertMatchesRegularExpression('#<script src="/vendor/statamic-popups/popups\.js\?v=[0-9a-f]{8}" defer></script>#', $html);

        $this->assertStringNotContainsString('popups.css', $this->render('{{ popups styles="false" }}'));
    }

    public function test_css_et_js_publiables(): void
    {
        $paths = ServiceProvider::pathsToPublish(ServiceProvider::class, 'statamic-popups');

        $this->assertNotEmpty($paths);
        $this->assertFileExists(Renderer::ASSETS_DIR.'/popups.css');
        $this->assertFileExists(Renderer::ASSETS_DIR.'/popups.js');

        foreach ($paths as $source => $target) {
            $this->assertStringEndsWith('public/vendor/statamic-popups', rtrim($target, '/'));
        }
    }

    // Comme pour cookie-consent : sur une vraie page, la cascade ajoute des variables qui
    // pourraient masquer la balise.
    public function test_la_balise_marche_avec_les_variables_d_une_vraie_page(): void
    {
        $this->makePopup(['heading' => 'Bonjour']);

        $cascade = Cascade::withSite(Site::default())->hydrate()->toArray();

        $this->assertStringContainsString('<template data-popup-template="essai">', $this->render('{{ popups }}', $cascade));
    }

    public function test_multisite_les_pop_ups_et_les_textes_du_site_courant(): void
    {
        $this->twoSites();
        $this->installPopups();
        $this->makePopup(['heading' => 'Bienvenue'], 'bienvenue', site: 'fr');

        Site::setCurrent('en');
        $this->assertSame('', trim($this->render()));

        Site::setCurrent('fr');
        $html = $this->render();
        $this->assertStringContainsString('Bienvenue', $html);
        $this->assertStringContainsString('aria-label="Fermer"', $html);
    }

    // Autre outil de consentement, ou aucun : le sélecteur se règle (vide = on n'attend rien).
    public function test_attente_du_bandeau_cookies_reglable(): void
    {
        $this->makePopup();

        config(['foorintodev-popups.wait_for' => '#axeptio_overlay, .cmp-banner']);
        $this->assertSame('#axeptio_overlay, .cmp-banner', $this->config($this->render())['waitFor']);

        config(['foorintodev-popups.wait_for' => null]);
        $this->assertSame('', $this->config($this->render())['waitFor']);

        // Le sélecteur ne peut pas sortir de la balise <script>.
        config(['foorintodev-popups.wait_for' => '</script><script>alert(1)</script>']);
        $html = $this->render();
        $this->assertStringNotContainsString('<script>alert', $html);
        $this->assertSame('</script><script>alert(1)</script>', $this->config($html)['waitFor']);
    }
}
