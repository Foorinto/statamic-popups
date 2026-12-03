<?php

namespace Foorintodev\Popups;

use Foorintodev\Popups\Support\Lang;
use Foorintodev\Popups\Support\Popups;
use Statamic\Contracts\Entries\Entry;
use Statamic\Facades\Blink;
use Statamic\Facades\Entry as Entries;

/**
 * Pop-ups qui passent avant une autre.
 *
 * Une seule pop-up s'ouvre toute seule par page : la première de la liste du CP qui remplit
 * ses conditions (popups.js, eligible()). Une pop-up placée plus bas ne s'ouvre donc pas sur
 * les pages qu'elle partage avec une pop-up plus haute, tant que celle-ci peut s'ouvrir pour
 * le visiteur. Vu en réel : une pop-up ciblée sur /cours n'apparaissait pas, deux pop-ups plus
 * hautes visaient aussi /cours. D'où l'avertissement du formulaire (colonne de droite).
 *
 * Calculé avec les réglages enregistrés. Pages comparées : entrées publiées qui ont une adresse
 * (MAX_PAGES au plus) et adresses sans « * » des pop-ups. Une adresse avec « * » qui ne
 * correspond à aucune entrée (route propre au site) n'est pas vue.
 */
final class Priority
{
    public const MAX_PAGES = 1000;

    /** Adresses citées par pop-up, les autres sont comptées. */
    private const SHOWN = 3;

    private const BOX = 'border-left:3px solid #d97706;background:color-mix(in srgb,#f59e0b 12%,transparent);'
        .'border-radius:0.25rem;padding:0.625rem 0.75rem;font-size:0.8125rem;line-height:1.45';

    private const LINK = 'text-decoration:underline;color:inherit';

    /**
     * Pop-ups publiées, plus haut dans la liste, qui peuvent s'ouvrir toutes seules sur des
     * pages où celle-ci s'ouvrirait aussi. Pour chacune : all (toutes les pages), shared (pages
     * communes), missing (les autres pages du site), complete (liste des pages entière).
     *
     * @return list<array{popup: Popup, all: bool, shared: list<string>, missing: list<string>, complete: bool}>
     */
    public static function ahead(Entry $entry): array
    {
        $popup = Popup::fromEntry($entry);

        // Sans déclencheur, elle ne s'ouvre qu'avec un bouton : l'ordre ne compte pas.
        if ($popup->triggers() === [] || $popup->hasEnded()) {
            return [];
        }

        $site = $entry->locale();
        $ordered = Popups::ordered($site);
        $position = $ordered->search(fn ($other) => $other->id() === $entry->id());

        if ($position === false) {
            return [];
        }

        $rivals = $ordered->take($position)
            ->filter(fn ($other) => $other->status() === 'published')
            ->map(fn ($other) => Popup::fromEntry($other))
            ->filter(fn (Popup $other) => static::competes($popup, $other))
            ->values();

        if ($rivals->isEmpty()) {
            return [];
        }

        $everywhere = fn (Popup $other) => $popup->pagesMode() === 'all' && $other->pagesMode() === 'all';

        [$pages, $complete] = $rivals->every($everywhere)
            ? [[], true]
            : static::pages($site, [$popup, ...$rivals->all()]);

        $mine = array_filter($pages, fn ($page) => Targeting::matches($popup, $page[0], $page[1]));
        $all = array_column($pages, 1);
        $results = [];

        foreach ($rivals as $other) {
            if ($everywhere($other)) {
                $results[] = ['popup' => $other, 'all' => true, 'shared' => [], 'missing' => [], 'complete' => true];

                continue;
            }

            $shared = array_column(array_filter($mine, fn ($page) => Targeting::matches($other, $page[0], $page[1])), 1);

            if ($shared === []) {
                continue;
            }

            $missing = array_values(array_diff($all, $shared));

            $results[] = [
                'popup' => $other,
                'all' => $complete && $missing === [],
                'shared' => array_values($shared),
                'missing' => $missing,
                'complete' => $complete,
            ];
        }

        return $results;
    }

    /**
     * Avertissement du formulaire (HTML, textes dans la langue de l'utilisateur du CP, tout ce
     * qui vient du contenu échappé) ; '' si aucune pop-up ne passe avant celle-ci. Calculé une
     * fois par requête : Statamic demande le blueprint plusieurs fois pour une même page.
     */
    public static function notice(Entry $entry): string
    {
        return Blink::once('foorintodev-popups-priority-'.$entry->id(), function () use ($entry) {
            $rivals = static::ahead($entry);

            if ($rivals === []) {
                return '';
            }

            $popup = Popup::fromEntry($entry);
            $items = '';

            foreach ($rivals as $rival) {
                $other = $rival['popup'];
                $name = e(Lang::cp('priority.quoted', ['name' => (string) ($other->entry->value('title') ?: $other->slug())]));
                $conditions = static::conditions($popup, $other);

                $items .= '<li style="margin:0.25rem 0">'
                    .'<a href="'.e((string) $other->entry->editUrl()).'" style="'.self::LINK.'">'.$name.'</a>'
                    .($conditions ? ' '.e('('.implode(', ', $conditions).')') : '')
                    .e(Lang::cp('priority.colon')).' '.e(static::where($rival)).'</li>';
            }

            $list = Popups::collectionInstance()?->showUrl();

            return '<div style="'.self::BOX.'">'
                .'<p style="margin:0 0 0.375rem;font-weight:600">'.e(Lang::cp('priority.title')).'</p>'
                .'<p style="margin:0 0 0.375rem">'.e(Lang::cp('priority.intro')).'</p>'
                .'<ul style="margin:0 0 0.375rem;padding-left:1.1rem;list-style:disc">'.$items.'</ul>'
                .'<p style="margin:0">'.e(Lang::cp('priority.help'))
                .($list ? ' <a href="'.e($list).'" style="'.self::LINK.'">'.e(Lang::cp('priority.list')).'</a>' : '')
                .'</p></div>';
        });
    }

