<?php

namespace Foorintodev\Popups\Tests;

use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Facades\StaticCache;

class FlushStaticCacheTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['statamic.static_caching.strategy' => 'half']);
    }

    public function test_une_popup_enregistree_vide_le_cache(): void
    {
        $this->installPopups();
        StaticCache::spy();

        $this->makePopup(['heading' => 'Soldes']);

        StaticCache::shouldHaveReceived('flush')->atLeast()->once();
    }

    public function test_une_popup_supprimee_vide_le_cache(): void
    {
        $popup = $this->makePopup();
        StaticCache::spy();

        $popup->delete();

        StaticCache::shouldHaveReceived('flush')->atLeast()->once();
    }

    // L'ordre de la liste du CP est la priorité : le changer change les pages.
    public function test_un_nouvel_ordre_vide_le_cache(): void
    {
        $premiere = $this->makePopup([], 'premiere');
        $seconde = $this->makePopup([], 'seconde');
        StaticCache::spy();

        $tree = Collection::findByHandle('popups')->structure()->in('default');
        $tree->tree([['entry' => $seconde->id()], ['entry' => $premiere->id()]])->save();

        StaticCache::shouldHaveReceived('flush')->atLeast()->once();
    }

    public function test_les_autres_collections_ne_vident_rien(): void
    {
        $this->installPopups();
        Collection::make('pages')->routes('/{slug}')->save();
        StaticCache::spy();

        Entry::make()->collection('pages')->slug('contact')->data(['title' => 'Contact'])->save();

        StaticCache::shouldNotHaveReceived('flush');
    }

    public function test_option_coupee_ou_sans_cache_statique_rien_n_est_vide(): void
    {
        $this->installPopups();
        StaticCache::spy();

        config(['foorintodev-popups.flush_static_cache' => false]);
        $this->makePopup([], 'option-coupee');

        config(['foorintodev-popups.flush_static_cache' => true, 'statamic.static_caching.strategy' => null]);
        $this->makePopup([], 'sans-cache');

        StaticCache::shouldNotHaveReceived('flush');
    }

    public function test_listener_enregistre_une_seule_fois(): void
    {
        $listeners = collect(app('events')->getRawListeners()[\Statamic\Events\EntrySaved::class] ?? [])
            ->filter(fn ($listener) => $listener === \Foorintodev\Popups\Listeners\FlushStaticCache::class);

        $this->assertCount(1, $listeners);
    }
}
