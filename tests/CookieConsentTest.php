<?php

namespace Foorintodev\Popups\Tests;

use Foorintodev\Popups\Support\CookieConsent;

// Mémoire des pop-ups déclarée « Nécessaire » auprès de foorintodev/statamic-cookie-consent.
class CookieConsentTest extends TestCase
{
    public function test_rien_a_declarer_tant_que_les_pop_ups_ne_sont_pas_installees(): void
    {
        $this->assertSame([], CookieConsent::storage('fr'));
    }

    public function test_la_memoire_decrite_dans_la_langue_du_site(): void
    {
        $this->installPopups();

        $this->assertSame([[
            'name' => 'popups',
            'storage' => 'local',
            'duration' => 'Jusqu\'à ce que vous effaciez les données du site',
            'purpose' => 'Retient les pop-ups déjà vues, fermées ou suivies, et le nombre de pages vues pendant la visite, pour ne pas les réafficher sans cesse. Reste dans votre navigateur.',
        ]], CookieConsent::storage('fr'));

        $this->assertStringStartsWith('Until you clear', CookieConsent::storage('en')[0]['duration']);
        $this->assertStringStartsWith('Bis Sie', CookieConsent::storage('de')[0]['duration']);

        config(['foorintodev-popups.storage_key' => 'mon-site-popups']);
        $this->assertSame('mon-site-popups', CookieConsent::storage('en')[0]['name']);
    }

    public function test_sans_l_addon_cookie_consent_rien_ne_casse(): void
    {
        if (class_exists(CookieConsent::NECESSARY)) {
            $this->markTestSkipped('Faux Necessary déjà chargé par un autre test.');
        }

        CookieConsent::register();

        $this->assertFalse(app()->bound(CookieConsent::NECESSARY));
    }

    public function test_declaree_aupres_de_l_addon_cookie_consent(): void
    {
        require_once __DIR__.'/Fakes/Necessary.php';
        $this->installPopups();
        app()->singleton(CookieConsent::NECESSARY);

        CookieConsent::register();

        $sources = app(CookieConsent::NECESSARY)->sources;
        $this->assertCount(1, $sources);
        $this->assertSame('popups', $sources[0]('en')[0]['name']);
    }
}