    /**
     * Les deux pop-ups peuvent-elles viser le même visiteur au même moment ? Seulement les
     * conditions qui s'excluent (mobile / ordinateur, nouveau / revenu, périodes disjointes) :
     * les autres (page n° X, paramètre d'adresse) sont signalées par conditions().
     */
    private static function competes(Popup $popup, Popup $other): bool
    {
        return $other->triggers() !== []
            && ! $other->hasEnded()
            && static::overlaps($popup->devices(), $other->devices())
            && static::overlaps($popup->visitors(), $other->visitors())
            && ! ($popup->endsAt() && $other->startsAt() && $other->startsAt()->gte($popup->endsAt()))
            && ! ($other->endsAt() && $popup->startsAt() && $popup->startsAt()->gte($other->endsAt()));
    }

    private static function overlaps(string $a, string $b): bool
    {
        return $a === 'all' || $b === 'all' || $a === $b;
    }

    /** Conditions de l'autre pop-up plus étroites que celles de celle-ci : elle ne passe avant que parfois. */
    private static function conditions(Popup $popup, Popup $other): array
    {
        $conditions = [];

        if ($other->devices() !== 'all' && $popup->devices() === 'all') {
            $conditions[] = Lang::cp('priority.conditions.'.$other->devices());
        }

        if ($other->visitors() !== 'all' && $popup->visitors() === 'all') {
            $conditions[] = Lang::cp('priority.conditions.'.$other->visitors());
        }

        if ($other->minPages() > $popup->minPages()) {
            $conditions[] = Lang::cp('priority.conditions.min_pages', ['count' => $other->minPages()]);
        }

        if ($other->urlParam() && $other->urlParam() !== $popup->urlParam()) {
            $conditions[] = Lang::cp('priority.conditions.param', ['param' => $other->urlParam()]);
        }

        return $conditions;
    }

    /** « toutes les pages », « toutes les pages sauf /contact », « /cours, /tarifs et 2 autres pages »… */
    private static function where(array $rival): string
    {
        if ($rival['all']) {
            return Lang::cp('priority.all_pages');
        }

        if ($rival['complete'] && count($rival['missing']) <= self::SHOWN && count($rival['shared']) > self::SHOWN) {
            return Lang::cp('priority.all_but', ['pages' => implode(', ', $rival['missing'])]);
        }

        $shown = implode(', ', array_slice($rival['shared'], 0, self::SHOWN));
        $more = count($rival['shared']) - self::SHOWN;

        if (! $rival['complete']) {
            return Lang::cp('priority.and_others', ['pages' => $shown]);
        }

        return $more > 0 ? Lang::cpChoice('priority.and_more', $more, ['pages' => $shown]) : $shown;
    }

    /**
     * Pages du site à comparer : [entrée ou null, adresse comme dans la barre d'adresse], triées
     * par adresse, et vrai si la liste est entière (MAX_PAGES non atteint).
     *
     * @param  list<Popup>  $popups
     * @return array{0: list<array{0: Entry|null, 1: string}>, 1: bool}
     */
    private static function pages(string $site, array $popups): array
    {
        $collections = Popups::routableCollections();

        $entries = $collections === [] ? collect() : Entries::query()
            ->where('site', $site)
            ->whereIn('collection', $collections)
            ->whereStatus('published')
            ->limit(self::MAX_PAGES + 1)
            ->get();

        // Le ciblage reçoit l'adresse sans le dossier du site (request()->path()).
        $base = rtrim((string) parse_url(url('/'), PHP_URL_PATH), '/');
        $pages = [];

        foreach ($entries->take(self::MAX_PAGES) as $page) {
            // Une page qui redirige n'affiche rien.
            if ($page->value('redirect') || ! ($url = $page->url())) {
                continue;
            }

            $path = Targeting::path((string) $url);

            if ($base !== '' && ($path === $base || str_starts_with($path, $base.'/'))) {
                $path = '/'.ltrim(substr($path, strlen($base)), '/');
            }

            $pages[$path] ??= [$page, $path];
        }

        // Adresses écrites à la main sans « * » : une page du site qui n'est pas une entrée.
        foreach ($popups as $popup) {
            if ($popup->pagesMode() === 'all') {
                continue;
            }

            foreach ($popup->urlPatterns() as $pattern) {
                if (! str_contains($pattern, '*')) {
                    $path = Targeting::path($pattern);
                    $pages[$path] ??= [null, $path];
                }
            }
        }

        ksort($pages, SORT_STRING);

        return [array_values($pages), $entries->count() <= self::MAX_PAGES];
    }
}
