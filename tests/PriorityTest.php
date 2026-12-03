<?php

namespace Foorintodev\Popups\Tests;

use Foorintodev\Popups\PopupBlueprint;
use Foorintodev\Popups\Priority;
use Illuminate\Support\Carbon;
use Statamic\Contracts\Entries\Entry as EntryContract;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Facades\User;

// Avertissement « d'autres pop-ups passent avant celle-ci » : une seule pop-up s'ouvre toute
// seule par page, la plus haute de la liste. Cas vu en réel : une pop-up ciblée sur /cours
// n'apparaissait pas, deux pop-ups plus hautes visaient aussi /cours.
class PriorityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('fr');
        Carbon::setTestNow('2026-12-03 08:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /** Pages du site : /cours, /tarifs, /contact, /cookies, /equipe. */
    private function pages(array $slugs = ['cours', 'tarifs', 'contact', 'cookies', 'equipe']): array
    {
        Collection::make('pages')->routes('{slug}')->save();

        $pages = [];

        foreach ($slugs as $slug) {
            $pages[$slug] = Entry::make()->collection('pages')->slug($slug)->data(['title' => ucfirst($slug)]);
            $pages[$slug]->save();
        }

        return $pages;
    }

    /** Pop-up qui s'ouvre toute seule (après un délai), en plus des réglages donnés. */
    private function popup(string $slug, array $data = [], bool $published = true): EntryContract
    {
        return $this->makePopup($data + ['triggers' => ['delay']], $slug, $published);
    }

    /** Ordre de la liste « Pop-ups » du CP : la première a la priorité. */
    private function order(EntryContract ...$popups): void
    {
        Collection::findByHandle('popups')->structure()->in('default')
            ->tree(array_map(fn ($popup) => ['entry' => $popup->id()], $popups))
            ->save();
    }

    private function names(EntryContract $entry): array
    {
        return array_map(fn ($rival) => $rival['popup']->slug(), Priority::ahead($entry));
    }

    /** Le réglage du bac à sable qui a surpris : barre et coin passent avant la fenêtre sur /cours. */
    private function bacASable(): array
    {
        $pages = $this->pages();

        $barre = $this->popup('barre', ['pages_mode' => 'only', 'pages' => [$pages['cours']->id()]]);
        $coin = $this->makePopup([
            'triggers' => ['scroll'],
            'pages_mode' => 'except',
            'pages' => [$pages['contact']->id(), $pages['cookies']->id()],
        ], 'coin');
        $fenetre = $this->popup('fenetre', ['pages_mode' => 'only', 'pages' => [$pages['cours']->id()]]);

        $this->order($barre, $coin, $fenetre);

        return [$barre, $coin, $fenetre];
    }

    public function test_les_popups_plus_hautes_sur_les_memes_pages_sont_signalees(): void
    {
        [$barre, $coin, $fenetre] = $this->bacASable();

        $rivals = Priority::ahead($fenetre);

        $this->assertSame(['barre', 'coin'], array_map(fn ($rival) => $rival['popup']->slug(), $rivals));
        $this->assertSame(['/cours'], $rivals[0]['shared']);
        $this->assertSame(['/cours'], $rivals[1]['shared'], 'Le coin vise tout sauf /contact et /cookies : seul /cours est en commun');

        $this->assertSame([], Priority::ahead($barre), 'Première de la liste : rien ne passe avant');
        $this->assertSame(['barre'], $this->names($coin));
    }

    public function test_l_ordre_de_la_liste_decide(): void
    {
        [$barre, $coin, $fenetre] = $this->bacASable();

        $this->order($fenetre, $barre, $coin);

        $this->assertSame([], Priority::ahead($fenetre));
        $this->assertSame(['fenetre'], $this->names($barre));
    }

    public function test_texte_de_l_avertissement(): void
    {
        [, , $fenetre] = $this->bacASable();

        $html = Priority::notice($fenetre);

        $this->assertStringContainsString('D&#039;autres pop-ups passent avant celle-ci', $html);
        $this->assertStringContainsString('Une seule pop-up s&#039;ouvre toute seule par page', $html);
        $this->assertMatchesRegularExpression('#<li[^>]*><a href="[^"]*/cp/collections/popups/entries/[^"]+"[^>]*>« Barre »</a>\x{00A0}: /cours</li>#u', $html);
        $this->assertStringContainsString('« Coin »</a>'."\u{00A0}".': /cours</li>', $html);
        $this->assertMatchesRegularExpression('#<a href="[^"]*/cp/collections/popups"[^>]*>Ouvrir la liste des pop-ups</a>#', $html);
    }

    public function test_avertissement_en_anglais(): void
    {
        [, , $fenetre] = $this->bacASable();
        app()->setLocale('en');

        $html = Priority::notice($fenetre);

        $this->assertStringContainsString('Other popups come before this one', $html);
        $this->assertStringContainsString('“Barre”</a>: /cours</li>', $html);
    }

    public function test_rien_sans_ouverture_automatique(): void
    {
        [$barre, $coin] = $this->bacASable();
        $bouton = $this->makePopup(['pages_mode' => 'only', 'pages' => [$barre->get('pages')[0]]], 'bouton');
        $this->order($barre, $coin, $bouton);

        $this->assertSame([], Priority::ahead($bouton), 'Sans déclencheur, elle ne s\'ouvre qu\'avec un bouton : l\'ordre ne compte pas');
        $this->assertSame('', Priority::notice($bouton));

        // Une pop-up plus haute sans déclencheur ne prend pas la place non plus.
        $barre->set('triggers', [])->save();
        $fenetre = $this->popup('fenetre2');
        $this->order($barre, $fenetre);

        $this->assertSame([], Priority::ahead($fenetre));
    }

    public function test_brouillons_et_popups_terminees_ignores(): void
    {
        $this->pages();
        $brouillon = $this->popup('brouillon', [], false);
        $terminee = $this->popup('terminee', ['ends_at' => '2026-12-01 00:00']);
        $fenetre = $this->popup('fenetre');
        $this->order($brouillon, $terminee, $fenetre);

        $this->assertSame([], Priority::ahead($fenetre));

        // Un brouillon reçoit l'avertissement : il sera caché une fois publié.
        $premiere = $this->popup('premiere');
        $this->order($premiere, $brouillon, $fenetre);
        $this->assertSame(['premiere'], $this->names($brouillon));
    }

    public function test_conditions_qui_s_excluent(): void
    {
        $this->pages();
        $mobile = $this->popup('mobile', ['devices' => 'mobile']);
        $nouveaux = $this->popup('nouveaux', ['visitors' => 'new']);
        $janvier = $this->popup('janvier', ['starts_at' => '2027-01-01 00:00', 'ends_at' => '2027-01-31 00:00']);
        $fenetre = $this->popup('fenetre', ['devices' => 'desktop', 'visitors' => 'returning', 'ends_at' => '2026-12-31 00:00']);
        $this->order($mobile, $nouveaux, $janvier, $fenetre);

        $this->assertSame([], Priority::ahead($fenetre), 'Mobile / ordinateur, nouveaux / revenus, périodes disjointes : jamais en même temps');

        // Périodes qui se chevauchent : la pop-up de janvier passe avant en janvier.
        $fenetre->set('ends_at', '2027-01-15 00:00')->save();
        $this->assertSame(['janvier'], $this->names($fenetre));
    }

    public function test_conditions_plus_etroites_precisees(): void
    {
        $this->pages();
        $mobile = $this->popup('mobile', ['devices' => 'mobile', 'visitors' => 'returning', 'min_pages' => 3, 'url_param' => 'utm_source=lettre']);
        $fenetre = $this->popup('fenetre');
        $this->order($mobile, $fenetre);

        $this->assertStringContainsString(
            '« Mobile »</a> (sur mobile, visiteurs qui reviennent, à partir de la page 3 de la visite, adresse avec utm_source=lettre)',
            Priority::notice($fenetre)
        );
    }

    public function test_aucune_page_en_commun(): void
    {
        $pages = $this->pages();
        $cours = $this->popup('cours', ['pages_mode' => 'only', 'pages' => [$pages['cours']->id()]]);
        $tarifs = $this->popup('tarifs', ['pages_mode' => 'only', 'pages' => [$pages['tarifs']->id()]]);
        $sauf = $this->popup('sauf', ['pages_mode' => 'except', 'pages' => [$pages['tarifs']->id()]]);
        $this->order($cours, $sauf, $tarifs);

        $this->assertSame([], Priority::ahead($tarifs));
    }

    public function test_description_des_pages_communes(): void
    {
        $pages = $this->pages(['cours', 'tarifs', 'contact', 'cookies', 'equipe', 'blog', 'agenda', 'faq']);
        $partout = $this->popup('partout');
        $sauf = $this->popup('sauf', ['pages_mode' => 'except', 'pages' => [$pages['contact']->id()]]);
        $cinq = $this->popup('cinq', ['pages_mode' => 'except', 'url_patterns' => ['/blog']]);
        $fenetre = $this->popup('fenetre');
        $collection = $this->popup('collection', ['pages_mode' => 'only', 'target_collections' => ['pages']]);
        $this->order($partout, $sauf, $cinq, $collection, $fenetre);

        $html = Priority::notice($fenetre);

        $this->assertStringContainsString('« Partout »</a>'."\u{00A0}".': toutes les pages</li>', $html);
        $this->assertStringContainsString('« Sauf »</a>'."\u{00A0}".': toutes les pages sauf /contact</li>', $html);
        $this->assertStringContainsString('« Cinq »</a>'."\u{00A0}".': toutes les pages sauf /blog</li>', $html);
        $this->assertStringContainsString('« Collection »</a>'."\u{00A0}".': toutes les pages</li>', $html);

        // Quatre pages sur huit : trois citées, la quatrième comptée (« sauf » si au plus trois manquent).
        $quatre = $this->popup('quatre', ['pages_mode' => 'only', 'url_patterns' => ['/cours', '/tarifs', '/equipe', '/blog']]);
        $this->order($partout, $quatre);
        $this->assertStringContainsString(': /blog, /cours, /equipe et 1 autre page</li>', Priority::notice($quatre));
    }

    public function test_adresse_ecrite_a_la_main_qui_n_est_pas_une_entree(): void
    {
        $this->pages();
        $partout = $this->popup('partout', ['pages_mode' => 'except', 'url_patterns' => ['/contact']]);
        $promo = $this->popup('promo', ['pages_mode' => 'only', 'url_patterns' => ['https://exemple.lu/promo/']]);
        $this->order($partout, $promo);

        $this->assertSame(['/promo'], Priority::ahead($promo)[0]['shared']);
    }

    public function test_sous_pages_et_adresses_avec_etoile(): void
    {
        $pages = $this->pages(['cours', 'cours-enfants', 'tarifs']);
        $etoile = $this->popup('etoile', ['pages_mode' => 'only', 'url_patterns' => ['/cours*']]);
        $fenetre = $this->popup('fenetre', ['pages_mode' => 'only', 'pages' => [$pages['cours-enfants']->id()]]);
        $this->order($etoile, $fenetre);

        $this->assertSame(['/cours-enfants'], Priority::ahead($fenetre)[0]['shared']);
    }

    public function test_les_titres_sont_echappes(): void
    {
        $this->pages();
        $piege = $this->popup('piege');
        $piege->set('title', '<img src=x onerror=alert(1)>{{ danger }}')->save();
        $fenetre = $this->popup('fenetre');
        $this->order($piege, $fenetre);

        $html = Priority::notice($fenetre);

        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;{{ danger }}', $html);
    }

    public function test_multisite_seulement_les_popups_du_meme_site(): void
    {
        $this->twoSites();
        $this->installPopups();
        Collection::make('pages')->routes('{slug}')->sites(['en', 'fr'])->save();
        Entry::make()->collection('pages')->locale('fr')->slug('cours')->data(['title' => 'Cours'])->save();

        $anglaise = $this->makePopup(['triggers' => ['delay']], 'english', true, 'en');
        $premiere = $this->makePopup(['triggers' => ['delay']], 'premiere', true, 'fr');
        $fenetre = $this->makePopup(['triggers' => ['delay'], 'pages_mode' => 'only', 'url_patterns' => ['/fr/cours']], 'fenetre', true, 'fr');

        $tree = Collection::findByHandle('popups')->structure();
        $tree->in('en')->tree([['entry' => $anglaise->id()]])->save();
        $tree->in('fr')->tree([['entry' => $premiere->id()], ['entry' => $fenetre->id()]])->save();

        $rivals = Priority::ahead($fenetre);

        $this->assertSame(['premiere'], array_map(fn ($rival) => $rival['popup']->slug(), $rivals));
        $this->assertSame(['/fr/cours'], $rivals[0]['shared'], 'Pages du site fr, avec leur préfixe');
    }

    public function test_dans_la_colonne_de_droite_du_formulaire_d_edition(): void
    {
        $this->withoutVite();
        [, , $fenetre] = $this->bacASable();

        $page = $this->cpPage('/cp/collections/popups/entries/'.$fenetre->id());

        $this->assertStringContainsString('"handle":"priority_notice"', $page);
        $this->assertStringContainsString('D\'autres pop-ups passent avant celle-ci', html_entity_decode(stripslashes($page), ENT_QUOTES));

        // Rien pour la première de la liste, ni à la création, ni hors de la page d'édition.
        [$barre] = Priority::ahead($fenetre);
        $this->assertStringNotContainsString('priority_notice', $this->cpPage('/cp/collections/popups/entries/'.$barre['popup']->id()));
        $this->assertStringNotContainsString('priority_notice', $this->cpPage('/cp/collections/popups/entries/create/default'));
        $this->assertStringNotContainsString('priority_notice', json_encode(PopupBlueprint::contents($fenetre)));
    }

    /** Données de la page Inertia du CP (comme BlueprintTest). */
    private function cpPage(string $url): string
    {
        $user = User::findByEmail('redaction@example.com') ?? tap(User::make()->email('redaction@example.com')->makeSuper())->save();

        $html = $this->actingAs($user)->get($url)->assertOk()->getContent();

        preg_match('/data-page="([^"]+)"/', $html, $m) || preg_match('#<script data-page="app" type="application/json">(.*?)</script>#s', $html, $m);

        return json_encode(json_decode(html_entity_decode($m[1] ?? ''), true), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
