<?php

namespace Foorintodev\Popups\Tests;

use Statamic\Facades\Collection;

class InstallCommandTest extends TestCase
{
    public function test_cree_la_collection_des_popups(): void
    {
        $collection = $this->installPopups();

        $this->assertNotNull($collection);
        $this->assertSame('popups', $collection->handle());
        $this->assertSame('Popups', $collection->title()); // langue du site par défaut des tests : en
        $this->assertTrue($collection->entryBlueprint()->hasField('heading'));
    }

    // Seulement l'adresse technique de l'aperçu (PreviewTest), pas de page publique.
    public function test_la_collection_n_a_que_l_adresse_de_l_apercu(): void
    {
        $collection = $this->installPopups();

        $this->assertSame(['/statamic-popups-preview/{id}'], array_values($collection->routes()->filter()->all()));
    }

    public function test_l_ordre_de_la_liste_fait_la_priorite(): void
    {
        $collection = $this->installPopups();

        $this->assertTrue($collection->orderable());
        $this->assertSame(1, $collection->structure()->maxDepth());
    }

    public function test_une_nouvelle_popup_est_un_brouillon(): void
    {
        $this->assertFalse($this->installPopups()->defaultPublishState());
    }

    public function test_le_titre_suit_la_langue_du_site(): void
    {
        config(['statamic.sites.sites.default.locale' => 'fr_FR']);
        \Statamic\Facades\Site::setSites(['default' => ['name' => 'Site', 'url' => '/', 'locale' => 'fr_FR']]);

        $this->assertSame('Pop-ups', $this->installPopups()->title());
    }

    public function test_ne_touche_pas_a_une_collection_existante(): void
    {
        Collection::make('popups')->title('Mes fenêtres')->save();

        $this->artisan('popups:install')
            ->expectsOutputToContain('existe déjà')
            ->assertSuccessful();

        $this->assertSame('Mes fenêtres', Collection::findByHandle('popups')->title());
    }

    public function test_en_multisite_la_collection_est_dans_tous_les_sites(): void
    {
        $this->twoSites();

        $this->assertSame(['en', 'fr'], $this->installPopups()->sites()->all());
    }

    public function test_le_handle_de_la_collection_se_regle_en_config(): void
    {
        config(['foorintodev-popups.collection' => 'fenetres']);

        $collection = $this->installPopups();

        $this->assertSame('fenetres', $collection->handle());
        $this->assertTrue($collection->entryBlueprint()->hasField('heading'));
    }
}
