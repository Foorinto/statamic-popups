<?php

namespace Foorintodev\Popups\Support;

use Foorintodev\Popups\Popup;
use Statamic\Contracts\Entries\Collection as CollectionContract;
use Statamic\Contracts\Entries\Entry as EntryContract;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Facades\Site;

/** Accès à la collection qui porte les pop-ups (une entrée = une pop-up). */
final class Popups
{
    public static function collection(): string
    {
        return (string) config('foorintodev-popups.collection', 'popups');
    }

    public static function collectionInstance(): ?CollectionContract
    {
        return Collection::findByHandle(self::collection());
    }

    /**
     * Pop-ups publiées d'un site (le site courant par défaut), dans l'ordre de la liste du CP
     * (bouton « Réorganiser ») : la première a la priorité. Statamic place une pop-up jamais
     * déplacée à la fin de cette liste. Une pop-up dont la période est finie n'y est plus ;
     * celle qui n'a pas encore commencé y est (une page en cache doit pouvoir l'afficher le
     * moment venu : le navigateur compare les dates).
     *
     * @return list<Popup>
     */
    public static function published(?string $site = null): array
    {
        return self::ordered($site, true)
            ->map(fn ($entry) => Popup::fromEntry($entry))
            ->reject(fn (Popup $popup) => $popup->hasEnded())
            ->values()
            ->all();
    }

    /**
     * Entrées des pop-ups d'un site (le site courant par défaut), dans l'ordre de la liste du
     * CP. Toutes, brouillons compris, sauf avec $published.
     *
     * @return \Illuminate\Support\Collection<int, EntryContract>
     */
    public static function ordered(?string $site = null, bool $published = false): \Illuminate\Support\Collection
    {
        if (! self::collectionInstance()) {
            return collect();
        }

        $query = Entry::query()
            ->where('collection', self::collection())
            ->where('site', $site ?? Site::current()->handle());

        if ($published) {
            $query->whereStatus('published');
        }

        return $query->get()
            ->sortBy(fn ($entry) => $entry->order() ?? PHP_INT_MAX)
            ->values();
    }

    /** Collections qui ont des pages (une adresse), sauf celle des pop-ups. */
    public static function routableCollections(): array
    {
        return Collection::all()
            ->reject(fn ($collection) => $collection->handle() === self::collection())
            ->filter(fn ($collection) => $collection->routes()->filter()->isNotEmpty())
            ->map->handle()
            ->values()
            ->all();
    }

    /** Vrai si ce blueprint est celui des entrées de la collection des pop-ups. */
    public static function isPopupNamespace(?string $namespace): bool
    {
        return $namespace === 'collections.'.self::collection();
    }
}
