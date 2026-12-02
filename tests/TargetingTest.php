<?php

namespace Foorintodev\Popups\Tests;

use Foorintodev\Popups\Popup;
use Foorintodev\Popups\Targeting;
use PHPUnit\Framework\Attributes\DataProvider;
use Statamic\Contracts\Entries\Entry as EntryContract;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;

class TargetingTest extends TestCase
{
    private function popup(array $data): Popup
    {
        return Popup::fromEntry($this->makePopup($data));
    }

    private function page(string $slug, string $collection = 'pages'): EntryContract
    {
        $entry = Entry::make()->collection($collection)->slug($slug)->data(['title' => ucfirst($slug)]);
        $entry->save();

        return $entry;
    }

    /**
     * Pages en arbre, comme le squelette Statamic : accueil à la racine,
     * puis prestations > coupe > coupe-enfant, et contact.
     */
    private function tree(): array
    {
        Collection::make('pages')->routes('{parent_uri}/{slug}')->structureContents(['root' => true])->save();

        $pages = [];

        foreach (['accueil', 'prestations', 'coupe', 'coupe-enfant', 'contact'] as $slug) {
            $pages[$slug] = $this->page($slug);
        }

        Collection::findByHandle('pages')->structure()->in('default')->tree([
            ['entry' => $pages['accueil']->id()],
            ['entry' => $pages['prestations']->id(), 'children' => [
                ['entry' => $pages['coupe']->id(), 'children' => [
                    ['entry' => $pages['coupe-enfant']->id()],
                ]],
            ]],
            ['entry' => $pages['contact']->id()],
        ])->save();

        return $pages;
    }

    public function test_toutes_les_pages_par_defaut(): void
    {
        $popup = $this->popup([]);

        $this->assertSame('all', $popup->pagesMode());
        $this->assertTrue(Targeting::matches($popup, null, '/'));
        $this->assertTrue(Targeting::matches($popup, null, '/nimporte/ou'));
    }

    public function test_seulement_ou_sauf_les_pages_choisies(): void
    {
        $pages = $this->tree();
        $choix = ['pages' => [$pages['coupe']->id()]];

        $seulement = $this->popup(['pages_mode' => 'only'] + $choix);
        $this->assertTrue(Targeting::matches($seulement, $pages['coupe'], '/prestations/coupe'));
        $this->assertFalse(Targeting::matches($seulement, $pages['contact'], '/contact'));
        $this->assertFalse(Targeting::matches($seulement, $pages['coupe-enfant'], '/prestations/coupe/coupe-enfant'), 'Sous-page non demandée');
        $this->assertFalse(Targeting::matches($seulement, null, '/404'));

        $sauf = Popup::fromEntry($this->makePopup(['pages_mode' => 'except'] + $choix, 'sauf'));
        $this->assertFalse(Targeting::matches($sauf, $pages['coupe'], '/prestations/coupe'));
        $this->assertTrue(Targeting::matches($sauf, $pages['contact'], '/contact'));
        $this->assertTrue(Targeting::matches($sauf, null, '/404'));
    }

    public function test_avec_les_sous_pages(): void
    {
        $pages = $this->tree();
        $popup = $this->popup(['pages_mode' => 'only', 'pages' => [$pages['prestations']->id()], 'include_children' => true]);

        $this->assertTrue(Targeting::matches($popup, $pages['prestations'], '/prestations'));
        $this->assertTrue(Targeting::matches($popup, $pages['coupe'], '/prestations/coupe'));
        $this->assertTrue(Targeting::matches($popup, $pages['coupe-enfant'], '/prestations/coupe/coupe-enfant'));
        $this->assertFalse(Targeting::matches($popup, $pages['contact'], '/contact'));
        $this->assertFalse(Targeting::matches($popup, $pages['accueil'], '/'));
    }

    // L'accueil est le parent de toutes les pages dans l'arbre : « avec ses sous-pages » ne
    // doit pas viser tout le site (il y a « Toutes les pages » pour ça).
    public function test_l_accueil_avec_ses_sous_pages_ne_vise_que_l_accueil(): void
    {
        $pages = $this->tree();
        $popup = $this->popup(['pages_mode' => 'only', 'pages' => [$pages['accueil']->id()], 'include_children' => true]);

        $this->assertTrue(Targeting::matches($popup, $pages['accueil'], '/'));
        $this->assertFalse(Targeting::matches($popup, $pages['prestations'], '/prestations'));
        $this->assertFalse(Targeting::matches($popup, $pages['coupe'], '/prestations/coupe'));
    }

