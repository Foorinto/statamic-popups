<?php

namespace Foorintodev\Popups\Commands;

use Foorintodev\Popups\Support\Lang;
use Foorintodev\Popups\Support\Popups;
use Foorintodev\Popups\Support\Preview;
use Illuminate\Console\Command;
use Statamic\Facades\Collection;
use Statamic\Facades\Site;

/**
 * Crée la collection « Pop-ups » si elle n'existe pas. Son blueprint est fourni par l'addon.
 *
 * - Pas de page publique : une pop-up s'affiche sur les pages ciblées. Seulement une adresse
 *   technique (Support\Preview::route()), sans laquelle Statamic n'offre pas l'aperçu en
 *   direct ; elle ne répond qu'aux jetons d'aperçu et aux personnes connectées au CP.
 * - Ordonnable (un seul niveau) : l'ordre de la liste fait la priorité entre pop-ups.
 * - Nouvelles pop-ups en brouillon : rien ne s'affiche tant qu'on règle.
 * - En multisite : présente dans tous les sites, traduisible.
 *
 * Collection déjà là : rien n'est changé, sauf l'adresse technique ajoutée si elle n'a aucune
 * adresse (installations d'avant l'aperçu).
 */
class InstallCommand extends Command
{
    protected $signature = 'popups:install';

    protected $description = 'Crée la collection « Pop-ups » de Foorintodev Popups si elle n\'existe pas';

    public function handle(): int
    {
        $handle = Popups::collection();

        if ($existing = Collection::findByHandle($handle)) {
            if ($existing->routes()->filter()->isEmpty()) {
                $existing->routes(Preview::route())->save();
                $this->components->info("La collection « {$handle} » existe déjà : aperçu en direct activé.");
            } else {
                $this->components->info("La collection « {$handle} » existe déjà : rien à faire.");
            }

            return self::SUCCESS;
        }

        $collection = Collection::make($handle)
            ->title(Lang::get('collection.title', Site::default()->lang()))
            ->sites(Site::all()->keys()->all())
            ->routes(Preview::route())
            ->defaultPublishState(false)
            ->revisionsEnabled(false)
            ->structureContents(['max_depth' => 1]);

        $collection->save();

        $this->components->info("Collection « {$handle} » créée : CP › Collections › {$collection->title()}.");

        return self::SUCCESS;
    }
}
