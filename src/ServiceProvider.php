<?php

namespace Foorintodev\Popups;

use Foorintodev\Popups\Support\CookieConsent;
use Foorintodev\Popups\Tags\Popups;
use Statamic\Providers\AddonServiceProvider;

class ServiceProvider extends AddonServiceProvider
{
    protected $tags = [
        Popups::class,
    ];

    // JS et CSS des pop-ups, sans compilation, copiés dans public/vendor/statamic-popups/
    // (automatiquement à l'installation, ou `vendor:publish --tag=statamic-popups --force`).
    protected $publishables = [
        __DIR__.'/../resources/dist' => '',
    ];

    // Chargés automatiquement par Statamic, ne pas les déclarer ici :
    // - src/Commands/InstallCommand (popups:install) ;
    // - src/Listeners/* (blueprint, version, curseurs cachés, cache statique, statistiques),
    //   d'après le type de handle() ;
    // - src/Widgets/Popups (widget « popups » du tableau de bord) ;
    // - routes/web.php (adresse technique de l'aperçu) et routes/actions.php (statistiques).
    //
    // Textes : lang/<langue>/messages.php (site) et blueprint.php (CP), namespace
    // « statamic-popups » (slug de l'addon, enregistré par Statamic). Accès : Support\Lang.

    public function bootAddon()
    {
        $this->mergeConfigFrom(__DIR__.'/../config/popups.php', 'foorintodev-popups');

        // `php artisan vendor:publish --tag=foorintodev-popups` publie la config.
        $this->publishes([
            __DIR__.'/../config/popups.php' => config_path('foorintodev-popups.php'),
        ], 'foorintodev-popups');

        // Mémoire du navigateur déclarée « Nécessaire » auprès du bandeau cookies, s'il est là.
        CookieConsent::register();
    }
}