    public function test_collections_entieres(): void
    {
        Collection::make('pages')->routes('/{slug}')->save();
        Collection::make('actualites')->routes('/actualites/{slug}')->save();

        $page = $this->page('contact');
        $article = $this->page('soldes', 'actualites');

        $popup = $this->popup(['pages_mode' => 'only', 'target_collections' => ['actualites']]);

        $this->assertTrue(Targeting::matches($popup, $article, '/actualites/soldes'));
        $this->assertFalse(Targeting::matches($popup, $page, '/contact'));
    }

    public function test_adresses_avec_joker_sans_tenir_compte_des_majuscules(): void
    {
        $popup = $this->popup([
            'pages_mode' => 'only',
            // Comme le champ « list » du CP, et une saisie maladroite : domaine, barre finale, paramètres.
            'url_patterns' => ['/blog/*', 'https://exemple.lu/contact/?ref=menu', '  ', 'boutique'],
        ]);

        $this->assertTrue(Targeting::matches($popup, null, '/blog/mon-article'));
        $this->assertTrue(Targeting::matches($popup, null, '/Blog/2026/Noel/'));
        $this->assertTrue(Targeting::matches($popup, null, '/contact'));
        $this->assertTrue(Targeting::matches($popup, null, '/boutique'));
        $this->assertFalse(Targeting::matches($popup, null, '/blog'), '« /blog/* » ne vise que ce qui est dessous');
        $this->assertFalse(Targeting::matches($popup, null, '/contact/merci'));
        $this->assertFalse(Targeting::matches($popup, null, '/'));
    }

    // Une liste écrite à la main (une adresse par ligne) marche aussi.
    public function test_adresses_ecrites_en_texte(): void
    {
        $popup = $this->popup(['pages_mode' => 'except', 'url_patterns' => "/panier\n/commande/*"]);

        $this->assertFalse(Targeting::matches($popup, null, '/commande/paiement'));
        $this->assertTrue(Targeting::matches($popup, null, '/accueil'));
    }

    public static function adresses(): array
    {
        return [
            'racine' => ['/', '/'],
            'vide' => ['', '/'],
            'sans barre' => ['blog', '/blog'],
            'barres en trop' => ['/blog/', '/blog'],
            'adresse complète' => ['https://exemple.lu/blog/article?x=1#haut', '/blog/article'],
            'domaine seul' => ['https://exemple.lu', '/'],
            'paramètres' => ['/contact?ref=menu', '/contact'],
            'ancre' => ['/faq#livraison', '/faq'],
            'joker gardé' => ['/blog/*', '/blog/*'],
        ];
    }

    #[DataProvider('adresses')]
    public function test_adresse_normalisee(string $saisie, string $attendu): void
    {
        $this->assertSame($attendu, Targeting::path($saisie));
    }

    // En multisite, la page choisie est celle du site d'origine ; ses traductions sont visées aussi.
    public function test_multisite_les_traductions_de_la_page_choisie(): void
    {
        $this->twoSites();
        Collection::make('pages')->routes('/{slug}')->sites(['en', 'fr'])->save();

        $origine = $this->page('about');
        $traduction = $origine->makeLocalization('fr')->slug('a-propos');
        $traduction->save();
        $autre = $this->page('contact');

        $this->installPopups();

        foreach ([$origine->id(), $traduction->id()] as $choisie) {
            $popup = Popup::fromEntry($this->makePopup(['pages_mode' => 'only', 'pages' => [$choisie]], 'p'.md5($choisie), site: 'fr'));

            $this->assertTrue(Targeting::matches($popup, $traduction, '/fr/a-propos'));
            $this->assertTrue(Targeting::matches($popup, $origine, '/about'));
            $this->assertFalse(Targeting::matches($popup, $autre, '/contact'));
        }
    }

    public function test_page_supprimee_ou_valeurs_inattendues_sans_erreur(): void
    {
        Collection::make('pages')->routes('/{slug}')->save();
        $page = $this->page('contact');

        $popup = $this->popup([
            'pages_mode' => 'only',
            'pages' => ['id-qui-n-existe-plus', ['tableau'], null],
            'target_collections' => 'pas-une-liste',
            'url_patterns' => 42,
        ]);

        $this->assertFalse(Targeting::matches($popup, $page, '/contact'));
        $this->assertFalse(Targeting::matches($popup, $page, '/42'), 'Valeur illisible : ignorée');
    }
}
