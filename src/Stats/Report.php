<?php

namespace Foorintodev\Popups\Stats;

use Foorintodev\Popups\Support\Lang;
use Foorintodev\Popups\Support\Popups;
use Illuminate\Support\Carbon;
use Statamic\Contracts\Entries\Entry;

/**
 * Tableaux des statistiques dans le CP : onglet « Statistiques » d'une pop-up (champ html du
 * blueprint) et widget « popups » du tableau de bord. Textes dans la langue de l'utilisateur
 * du CP (blueprint.php, clé stats) ; tout ce qui vient du contenu est échappé.
 *
 * Styles en ligne fondés sur currentColor : lisibles dans le thème clair et le thème sombre
 * du CP, sans dépendre de ses classes.
 */
final class Report
{
    public const PERIODS = [7, 30, 90];

    private const TABLE = 'width:100%;border-collapse:collapse;font-variant-numeric:tabular-nums;font-size:0.875rem';

    private const CELL = 'padding:0.4rem 0.5rem;border-bottom:1px solid color-mix(in srgb,currentColor 15%,transparent);text-align:right;white-space:nowrap';

    private const NOTE = 'margin:0.5rem 0 0;font-size:0.8125rem;opacity:0.75';

    // Défilement horizontal plutôt qu'un débordement sur un écran étroit.
    private const SCROLL = 'overflow-x:auto';

    /** Onglet « Statistiques » d'une pop-up (null : pop-up pas encore enregistrée). */
    public static function forEntry(?Entry $entry): string
    {
        if (! config('foorintodev-popups.stats')) {
            return static::note(Lang::cp('stats.disabled'));
        }

        if (! $entry?->id()) {
            return static::note(Lang::cp('stats.new'));
        }

        $summary = Stats::summary($entry->id(), static::PERIODS);

        if (array_sum($summary['total']) === 0) {
            return static::note(Lang::cp('stats.empty'));
        }

        $forms = $entry->value('form_handle') || $summary['total']['form'] > 0;
        $columns = ['opens' => 'open', 'closes' => 'close', 'actions' => 'action'] + ($forms ? ['forms' => 'form'] : []);

        $rows = [];

        foreach ($summary['periods'] as $days => $counts) {
            $rows[Lang::cp('stats.days', ['days' => $days])] = $counts;
        }

        $since = $summary['since'] ? static::date($summary['since']) : null;
        $rows[$since ? Lang::cp('stats.since', ['date' => $since]) : Lang::cp('stats.total')] = $summary['total'];

        $html = '<div style="'.self::SCROLL.'"><table style="'.self::TABLE.'"><thead><tr>'
            .static::th(Lang::cp('stats.period'), 'col', true);

        foreach (array_keys($columns) as $label) {
            $html .= static::th(Lang::cp("stats.{$label}"), 'col');
        }

        $html .= static::th(Lang::cp('stats.rate'), 'col').'</tr></thead><tbody>';

        foreach ($rows as $label => $counts) {
            $html .= '<tr>'.static::th($label, 'row', true);

            foreach ($columns as $event) {
                $html .= static::td(e(static::number($counts[$event])));
            }

            $html .= static::td(e(static::rate($counts))).'</tr>';
        }

        return $html.'</tbody></table></div>'.static::note(Lang::cp('stats.rate_help'));
    }

    /**
     * Widget du tableau de bord : les pop-ups d'un site, dans l'ordre de priorité, sur X jours.
     *
     * @param  iterable<Entry>  $entries
     */
    public static function overview(iterable $entries, int $days): string
    {
        if (! config('foorintodev-popups.stats')) {
            return static::note(Lang::cp('stats.disabled'));
        }

        $html = '';

        foreach ($entries as $entry) {
            $counts = Stats::summary($entry->id(), [$days])['periods'][$days];
            $name = '<a href="'.e($entry->editUrl()).'" style="color:inherit">'.e((string) $entry->value('title')).'</a>';
            $status = Lang::cp($entry->published() ? 'stats.published' : 'stats.draft');

            $html .= '<tr>'
                .'<th scope="row" style="'.self::CELL.';text-align:left;font-weight:500;white-space:normal">'.$name.'</th>'
                .'<td style="'.self::CELL.';text-align:left;opacity:0.75">'.e($status).'</td>'
                .static::td(e(static::number($counts['open'])))
                .static::td(e(static::number($counts['action'] + $counts['form'])))
                .static::td(e(static::rate($counts)))
                .'</tr>';
        }

        if ($html === '') {
            return static::note(Lang::cp('stats.widget_empty'));
        }

        return '<div style="'.self::SCROLL.'"><table style="'.self::TABLE.'"><thead><tr>'
            .static::th(Lang::cp('stats.widget_popup'), 'col', true)
            .static::th(Lang::cp('stats.widget_status'), 'col', true)
            .static::th(Lang::cp('stats.opens'), 'col')
            .static::th(Lang::cp('stats.actions'), 'col')
            .static::th(Lang::cp('stats.rate'), 'col')
            .'</tr></thead><tbody>'.$html.'</tbody></table></div>'
            .static::note(Lang::cp('stats.rate_help'));
    }

    /** Actions et formulaires envoyés / affichages, en pour cent (— sans affichage). */
    public static function rate(array $counts): string
    {
        if ($counts['open'] <= 0) {
            return '—';
        }

        $rate = round(100 * ($counts['action'] + $counts['form']) / $counts['open']);

        return Lang::cp('stats.percent', ['value' => static::number((int) $rate)]);
    }

    public static function number(int $value): string
    {
        return number_format($value, 0, '', Lang::cp('stats.thousands'));
    }

    private static function date(string $day): string
    {
        try {
            return Carbon::parse($day)->locale(app()->getLocale())->isoFormat('LL');
        } catch (\Throwable) {
            return $day;
        }
    }

    private static function th(string $text, string $scope, bool $left = false): string
    {
        // En-têtes de colonne sur deux lignes si la place manque (« Formulaires envoyés »).
        $style = self::CELL.';font-weight:'.($scope === 'col' ? '600;white-space:normal;vertical-align:bottom' : '500').($left ? ';text-align:left' : '');

        return '<th scope="'.$scope.'" style="'.$style.'">'.e($text).'</th>';
    }

    private static function td(string $html): string
    {
        return '<td style="'.self::CELL.'">'.$html.'</td>';
    }

    private static function note(string $text): string
    {
        return '<p style="'.self::NOTE.'">'.e($text).'</p>';
    }

    /** Entrées de la collection des pop-ups pour un site, dans l'ordre de la liste du CP. */
    public static function entries(string $site): array
    {
        return \Statamic\Facades\Entry::query()
            ->where('collection', Popups::collection())
            ->where('site', $site)
            ->get()
            ->sortBy(fn ($entry) => $entry->order() ?? PHP_INT_MAX)
            ->values()
            ->all();
    }
}
