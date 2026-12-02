<?php

namespace Foorintodev\Popups\Tests;

use Foorintodev\Popups\Stats\Report;
use Foorintodev\Popups\Stats\Stats;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use Statamic\Facades\Antlers;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Facades\User;
use Statamic\Widgets\Loader;

// Statistiques : compteurs anonymes, envoi par popups.js, onglet du CP, widget.
class StatsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        File::deleteDirectory(Stats::directory());
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(Stats::directory());
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function send(array $data)
    {
        // Ce qu'envoie popups.js : formulaire encodé, sans cookie.
        return $this->post('/!/statamic-popups/stats', $data);
    }

    private function admin(): \Statamic\Contracts\Auth\User
    {
        $user = User::make()->email('redaction@example.com')->makeSuper();
        $user->save();

        return $user;
    }

    public function test_compteurs_par_jour_et_par_periode(): void
    {
        Carbon::setTestNow('2026-12-02 10:00:00');

        Stats::record('abc', 'open', Carbon::parse('2026-12-02'));
        Stats::record('abc', 'open', Carbon::parse('2026-12-02'));
        Stats::record('abc', 'action', Carbon::parse('2026-12-02'));
        Stats::record('abc', 'open', Carbon::parse('2026-11-26')); // il y a 6 jours : dans les 7
        Stats::record('abc', 'close', Carbon::parse('2026-11-25')); // il y a 7 jours : hors des 7
        Stats::record('abc', 'form', Carbon::parse('2026-09-01'));

        $summary = Stats::summary('abc', [7, 30, 120]);

        $this->assertSame('2026-12-02', $summary['since']); // premier enregistrement
        $this->assertSame(['open' => 3, 'close' => 0, 'action' => 1, 'form' => 0], $summary['periods'][7]);
        $this->assertSame(['open' => 3, 'close' => 1, 'action' => 1, 'form' => 0], $summary['periods'][30]);
        $this->assertSame(['open' => 3, 'close' => 1, 'action' => 1, 'form' => 1], $summary['periods'][120]);
        $this->assertSame(['open' => 3, 'close' => 1, 'action' => 1, 'form' => 1], $summary['total']);

        // Une autre pop-up a ses propres compteurs.
        $this->assertSame(0, array_sum(Stats::summary('autre')['total']));
    }

    public function test_rien_d_autre_que_des_nombres_dans_le_fichier(): void
    {
        Stats::record('abc', 'open', Carbon::parse('2026-12-02'));

        $this->assertSame(
            ['since' => '2026-12-02', 'total' => [1, 0, 0, 0], 'days' => ['2026-12-02' => [1, 0, 0, 0]]],
            json_decode(File::get(Stats::path('abc')), true)
        );
    }

    public function test_les_vieux_jours_sont_oublies_mais_le_total_reste(): void
    {
        Stats::record('abc', 'open', Carbon::parse('2025-01-01'));
        Stats::record('abc', 'open', Carbon::parse('2026-12-02'));

        $data = Stats::read('abc');

        $this->assertSame(['2026-12-02'], array_keys($data['days']));
        $this->assertSame([2, 0, 0, 0], $data['total']);
    }

    public function test_evenement_ou_identifiant_inattendu_ignore(): void
    {
        Stats::record('abc', 'clic');
        Stats::record('../../etc', 'open');
        Stats::record(str_repeat('a', 65), 'open');

        $this->assertDirectoryDoesNotExist(Stats::directory());
    }

    public function test_fichier_abime(): void
    {
        File::ensureDirectoryExists(Stats::directory());
        File::put(Stats::path('abc'), '{"total": "beaucoup", "days": {"2026-12-02": [-4, "x"]}}');

        Stats::record('abc', 'open', Carbon::parse('2026-12-02'));

        $this->assertSame([1, 0, 0, 0], Stats::read('abc')['total']);
        $this->assertSame([1, 0, 0, 0], Stats::read('abc')['days']['2026-12-02']);
    }

    public function test_envoi_de_popups_js(): void
    {
        $popup = $this->makePopup();

        foreach (['open', 'open', 'close', 'action', 'form'] as $event) {
            $response = $this->send(['id' => $popup->id(), 'event' => $event]);
            $response->assertNoContent();
            // Sans session : aucun cookie en réponse.
            $this->assertSame([], $response->headers->getCookies());
        }

        $this->assertSame(['open' => 2, 'close' => 1, 'action' => 1, 'form' => 1], Stats::summary($popup->id())['total']);
    }

    public function test_envois_refuses_sans_rien_dire(): void
    {
        $popup = $this->makePopup();
        Collection::make('pages')->save();
        $page = Entry::make()->collection('pages')->slug('accueil');
        $page->save();

        $this->send(['id' => $popup->id(), 'event' => 'clic'])->assertNoContent();
        $this->send(['id' => 'inconnue', 'event' => 'open'])->assertNoContent();
        $this->send(['id' => $page->id(), 'event' => 'open'])->assertNoContent(); // pas une pop-up
        $this->send(['id' => ['tableau'], 'event' => 'open'])->assertNoContent();
        $this->send([])->assertNoContent();

        $this->assertDirectoryDoesNotExist(Stats::directory());
    }

    public function test_statistiques_coupees(): void
    {
        config(['foorintodev-popups.stats' => false]);
        $popup = $this->makePopup();

        $this->send(['id' => $popup->id(), 'event' => 'open'])->assertNoContent();

        $this->assertDirectoryDoesNotExist(Stats::directory());
        $this->assertStringContainsString('"statsUrl":null', (string) Antlers::parse('{{ popups }}', [], true));
    }

    public function test_adresse_d_envoi_dans_la_config_de_la_page(): void
    {
        $this->makePopup();

        $this->assertStringContainsString('"statsUrl":"/!/statamic-popups/stats"', (string) Antlers::parse('{{ popups }}', [], true));
    }

    public function test_nombre_d_envois_limite_par_adresse(): void
    {
        $popup = $this->makePopup();

        for ($i = 0; $i < 60; $i++) {
            $this->send(['id' => $popup->id(), 'event' => 'open'])->assertNoContent();
        }

        $this->send(['id' => $popup->id(), 'event' => 'open'])->assertStatus(429);
        $this->assertSame(60, Stats::summary($popup->id())['total']['open']);
    }

    #[DefineEnvironment('limitOfThree')]
    public function test_limite_reglable(): void
    {
        $popup = $this->makePopup();

        for ($i = 0; $i < 3; $i++) {
            $this->send(['id' => $popup->id(), 'event' => 'open'])->assertNoContent();
        }

        $this->send(['id' => $popup->id(), 'event' => 'open'])->assertStatus(429);
        $this->assertSame(3, Stats::summary($popup->id())['total']['open']);
    }

    #[DefineEnvironment('withoutLimit')]
    public function test_limite_coupee(): void
    {
        $popup = $this->makePopup();

        for ($i = 0; $i < 75; $i++) {
            $this->send(['id' => $popup->id(), 'event' => 'open'])->assertNoContent();
        }

        $this->assertSame(75, Stats::summary($popup->id())['total']['open']);
    }

    // Réglage lu à l'enregistrement des routes : posé avant le démarrage de l'addon.
    protected function limitOfThree($app): void
    {
        $app['config']->set('foorintodev-popups.stats_limit', 3);
    }

    protected function withoutLimit($app): void
    {
        $app['config']->set('foorintodev-popups.stats_limit', 0);
    }

    public function test_remise_a_zero_a_l_enregistrement(): void
    {
        $popup = $this->makePopup();
        Stats::record($popup->id(), 'open');

        $popup->set('reset_stats', true)->save();

        $this->assertFileDoesNotExist(Stats::path($popup->id()));
        $this->assertNull(Entry::find($popup->id())->get('reset_stats'));
    }

    public function test_pop_up_supprimee_chiffres_effaces(): void
    {
        $popup = $this->makePopup();
        $other = $this->makePopup([], 'autre');
        Stats::record($popup->id(), 'open');
        Stats::record($other->id(), 'open');

        $popup->delete();

        $this->assertFileDoesNotExist(Stats::path($popup->id()));
        $this->assertFileExists(Stats::path($other->id()));
    }

    public function test_tableau_de_l_onglet_statistiques(): void
    {
        app()->setLocale('fr');
        Carbon::setTestNow('2026-12-02 10:00:00');
        $popup = $this->makePopup();

        $this->assertStringContainsString('Pas encore de chiffres', Report::forEntry($popup));
        $this->assertStringContainsString('une fois la pop-up enregistrée', Report::forEntry(null));

        File::ensureDirectoryExists(Stats::directory());
        File::put(Stats::path($popup->id()), json_encode([
            'since' => '2026-11-20',
            'total' => [1234, 400, 37, 0],
            'days' => ['2026-12-02' => [100, 30, 12, 0], '2026-11-20' => [1134, 370, 25, 0]],
        ]));

        $html = Report::forEntry($popup);

        $this->assertStringContainsString('>7 derniers jours</th>', $html);
        $this->assertStringContainsString('>Depuis le 20 novembre 2026</th>', $html);
        $this->assertStringContainsString('>1 234</td>', $html);
        $this->assertStringContainsString('>12 %</td>', $html); // 12 actions / 100 affichages
        $this->assertStringContainsString('>3 %</td>', $html); // 37 / 1234
        $this->assertStringNotContainsString('Formulaires envoyés', $html); // pas de formulaire

        $popup->set('form_handle', 'newsletter');
        $this->assertStringContainsString('Formulaires envoyés', Report::forEntry($popup));

        config(['foorintodev-popups.stats' => false]);
        $this->assertStringContainsString('Statistiques coupées', Report::forEntry($popup));
    }

    public function test_taux_sans_affichage(): void
    {
        $this->assertSame('—', Report::rate(['open' => 0, 'close' => 0, 'action' => 3, 'form' => 0]));
        app()->setLocale('en');
        $this->assertSame('50%', Report::rate(['open' => 4, 'close' => 0, 'action' => 1, 'form' => 1]));
        $this->assertSame('1,234', Report::number(1234));
    }

    public function test_l_onglet_est_dans_la_page_du_cp(): void
    {
        $this->withoutVite();
        app()->setLocale('fr');
        $popup = $this->makePopup();
        Stats::record($popup->id(), 'open');
        Stats::record($popup->id(), 'open');
        Stats::record($popup->id(), 'action');

        $html = $this->actingAs($this->admin())
            ->get('/cp/collections/popups/entries/'.$popup->id())
            ->assertOk()
            ->getContent();

        // Données de la page Inertia, décodées (comme BlueprintTest).
        preg_match('/data-page="([^"]+)"/', $html, $m) || preg_match('#<script data-page="app" type="application/json">(.*?)</script>#s', $html, $m);
        $page = json_encode(json_decode(html_entity_decode($m[1] ?? ''), true), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $this->assertStringContainsString('"display":"Statistiques"', $page);
        $this->assertStringContainsString('Remettre les statistiques à zéro', $page);
        $this->assertMatchesRegularExpression('#7 derniers jours</th><td[^>]*>2</td><td[^>]*>0</td><td[^>]*>1</td><td[^>]*>50 %</td>#', stripslashes($page));
    }

    public function test_widget_du_tableau_de_bord(): void
    {
        app()->setLocale('fr');
        $first = $this->makePopup([], 'promo');
        $first->set('title', '{{ secret }} <b>Promo</b>')->save();
        $this->makePopup([], 'lettre', published: false);
        Stats::record($first->id(), 'open');
        Stats::record($first->id(), 'open');
        Stats::record($first->id(), 'form');
        $this->actingAs($this->admin());

        $html = (string) app(Loader::class)->load('popups', ['type' => 'popups', 'days' => 7])->html();

        $this->assertStringContainsString('<ui-widget title="Pop-ups : 7 derniers jours">', $html);
        $this->assertStringContainsString('v-pre', $html);
        $this->assertStringContainsString('{{ secret }} &lt;b&gt;Promo&lt;/b&gt;', $html);
        $this->assertStringContainsString('>Brouillon</td>', $html);
        $this->assertMatchesRegularExpression('#Promo&lt;/b&gt;</a></th><td[^>]*>Publiée</td><td[^>]*>2</td><td[^>]*>1</td><td[^>]*>50 %</td>#', $html);
        $this->assertLessThan(strpos($html, 'Lettre'), strpos($html, 'Promo')); // ordre de la liste
        $this->assertStringContainsString('href="'.$first->editUrl().'"', $html);
    }

    public function test_widget_sans_droit_de_voir_les_popups(): void
    {
        $this->makePopup(['title' => 'Promo']);
        $user = User::make()->email('lecture@example.com');
        $user->save();
        $this->actingAs($user);

        $html = (string) app(Loader::class)->load('popups', ['type' => 'popups'])->html();

        $this->assertStringNotContainsString('Promo', $html);
    }
}
