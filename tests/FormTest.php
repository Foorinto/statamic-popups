<?php

namespace Foorintodev\Popups\Tests;

use Foorintodev\Popups\Popup;
use Illuminate\Support\Facades\File;
use Statamic\Facades\Antlers;
use Statamic\Facades\Blueprint;
use Statamic\Facades\Form;
use Statamic\Facades\Site;

// Formulaire Statamic dans une pop-up : rendu, puis envoi tel que le fait popups.js.
class FormTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        // Formulaires et blueprints dans un dossier jetable (ils ne passent pas par le Stache).
        $this->dir = __DIR__.'/__fixtures__/dev-null/forms-test';
        config(['statamic.forms.forms' => $this->dir.'/forms']);
        Blueprint::setDirectory($this->dir.'/blueprints');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);

        parent::tearDown();
    }

    private function newsletter(): void
    {
        Blueprint::make('newsletter')->setNamespace('forms')->setContents(['tabs' => ['main' => ['sections' => [['fields' => [
            ['handle' => 'name', 'field' => ['type' => 'text', 'display' => 'Prénom']],
            ['handle' => 'email', 'field' => ['type' => 'text', 'input_type' => 'email', 'display' => 'E-mail', 'instructions' => 'Une lettre par mois.', 'validate' => ['required', 'email']]],
            ['handle' => 'topics', 'field' => ['type' => 'checkboxes', 'display' => 'Sujets', 'options' => ['cours' => 'Cours', 'stages' => 'Stages']]],
        ]]]]]])->save();

        Form::make('newsletter')->title('Lettre d\'information')->honeypot('site_web')->store(true)->save();
    }

    private function render(): string
    {
        return (string) Antlers::parse('{{ popups }}', [], true);
    }

    private function submit(array $data, ?string $action = null)
    {
        return $this->post($action ?? '/!/forms/newsletter', $data, [
            // Ce qu'envoie popups.js.
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json',
            'Referer' => 'http://localhost/',
        ]);
    }

    public function test_le_formulaire_choisi_est_dans_la_pop_up(): void
    {
        $this->newsletter();
        $this->makePopup(['form_handle' => 'newsletter', 'form_submit' => 'S\'inscrire <b>', 'form_success' => 'Bienvenue "chez nous"']);

        $html = $this->render();

        $this->assertMatchesRegularExpression('#<form method="POST" action="[^"]*/!/forms/newsletter"[^>]* class="pp__form"#', $html);
        $this->assertStringContainsString('data-pp-form="newsletter"', $html);
        $this->assertStringContainsString('name="_token"', $html);
        $this->assertMatchesRegularExpression('#<div class="pp-hp" aria-hidden="true">\s*<label>site_web <input type="text" name="site_web" value="" tabindex="-1" autocomplete="off"></label>#', $html);

        // Champs de Statamic, étiquettes reliées, aide et place pour l'erreur.
        $this->assertStringContainsString('<label class="pp-field__label" for="pp-essai-newsletter-form-email-field">E-mail<span class="pp-field__required" aria-hidden="true"> *</span></label>', $html);
        $this->assertMatchesRegularExpression('#<input\s+id="pp-essai-newsletter-form-email-field"\s+type="email"\s+name="email"#', $html);
        $this->assertStringContainsString('<p class="pp-field__help" id="pp-essai-newsletter-form-email-field-instructions">Une lettre par mois.</p>', $html);
        $this->assertStringContainsString('aria-describedby="pp-essai-newsletter-form-email-field-instructions"', $html);
        $this->assertStringContainsString('<p class="pp-field__error" id="pp-essai-newsletter-form-email-field-error" data-pp-error="email" hidden></p>', $html);
        $this->assertStringContainsString('<legend class="pp-field__label">Sujets</legend>', $html);
        $this->assertStringContainsString('id="pp-essai-newsletter-form-topics-field-cours-option"', $html);

        // Textes saisis échappés.
        $this->assertStringContainsString('<button type="submit" class="pp-btn pp-btn--primary">S&#039;inscrire &lt;b&gt;</button>', $html);
        $this->assertStringContainsString('data-pp-success="Bienvenue &quot;chez nous&quot;"', $html);
        $this->assertStringContainsString('<p class="pp__status" role="status" tabindex="-1" data-pp-status', $html);
        $this->assertStringContainsString('<div class="pp__form-wrap" data-pp-neutral>', $html);
    }

    // Le même formulaire peut être aussi dans la page (pied de page) : identifiants distincts.
    public function test_identifiants_propres_a_la_pop_up(): void
    {
        $this->newsletter();
        $this->makePopup(['form_handle' => 'newsletter'], 'premiere');
        $this->makePopup(['form_handle' => ['newsletter']], 'seconde');

        $html = $this->render();
        $page = (string) Antlers::parse('{{ form:create in="newsletter" }}{{ fields }}{{ field }}{{ /fields }}{{ /form:create }}', [], true);

        $this->assertStringNotContainsString('"newsletter-form-', $html);
        $this->assertStringContainsString('id="pp-premiere-newsletter-form-email-field"', $html);
        $this->assertStringContainsString('id="pp-seconde-newsletter-form-email-field"', $html);
        $this->assertStringContainsString('id="newsletter-form-email-field"', $page);
    }

    public function test_textes_par_defaut_dans_la_langue_du_site(): void
    {
        $this->newsletter();
        $popup = Popup::fromEntry($this->makePopup(['form_handle' => 'newsletter']));

        $this->assertSame('newsletter', $popup->form());
        $this->assertSame('Send', $popup->formSubmit());
        $this->assertSame('Thank you, it has been sent.', $popup->formSuccess());

        Site::setSites(['fr' => ['name' => 'Français', 'url' => '/', 'locale' => 'fr_FR']]);
        $popup = Popup::fromEntry($this->makePopup(['form_handle' => 'newsletter', 'form_submit' => '   '], 'fr', site: 'fr'));

        $this->assertSame('Envoyer', $popup->formSubmit());
        $this->assertSame('Merci, c\'est bien envoyé.', $popup->formSuccess());
        $this->assertStringContainsString('data-pp-failure="L&#039;envoi n&#039;a pas abouti.', $this->render());
    }

    public function test_formulaire_supprime_ou_valeur_inattendue_pas_de_formulaire(): void
    {
        $this->newsletter();

        foreach (['disparu', '../newsletter', ['tableau' => ['newsletter']], 42] as $i => $value) {
            $popup = Popup::fromEntry($this->makePopup(['form_handle' => $value], 'p'.$i));
            $this->assertNull($popup->form(), var_export($value, true));
        }

        $this->assertStringNotContainsString('<form', $this->render());
        $this->assertStringNotContainsString('pp__form-wrap', $this->render());
    }

    // Le contrat sur lequel compte popups.js : champs du gabarit + en-têtes AJAX → JSON.
    public function test_envoi_comme_le_fait_popups_js(): void
    {
        $this->newsletter();

        $this->submit(['name' => 'Ana', 'email' => 'ana@example.com', 'topics' => ['cours'], 'site_web' => ''])
            ->assertOk()
            ->assertJson(['success' => true, 'submission_created' => true]);

        $this->assertCount(1, Form::find('newsletter')->submissions());
        $this->assertSame(['cours'], Form::find('newsletter')->submissions()->first()->get('topics'));
    }

    public function test_erreurs_par_champ_pour_popups_js(): void
    {
        $this->newsletter();

        $response = $this->submit(['name' => 'Ana', 'email' => 'pas-une-adresse']);

        $response->assertStatus(400);
        $this->assertSame(['email'], array_keys($response->json('error')));
        $this->assertCount(0, Form::find('newsletter')->submissions());
    }

    // Robot qui remplit le piège : réponse de réussite, rien d'enregistré (popups.js affiche le merci).
    public function test_piege_a_robots(): void
    {
        $this->newsletter();

        $this->submit(['email' => 'robot@example.com', 'site_web' => 'https://spam.example'])
            ->assertOk()
            ->assertJson(['success' => true, 'submission_created' => false]);

        $this->assertCount(0, Form::find('newsletter')->submissions());
    }
}
