<?php

namespace Foorintodev\Popups\Tests;

use Foorintodev\Popups\Listeners\FlushStaticCache;
use Foorintodev\Popups\Tests\Fakes\WarmJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Statamic\Console\Commands\StaticWarmJob;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Facades\Site;
use Statamic\StaticCaching\Cacher;
use Statamic\StaticCaching\RecacheToken;
use Statamic\StaticCaching\StaticCacheManager;

/**
 * Avec la remise en cache en arrière-plan de Statamic (`background_recache`), une pop-up
 * enregistrée, supprimée ou déplacée ne vide plus le cache : chaque page en cache est remise en
 * cache et l'ancienne version reste servie en attendant. Cache « full » réel (fichiers dans un
 * dossier temporaire), file `sync`, remise en cache notée par Fakes\WarmJob (sans requête).
 * Stratégie posée avant le démarrage, comme sur un site (Statamic lit ses règles au démarrage).
 */
class RecacheStaticCacheTest extends TestCase
{
    private string $path;

    protected function defineEnvironment($app): void
    {
        $this->path = sys_get_temp_dir().'/popups-static-'.bin2hex(random_bytes(6));

        $app['config']->set([
            'statamic.static_caching.strategy' => 'full',
            'statamic.static_caching.strategies.full.path' => $this->path,
            'statamic.static_caching.background_recache' => true,
            'statamic.static_caching.warm_job' => WarmJob::class,
            'queue.default' => 'sync',
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        WarmJob::reset();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->path);
        WarmJob::reset();

        parent::tearDown();
    }

    /* ---------- Outils ---------- */

    /** Met des pages en cache, comme après la visite de chacune. */
    private function cache(string ...$urls): void
    {
        foreach ($urls as $url) {
            app(Cacher::class)->cachePage(Request::create($url), "<html>Ancienne version de {$url}</html>");
        }
    }

    /** Pages encore en cache pour un domaine : connues de Statamic ET fichier présent. */
    private function cached(string $domain = 'http://localhost'): array
    {
        $cacher = app(Cacher::class);

        return $cacher->getUrls($domain)->values()
            ->filter(fn ($path) => File::exists($cacher->getFilePath($domain.$path)))
            ->values()
            ->all();
    }

    /** Adresses remises en cache, sans le jeton. */
    private function warmed(): array
    {
        return array_map(fn ($uri) => RecacheToken::removeFromUrl($uri), WarmJob::$warmed);
    }

    /**
     * Sites du test. Le cache fichier, créé au démarrage, garde le site courant d'alors
     * (« default ») : il est recréé avec les nouveaux sites, comme sur un vrai site.
     */
    private function sites(array $sites): void
    {
        config(['statamic.system.multisite' => true, 'statamic.editions.pro' => true]);
        Site::setSites($sites);
        (fn () => $this->drivers = [])->call(app(StaticCacheManager::class));
    }

    /** Comme dans une requête du CP : ce qui suit la réponse part avec $this->app->terminate(). */
    private function inWebRequest(): void
    {
        (fn () => $this->isRunningInConsole = false)->call($this->app);
    }

    /**
     * Après $change, dans une requête web : rien avant la fin de la requête, puis chaque page
     * remise en cache une fois, et toutes encore en cache (ancienne version servie en attendant).
     */
    private function assertRecachedAfter(callable $change): void
    {
        $this->cache('http://localhost/', 'http://localhost/cours', 'http://localhost/contact');
        $this->inWebRequest();

        $change();

        $this->assertSame([], $this->warmed(), 'Rien ne part avant la fin de la requête');
        $this->assertSame(['/', '/cours', '/contact'], $this->cached());

        $this->app->terminate();

        $this->assertSame(['http://localhost/', 'http://localhost/cours', 'http://localhost/contact'], $this->warmed());
        $this->assertSame(['/', '/cours', '/contact'], $this->cached(), 'Pages gardées en attendant leur nouvelle version');
    }

    /* ---------- Les trois changements ---------- */

    public function test_une_popup_enregistree_remet_les_pages_en_cache_sans_les_vider(): void
    {
        $this->installPopups();

        $this->assertRecachedAfter(fn () => $this->makePopup(['heading' => 'Soldes']));
    }

    public function test_une_popup_supprimee_remet_les_pages_en_cache_sans_les_vider(): void
    {
        $popup = $this->makePopup();

        $this->assertRecachedAfter(fn () => $popup->delete());
    }

    // L'ordre de la liste du CP est la priorité : le changer change les pages.
    public function test_un_nouvel_ordre_remet_les_pages_en_cache_sans_les_vider(): void
    {
        $premiere = $this->makePopup([], 'premiere');
        $seconde = $this->makePopup([], 'seconde');

        $this->assertRecachedAfter(function () use ($premiere, $seconde) {
            Collection::findByHandle('popups')->structure()->in('default')
                ->tree([['entry' => $seconde->id()], ['entry' => $premiere->id()]])
                ->save();
        });
    }

    /* ---------- Quand et comment ---------- */

    // Une requête du CP peut donner plusieurs événements (pop-up + arbre, plusieurs pop-ups) :
    // une seule remise en cache, après la réponse.
    public function test_une_seule_remise_en_cache_par_requete(): void
    {
        $this->installPopups();
        $this->cache('http://localhost/', 'http://localhost/cours');
        $this->inWebRequest();

        $premiere = $this->makePopup([], 'premiere');
        $seconde = $this->makePopup([], 'seconde');
        Collection::findByHandle('popups')->structure()->in('default')
            ->tree([['entry' => $seconde->id()], ['entry' => $premiere->id()]])
            ->save();
        $seconde->delete();

        $this->assertTrue($this->app->bound(FlushStaticCache::SCHEDULED));

        $this->app->terminate();

        $this->assertSame(['http://localhost/', 'http://localhost/cours'], $this->warmed());
        $this->assertFalse($this->app->bound(FlushStaticCache::SCHEDULED));
    }

    // Import, tâche d'une file d'attente… : personne n'attend de réponse.
    public function test_en_ligne_de_commande_la_remise_en_cache_part_tout_de_suite(): void
    {
        $this->installPopups();
        $this->cache('http://localhost/', 'http://localhost/cours');

        $this->makePopup();

        $this->assertSame(['http://localhost/', 'http://localhost/cours'], array_values(array_unique($this->warmed())));
        $this->assertSame(['/', '/cours'], $this->cached());
    }

    // Sans tâche de remplacement : la vraie tâche de Statamic, avec le jeton, sur la file réglée.
    public function test_la_tache_de_statamic_part_avec_le_jeton_sur_la_file_reglee(): void
    {
        config([
            'statamic.static_caching.warm_job' => null,
            'statamic.static_caching.warm_queue_connection' => 'redis',
            'statamic.static_caching.warm_queue' => 'cache',
        ]);
        $this->installPopups();
        $this->cache('http://localhost/', 'http://localhost/cours');
        Queue::fake();

        $this->makePopup();

        $uris = [];
        Queue::assertPushed(StaticWarmJob::class, function (StaticWarmJob $job) use (&$uris) {
            $uris[] = (string) $job->request->getUri();

            return $job->connection === 'redis' && $job->queue === 'cache';
        });
        $this->assertSame(['http://localhost/', 'http://localhost/cours'], array_map(fn ($uri) => RecacheToken::removeFromUrl($uri), $uris));
        foreach ($uris as $uri) {
            $this->assertStringContainsString('__recache=', $uri);
        }
        $this->assertSame(['/', '/cours'], $this->cached());
    }

    // « /cours?page=2 » est remise en cache avec « /cours » (une seule fois) ; une variante
    // dont la page n'est pas en cache l'est seule.
    public function test_les_variantes_avec_parametres_sont_remises_en_cache_une_fois(): void
    {
        $this->installPopups();
        $this->cache('http://localhost/cours', 'http://localhost/cours?page=2', 'http://localhost/recherche?q=yoga');
        $this->inWebRequest();

        $this->makePopup();
        $this->app->terminate();

        $this->assertSame([
            'http://localhost/cours',
            'http://localhost/cours?page=2',
            'http://localhost/recherche?q=yoga',
        ], $this->warmed());
    }

    // Serveur injoignable, page en erreur… : jamais une page laissée à l'ancienne version.
    public function test_en_cas_d_echec_la_page_et_les_suivantes_sont_retirees_du_cache(): void
    {
        Exceptions::fake();
        $this->installPopups();
        $this->cache('http://localhost/', 'http://localhost/a-propos', 'http://localhost/cours', 'http://localhost/contact');
        WarmJob::$failOn = '/cours';
        $this->inWebRequest();

        $this->makePopup();
        $this->app->terminate();

        $this->assertSame(['http://localhost/', 'http://localhost/a-propos'], $this->warmed());
        $this->assertSame(['/', '/a-propos'], $this->cached());
        Exceptions::assertReported(RuntimeException::class);
        Exceptions::assertReportedCount(1);
    }

    /* ---------- Sites ---------- */

    // Plusieurs sites sur un même domaine : chaque page une fois ; un site sans pop-ups
    // (pas dans la collection) n'est pas touché.
    public function test_multisite_chaque_page_une_fois_et_seulement_les_sites_des_popups(): void
    {
        $this->sites([
            'en' => ['name' => 'English', 'url' => '/', 'locale' => 'en_GB'],
            'fr' => ['name' => 'Français', 'url' => '/fr/', 'locale' => 'fr_FR'],
            'de' => ['name' => 'Deutsch', 'url' => '/de/', 'locale' => 'de_DE'],
        ]);
        $this->installPopups()->sites(['en', 'fr'])->save();
        $this->cache(
            'http://localhost/', 'http://localhost/cours',
            'http://localhost/fr', 'http://localhost/fr/cours',
            'http://localhost/de', 'http://localhost/de/kurse',
        );
        $this->inWebRequest();

        $this->makePopup();
        $this->makePopup([], 'version-fr', true, 'fr');
        $this->app->terminate();

        $this->assertSame([
            'http://localhost/', 'http://localhost/cours',
            'http://localhost/fr', 'http://localhost/fr/cours',
        ], $this->warmed());
        $this->assertSame(['/', '/cours', '/fr', '/fr/cours', '/de', '/de/kurse'], $this->cached());
    }

    public function test_multisite_sur_plusieurs_domaines(): void
    {
        $this->sites([
            'lu' => ['name' => 'Luxembourg', 'url' => 'https://example.lu/', 'locale' => 'fr_LU'],
            'de' => ['name' => 'Deutschland', 'url' => 'https://example.de/', 'locale' => 'de_DE'],
        ]);
        $this->installPopups();
        $this->cache('https://example.lu/', 'https://example.lu/cours', 'https://example.de/kurse');
        $this->inWebRequest();

        $this->makePopup();
        $this->app->terminate();

        $this->assertSame(['https://example.lu/', 'https://example.lu/cours', 'https://example.de/kurse'], $this->warmed());
        $this->assertSame(['/', '/cours'], $this->cached('https://example.lu'));
        $this->assertSame(['/kurse'], $this->cached('https://example.de'));
    }

    /* ---------- Rien à remettre en cache ---------- */

    public function test_sans_remise_en_arriere_plan_le_cache_est_vide_comme_avant(): void
    {
        config(['statamic.static_caching.background_recache' => false]);
        $this->installPopups();
        $this->cache('http://localhost/', 'http://localhost/cours');

        $this->makePopup();

        $this->assertSame([], $this->warmed());
        $this->assertSame([], $this->cached());
    }

    public function test_option_coupee_le_cache_ne_bouge_pas(): void
    {
        config(['foorintodev-popups.flush_static_cache' => false]);
        $this->installPopups();
        $this->cache('http://localhost/', 'http://localhost/cours');
        $this->inWebRequest();

        $this->makePopup();
        $this->app->terminate();

        $this->assertSame([], $this->warmed());
        $this->assertSame(['/', '/cours'], $this->cached());
    }

    public function test_les_autres_collections_ne_remettent_rien_en_cache(): void
    {
        $this->installPopups();
        Collection::make('pages')->routes('/{slug}')->save();
        $this->cache('http://localhost/', 'http://localhost/cours');
        $this->inWebRequest();

        Entry::make()->collection('pages')->slug('contact')->data(['title' => 'Contact'])->save();
        $this->app->terminate();

        $this->assertSame([], $this->warmed());
        $this->assertSame(['/', '/cours'], $this->cached());
    }
}
