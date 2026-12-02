<?php

namespace Foorintodev\Popups\Tests;

use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Statamic\Facades\AssetContainer;
use Statamic\Facades\Blueprint;
use Statamic\Facades\Collection;
use Statamic\Facades\File;
use Statamic\Facades\User;

class BlueprintTest extends TestCase
{
    private const LANGUAGES = ['fr', 'en', 'de'];

    public function test_les_popups_ont_le_blueprint_de_l_addon_avec_ses_six_onglets(): void
    {
        $blueprint = $this->popupBlueprint();

        $this->assertSame(
            ['content', 'appearance', 'trigger', 'targeting', 'frequency', 'stats', 'sidebar'],
            $blueprint->tabs()->keys()->all()
        );

        // Colonne de droite nommée (onglet sur un écran étroit), champs de Statamic toujours là.
        $this->assertSame('Publishing', $blueprint->tabs()->get('sidebar')->display());
        $this->assertTrue($blueprint->hasFieldInTab('slug', 'sidebar'));
    }

    public function test_tous_les_reglages_demandes_sont_presents(): void
    {
        $blueprint = $this->popupBlueprint();

        $expected = [
            // Contenu
            'title', 'heading', 'description', 'media_type', 'image', 'video_source', 'video_file',
            'video_url', 'video_poster', 'video_autoplay', 'media_position', 'buttons', 'form_handle',
            'form_submit', 'form_success', 'footnote',
            // Apparence
            'format', 'corner_position', 'bar_position', 'size', 'width', 'padding', 'text_align',
            'background_color', 'text_color', 'button_color', 'button_text_color', 'overlay',
            'overlay_color', 'overlay_opacity', 'overlay_blur', 'corners', 'radius', 'shadow',
            'animation', 'close_on_overlay', 'css_class',
            // Déclenchement
            'triggers', 'delay_seconds', 'scroll_percent', 'inactivity_seconds',
            // Ciblage
            'pages_mode', 'pages', 'include_children', 'target_collections', 'url_patterns',
            'devices', 'visitors', 'min_pages', 'url_param', 'starts_at', 'ends_at',
            // Fréquence
            'after_close', 'close_days', 'after_action', 'action_days', 'max_views', 'reset_seen', 'version',
            // Statistiques
            'stats_report', 'reset_stats',
            // Statamic
            'slug',
        ];

        foreach ($expected as $handle) {
            $this->assertTrue($blueprint->hasField($handle), "Champ manquant : {$handle}");
        }
    }

    public function test_les_valeurs_par_defaut(): void
    {
        $fields = $this->popupBlueprint()->fields()->all();
        $default = fn ($handle) => $fields->get($handle)->defaultValue();

        $this->assertSame('modal', $default('format'));
        $this->assertSame('rounded', $default('corners'));
        $this->assertSame('#ffffff', $default('background_color'));
        $this->assertSame('#000000', $default('overlay_color'));
        $this->assertSame(60, $default('overlay_opacity'));
        $this->assertSame(['delay'], $default('triggers'));
        $this->assertSame('all', $default('pages_mode'));
        $this->assertSame('days', $default('after_close'));
        $this->assertSame(7, $default('close_days'));
        $this->assertSame('never', $default('after_action'));
        $this->assertSame(1, $default('version'));
    }

    public function test_les_libelles_suivent_la_langue_de_l_utilisateur_du_cp(): void
    {
        $this->installPopups();

        $labels = [
            'fr' => ['Titre', 'Angles', 'Arrondis', 'Fréquence'],
            'en' => ['Title', 'Corners', 'Rounded', 'Frequency'],
            'de' => ['Titel', 'Ecken', 'Abgerundet', 'Häufigkeit'],
        ];

        // Une requête du CP = une langue ; Statamic garde le blueprint en mémoire pendant la
        // requête, d'où un blueprint construit à neuf pour chaque langue.
        foreach ($labels as $lang => [$heading, $corners, $rounded, $tab]) {
            app()->setLocale($lang);
            $blueprint = Blueprint::make('popup')->setContents(\Foorintodev\Popups\PopupBlueprint::contents());

            $this->assertSame($heading, $blueprint->field('heading')->display());
            $this->assertSame($corners, $blueprint->field('corners')->display());
            $this->assertSame($rounded, $blueprint->field('corners')->get('options')['rounded']);
            $this->assertSame($tab, $blueprint->tabs()->get('frequency')->display());
        }
    }

    public function test_la_collection_prend_les_libelles_de_la_langue_en_cours(): void
    {
        app()->setLocale('de');

        $this->assertSame('Titel', $this->popupBlueprint()->field('heading')->display());
    }

