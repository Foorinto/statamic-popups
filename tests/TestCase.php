<?php

namespace Foorintodev\Popups\Tests;

use Foorintodev\Popups\ServiceProvider;
use Foorintodev\Popups\Support\Popups;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Statamic\Contracts\Assets\Asset as AssetContract;
use Statamic\Contracts\Entries\Collection as CollectionContract;
use Statamic\Contracts\Entries\Entry as EntryContract;
use Statamic\Facades\Asset;
use Statamic\Facades\AssetContainer;
use Statamic\Facades\Entry;
use Statamic\Facades\Site;
use Statamic\Fields\Blueprint;
use Statamic\Testing\AddonTestCase;
use Statamic\Testing\Concerns\PreventsSavingStacheItemsToDisk;

abstract class TestCase extends AddonTestCase
{
    use PreventsSavingStacheItemsToDisk;

    protected string $addonServiceProvider = ServiceProvider::class;

    /** Crée la collection des pop-ups, comme `php artisan popups:install`. */
    protected function installPopups(): CollectionContract
    {
        $this->artisan('popups:install')->assertSuccessful();

        return Popups::collectionInstance();
    }

    protected function popupBlueprint(): Blueprint
    {
        return (Popups::collectionInstance() ?? $this->installPopups())->entryBlueprint();
    }

    /** Une pop-up publiée (collection installée au besoin). */
    protected function makePopup(array $data = [], string $slug = 'essai', bool $published = true, ?string $site = null): EntryContract
    {
        Popups::collectionInstance() ?? $this->installPopups();

        $entry = Entry::make()
            ->collection(Popups::collection())
            ->slug($slug)
            ->published($published)
            ->data(['title' => ucfirst($slug)] + $data);

        if ($site) {
            $entry->locale($site);
        }

        $entry->save();

        return $entry;
    }

    /**
     * Container de médias « medias », avec une adresse publique. À créer AVANT la collection :
     * le blueprint choisit ses champs de médias selon les containers existants.
     */
    protected function mediaContainer(): void
    {
        Storage::fake('test', ['url' => '/medias']);
        AssetContainer::make('medias')->disk('test')->save();
    }

    protected function upload(UploadedFile $file, array $data = []): AssetContract
    {
        $asset = Asset::make()->container('medias')->path($file->getClientOriginalName());
        $asset->upload($file);

        if ($data) {
            $asset->data($data)->save();
        }

        return $asset;
    }

    /** Deux sites : en (défaut) et fr. */
    protected function twoSites(): void
    {
        config(['statamic.system.multisite' => true, 'statamic.editions.pro' => true]);

        Site::setSites([
            'en' => ['name' => 'English', 'url' => '/', 'locale' => 'en_GB'],
            'fr' => ['name' => 'Français', 'url' => '/fr/', 'locale' => 'fr_FR'],
        ]);
    }
}
