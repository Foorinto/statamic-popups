<?php

namespace Foorintodev\Popups\Tests;

use Foorintodev\Popups\ServiceProvider;
use Foorintodev\Popups\Support\Lang;
use Illuminate\Support\Arr;
use Statamic\Facades\Addon;

class AddonTest extends TestCase
{
    private const LANGUAGES = ['fr', 'en', 'de'];

    public function test_l_addon_est_charge_par_statamic(): void
    {
        $this->assertNotNull(Addon::get('foorintodev/statamic-popups'));
    }

    // Le manifeste de test d'AddonTestCase ne reprend pas extra.statamic : on lit composer.json.
    public function test_le_nom_affiche_porte_le_prefixe_foorintodev(): void
    {
        $composer = json_decode(file_get_contents(__DIR__.'/../composer.json'), true);

        $this->assertSame('Foorintodev Popups', $composer['extra']['statamic']['name']);
    }

    public function test_la_config_par_defaut_est_fusionnee(): void
    {
        $this->assertSame('popups', config('foorintodev-popups.collection'));
        $this->assertSame('popups', config('foorintodev-popups.storage_key'));
        $this->assertTrue(config('foorintodev-popups.flush_static_cache'));
    }

    public function test_la_config_est_publiable(): void
    {
        $paths = ServiceProvider::pathsToPublish(ServiceProvider::class, 'foorintodev-popups');

        $this->assertNotEmpty($paths);

        foreach (array_keys($paths) as $source) {
            $this->assertFileExists($source);
        }
    }

    public function test_les_textes_sont_traduits_dans_les_trois_langues(): void
    {
        $this->assertSame('Fermer', Lang::get('popup.close', 'fr'));
        $this->assertSame('Close', Lang::get('popup.close', 'en'));
        $this->assertSame('Schließen', Lang::get('popup.close', 'de'));
    }

    // Garde-fou pour la suite : un texte ajouté dans une langue doit l'être dans les autres.
    public function test_les_trois_langues_ont_les_memes_textes(): void
    {
        foreach (['messages', 'blueprint'] as $file) {
            $keys = [];

            foreach (self::LANGUAGES as $lang) {
                $keys[$lang] = array_keys(Arr::dot(require __DIR__."/../lang/{$lang}/{$file}.php"));
                sort($keys[$lang]);
            }

            $this->assertSame($keys['fr'], $keys['en'], "{$file}.php : textes différents entre fr et en");
            $this->assertSame($keys['fr'], $keys['de'], "{$file}.php : textes différents entre fr et de");
        }
    }
}