    // Une clé absente d'un fichier de langue ressortirait telle quelle (« statamic-popups::… »).
    public function test_aucun_libelle_ne_manque_dans_les_trois_langues(): void
    {
        $this->installPopups();

        foreach (self::LANGUAGES as $lang) {
            app()->setLocale($lang);

            $missing = collect(\Illuminate\Support\Arr::dot(\Foorintodev\Popups\PopupBlueprint::contents()))
                ->filter(fn ($value) => is_string($value) && str_contains($value, 'statamic-popups::'));

            $this->assertSame([], $missing->all(), "Textes manquants en {$lang}");
        }
    }

    public function test_les_autres_collections_ne_sont_pas_touchees(): void
    {
        $this->installPopups();
        Collection::make('pages')->routes('{slug}')->save();

        $this->assertFalse(Collection::findByHandle('pages')->entryBlueprint()->hasField('heading'));
    }

    public function test_un_blueprint_du_site_reste_prioritaire(): void
    {
        $directory = __DIR__.'/__fixtures__/dev-null/blueprints';
        Blueprint::setDirectory($directory);
        File::put("{$directory}/collections/popups/popup.yaml", "title: Ma pop-up\ntabs:\n  main:\n    sections:\n      -\n        fields:\n          -\n            handle: accroche\n            field:\n              type: text\n");

        $blueprint = $this->popupBlueprint();

        $this->assertTrue($blueprint->hasField('accroche'));
        $this->assertFalse($blueprint->hasField('heading'));
    }

    public function test_un_texte_illisible_sur_son_fond_est_refuse(): void
    {
        app()->setLocale('fr');

        $errors = $this->validationErrors(['text_color' => '#cccccc', 'background_color' => '#ffffff']);

        $this->assertArrayHasKey('text_color', $errors);
        $this->assertStringContainsString('contraste 1,6:1', $errors['text_color'][0]);
        $this->assertStringContainsString('4,5:1', $errors['text_color'][0]);
    }

    public function test_le_texte_des_boutons_est_controle_aussi(): void
    {
        $errors = $this->validationErrors(['button_color' => '#ffd400', 'button_text_color' => '#ffffff']);

        $this->assertArrayHasKey('button_text_color', $errors);
        $this->assertArrayNotHasKey('text_color', $errors);
    }

    public function test_des_couleurs_lisibles_passent(): void
    {
        $errors = $this->validationErrors([
            'background_color' => '#1a1a1a',
            'text_color' => '#ffffff',
            'button_color' => '#ffd400',
            'button_text_color' => '#1a1a1a',
        ]);

        $this->assertSame([], $errors);
    }

    public function test_la_classe_css_n_accepte_que_des_noms_de_classes(): void
    {
        $this->assertSame([], $this->validationErrors(['css_class' => 'promo promo--ete']));
        $this->assertArrayHasKey('css_class', $this->validationErrors(['css_class' => '"><script>alert(1)</script>']));
    }

    public function test_la_page_de_creation_du_cp_s_affiche(): void
    {
        Storage::fake('test');
        AssetContainer::make('medias')->disk('test')->save();

        $page = $this->createPage();

        $this->assertStringContainsString('"handle":"corners"', $page);
        $this->assertStringContainsString('"handle":"triggers"', $page);
        $this->assertStringContainsString('"container":"medias"', $page);
    }

    // Vu en écrivant les tests : sans container, un champ « assets » fait planter le formulaire (500).
    public function test_sans_dossier_de_medias_le_formulaire_s_affiche_avec_une_explication(): void
    {
        $page = $this->createPage();

        $this->assertStringContainsString('"handle":"image"', $page);
        $this->assertStringContainsString('Aucun dossier de médias', $page);
    }

    public function test_un_container_configure_mais_absent_est_ignore(): void
    {
        config(['foorintodev-popups.asset_container' => 'nexiste_pas']);
        Storage::fake('test');
        AssetContainer::make('medias')->disk('test')->save();

        $this->assertSame('medias', $this->popupBlueprint()->field('image')->get('container'));
    }

    /** Page « Créer une pop-up » du CP, en français, vue par un super utilisateur : données Inertia en JSON. */
    private function createPage(): string
    {
        $this->withoutVite();
        $this->installPopups();
        app()->setLocale('fr');

        $user = User::make()->email('essai@example.com')->makeSuper();
        $user->save();

        $response = $this->actingAs($user)->get('/cp/collections/popups/entries/create/default');

        $response->assertOk();

        $html = $response->getContent();
        preg_match('/data-page="([^"]+)"/', $html, $m) || preg_match('#<script data-page="app" type="application/json">(.*?)</script>#s', $html, $m);

        return json_encode(json_decode(html_entity_decode($m[1] ?? ''), true), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** Erreurs de validation du blueprint pour ces valeurs (avec un nom, seul champ obligatoire). */
    private function validationErrors(array $values): array
    {
        $fields = $this->popupBlueprint()->fields()->addValues(['title' => 'Essai'] + $values);

        try {
            $fields->validator()->validate();
        } catch (ValidationException $e) {
            return $e->errors();
        }

        return [];
    }
}
