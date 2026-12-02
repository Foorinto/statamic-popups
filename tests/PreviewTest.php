<?php

namespace Foorintodev\Popups\Tests;

use Facades\Statamic\CP\LivePreview;
use Foorintodev\Popups\Support\Preview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Statamic\Contracts\Entries\Entry as EntryContract;
use Statamic\Facades\Antlers;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Facades\Token;
use Statamic\Facades\User;

// Aperçu du CP : adresse technique de la collection, renvoi vers une page, balise en mode aperçu.
class PreviewTest extends TestCase
{
    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path('statamic/tokens'));

        parent::tearDown();
    }

    private function admin(): \Statamic\Contracts\Auth\User
    {
        $user = User::make()->email('redaction@example.com')->makeSuper();
        $user->save();

        return $user;
    }

    /** Ce que fait le bouton « Aperçu en direct » : envoie le formulaire, reçoit l'adresse de l'iframe. */
    private function livePreview(EntryContract $entry, array $values): string
    {
        $response = $this->actingAs($this->admin())
            ->postJson('/cp/collections/popups/entries/'.$entry->id().'/preview', ['preview' => $values])
            ->assertOk();

        return $response->json('url');
    }

    private function queryOf(string $url): array
    {
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        return $query;
    }

    /** Balise {{ popups }} rendue pour une requête de la page (avec ou sans jeton). */
    private function renderAt(string $url): string
    {
        $this->app->instance('request', Request::create($url));

        return (string) Antlers::parse('{{ popups }}', [], true);
    }

    private function config(string $html): array
    {
        preg_match('#<script type="application/json" data-popups-config>(.*?)</script>#s', $html, $m);

        return json_decode($m[1] ?? 'null', true);
    }

    private function page(string $slug, bool $published = true): EntryContract
    {
        Collection::findByHandle('pages') ?? Collection::make('pages')->routes('/{slug}')->save();

        $page = Entry::make()->collection('pages')->slug($slug)->published($published)->data(['title' => ucfirst($slug)]);
        $page->save();

        return $page;
    }

    public function test_la_collection_a_une_adresse_technique_et_l_apercu_en_direct(): void
    {
        $popup = $this->makePopup();

        $this->assertSame(['/statamic-popups-preview/{id}'], array_values($popup->collection()->routes()->filter()->all()));
        $this->assertSame('/statamic-popups-preview/'.$popup->id(), $popup->url());
        // Ce qui fait apparaître « Aperçu en direct » et « Visiter » dans le formulaire du CP.
        $this->assertNotNull($popup->livePreviewUrl());
        $this->assertSame($popup->absoluteUrl(), $popup->previewTargets()->first()['url']);
    }

    public function test_identifiant_lu_dans_l_adresse(): void
    {
        $this->assertSame('abc-1', Preview::idFromPath('statamic-popups-preview/abc-1'));
        $this->assertSame('abc-1', Preview::idFromPath('fr/statamic-popups-preview/abc-1/'));
        $this->assertNull(Preview::idFromPath('statamic-popups-preview'));
        $this->assertNull(Preview::idFromPath('statamic-popups-preview/a.b'));
        $this->assertNull(Preview::idFromPath('autre-statamic-popups-preview/abc'));
    }

    public function test_pas_de_page_publique_pour_une_popup(): void
    {
        $popup = $this->makePopup(['heading' => 'Secret']);

        foreach (['get', 'post', 'put'] as $method) {
            $response = $this->call($method, $popup->url());
            $response->assertNotFound();
            $this->assertStringNotContainsString('Secret', $response->getContent());
            $this->assertSame('noindex, nofollow', $response->headers->get('X-Robots-Tag'));
        }

        $this->get('/statamic-popups-preview')->assertNotFound();
        $this->get('/statamic-popups-preview/inconnue')->assertNotFound();
        $this->assertSame('true', $this->get($popup->url())->headers->get('X-Statamic-Uncacheable'));
    }

    // Bouton « Aperçu en direct » : l'adresse de l'iframe renvoie vers l'accueil avec le jeton,
    // et la page y montre les valeurs du formulaire, pas encore enregistrées.
    public function test_apercu_en_direct_d_une_popup_modifiee(): void
    {
        $popup = $this->makePopup(['heading' => 'Avant', 'triggers' => ['delay'], 'delay' => 5], published: false);
        $this->makePopup(['heading' => 'Autre pop-up publiée'], 'autre');

        $url = $this->livePreview($popup, ['title' => 'Essai', 'heading' => 'Après', 'triggers' => ['delay'], 'delay' => 5]);

        $this->assertStringStartsWith($popup->absoluteUrl().'?live-preview=', $url);

        $redirect = $this->get($url);
        $redirect->assertRedirect();
        $target = $redirect->headers->get('Location');
        $this->assertStringStartsWith('http://localhost?', $target);
        $this->assertSame($this->queryOf($url)['token'], $this->queryOf($target)['token']);
        $this->assertSame('noindex, nofollow', $redirect->headers->get('X-Robots-Tag'));

        $html = $this->renderAt($target);

        $this->assertStringContainsString('Après', $html);
        $this->assertStringNotContainsString('Avant', $html);
        $this->assertStringNotContainsString('Autre pop-up publiée', $html); // seule la pop-up de l'aperçu
        $this->assertStringContainsString('<div class="pp-preview" data-pp-preview hidden>', $html);
        $this->assertStringContainsString('data-popup="essai">Reopen the pop-up</button>', $html);

        $config = $this->config($html);
        $this->assertTrue($config['preview']);
        $this->assertCount(1, $config['popups']);
        $this->assertSame($popup->id(), $config['popups'][0]['id']);

        // Rien n'a été enregistré.
        $this->assertSame('Avant', Entry::find($popup->id())->get('heading'));
    }

    // Brouillon, terminée, ciblée ailleurs : l'aperçu la montre quand même (c'est le but).
    public function test_apercu_sans_condition_d_affichage(): void
    {
        $popup = $this->makePopup([
            'heading' => 'Terminée',
            'ends_at' => '2020-01-01 00:00',
            'pages_mode' => 'except',
            'url_patterns' => "/\n/*",
        ], published: false);

        $token = LivePreview::tokenize(null, $popup)->token();
        $html = $this->renderAt(Preview::withToken('http://localhost/', $token));

        $this->assertStringContainsString('Terminée', $html);
        $this->assertTrue($this->config($html)['preview']);
    }

    // Une pop-up pas encore enregistrée (formulaire « Créer ») : sans identifiant.
    public function test_apercu_d_une_nouvelle_popup(): void
    {
        $this->installPopups();

        $url = $this->actingAs($this->admin())
            ->postJson('/cp/collections/popups/entries/create/default/preview', ['preview' => ['title' => 'Nouvelle', 'slug' => 'nouvelle', 'heading' => 'Toute neuve']])
            ->assertOk()
            ->json('url');

        $this->assertStringStartsWith('http://localhost/statamic-popups-preview?live-preview=', $url);

        $target = $this->get($url)->assertRedirect()->headers->get('Location');
        $html = $this->renderAt($target);

        $this->assertStringContainsString('Toute neuve', $html);
        $this->assertStringContainsString('data-popup-template="nouvelle"', $html);
    }

    // Bouton « Visiter » : une personne connectée qui peut voir la pop-up la voit enregistrée.
    public function test_visiter_depuis_le_cp(): void
    {
        $popup = $this->makePopup(['heading' => 'Enregistrée'], published: false);

        $target = $this->actingAs($this->admin())->get($popup->url())->assertRedirect()->headers->get('Location');
        $token = $this->queryOf($target)['token'];

        $this->assertSame('Enregistrée', Preview::entry(Request::create($target))->get('heading'));
        $this->assertStringContainsString('Enregistrée', $this->renderAt($target));
        $this->assertNotNull(Token::find($token));
    }

    public function test_visiter_sans_le_droit_de_voir_la_popup(): void
    {
        $popup = $this->makePopup();
        $user = User::make()->email('lecture@example.com');
        $user->save();

        $this->actingAs($user)->get($popup->url())->assertNotFound();
    }

    // Jeton d'aperçu d'une autre entrée (une page) ou jeton inconnu : affichage normal.
    public function test_jeton_d_une_autre_entree_ou_inconnu(): void
    {
        $this->makePopup(['heading' => 'Publiée']);
        $page = $this->page('cours');

        $token = LivePreview::tokenize(null, $page)->token();

        foreach ([$token, 'inconnu'] as $value) {
            $this->assertNull(Preview::entry(Request::create('/cours?token='.$value)));

            $html = $this->renderAt('/cours?token='.$value);
            $this->assertStringContainsString('Publiée', $html);
            $this->assertFalse($this->config($html)['preview']);
            $this->assertStringNotContainsString('data-pp-preview', $html);
        }

        // La même pop-up sans jeton : pas d'aperçu.
        $this->assertNull(Preview::entry(Request::create('/')));
    }

    public function test_jeton_expire(): void
    {
        $popup = $this->makePopup(['heading' => 'Brouillon'], published: false);
        $token = LivePreview::tokenize(null, $popup);
        $token->expireAt(now()->subMinute())->save();

        $this->assertNull(Preview::entry(Request::create('/?token='.$token->token())));
        $this->assertStringNotContainsString('Brouillon', $this->renderAt('/?token='.$token->token()));
    }

    // La page de l'aperçu : la première page visée, pour voir la pop-up dans son vrai décor.
    public function test_page_de_l_apercu(): void
    {
        $cours = $this->page('cours');
        $brouillon = $this->page('brouillon', published: false);

        $cases = [
            'partout' => [['pages_mode' => 'all'], 'http://localhost'],
            'sauf' => [['pages_mode' => 'except', 'pages' => [$cours->id()]], 'http://localhost'],
            'page' => [['pages_mode' => 'only', 'pages' => [$cours->id()]], 'http://localhost/cours'],
            'brouillon puis page' => [['pages_mode' => 'only', 'pages' => [$brouillon->id(), $cours->id()]], 'http://localhost/cours'],
            'page disparue' => [['pages_mode' => 'only', 'pages' => ['disparue']], 'http://localhost'],
            'collection' => [['pages_mode' => 'only', 'target_collections' => ['pages']], 'http://localhost/cours'],
            'adresse' => [['pages_mode' => 'only', 'url_patterns' => "/blog/*\n/contact/"], 'http://localhost/contact'],
            'motifs seulement' => [['pages_mode' => 'only', 'url_patterns' => '/blog/*'], 'http://localhost'],
        ];

        foreach ($cases as $name => [$data, $expected]) {
            $this->assertSame($expected, Preview::pageUrl($this->makePopup($data, str_replace(' ', '-', $name))), $name);
        }
    }

    public function test_page_de_l_apercu_en_multisite(): void
    {
        $this->twoSites();
        $popup = $this->makePopup(['heading' => 'Bonjour'], site: 'fr');

        $this->assertSame('http://localhost/fr', Preview::pageUrl($popup));

        // Adresse avec le préfixe du site : servie par l'addon, jamais comme une page.
        $this->assertSame('/fr/statamic-popups-preview/'.$popup->id(), $popup->url());
        $this->get($popup->url())->assertNotFound()->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $target = $this->actingAs($this->admin())->get($popup->url())->assertRedirect()->headers->get('Location');
        $this->assertStringStartsWith('http://localhost/fr?live-preview=', $target);
        $this->assertStringContainsString('Bonjour', $this->renderAt($target));
    }

    public function test_installation_sur_une_collection_existante_sans_adresse(): void
    {
        Collection::make('popups')->title('Mes fenêtres')->save();

        $this->artisan('popups:install')->expectsOutputToContain('aperçu en direct activé')->assertSuccessful();

        $collection = Collection::findByHandle('popups');
        $this->assertSame('Mes fenêtres', $collection->title());
        $this->assertSame('/statamic-popups-preview/{id}', $collection->route('default'));
    }

    public function test_installation_sur_une_collection_qui_a_deja_une_adresse(): void
    {
        Collection::make('popups')->routes('/fenetres/{slug}')->save();

        $this->artisan('popups:install')->expectsOutputToContain('rien à faire')->assertSuccessful();

        $this->assertSame('/fenetres/{slug}', Collection::findByHandle('popups')->route('default'));
    }
}
