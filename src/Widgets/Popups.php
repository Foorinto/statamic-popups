<?php

namespace Foorintodev\Popups\Widgets;

use Foorintodev\Popups\Stats\Report;
use Foorintodev\Popups\Stats\Stats;
use Foorintodev\Popups\Support\Lang;
use Foorintodev\Popups\Support\Popups as PopupsCollection;
use Statamic\Facades\Site;
use Statamic\Facades\User;
use Statamic\Widgets\Widget;

/**
 * Widget « popups » du tableau de bord : les pop-ups du site choisi dans le CP, dans l'ordre
 * de priorité, avec leurs chiffres des X derniers jours. Découvert par Statamic (src/Widgets).
 *
 * config/statamic/cp.php :  'widgets' => [['type' => 'popups', 'width' => 50, 'days' => 30]]
 * Seules les pop-ups que la personne connectée peut voir sont listées.
 */
class Popups extends Widget
{
    protected static $handle = 'popups';

    public function html()
    {
        $collection = PopupsCollection::collectionInstance();
        $user = User::current();

        if (! $collection || ! $user) {
            return '';
        }

        $days = max(1, min(Stats::KEEP_DAYS, (int) $this->config('days', 30)));
        $entries = array_filter(
            Report::entries(Site::selected()->handle()),
            fn ($entry) => $user->can('view', $entry),
        );

        return view('statamic-popups::widget', [
            'title' => Lang::cp('stats.widget_title', ['days' => $days]),
            'table' => Report::overview($entries, $days),
            'url' => $collection->showUrl(),
            'all' => Lang::cp('stats.widget_all'),
        ]);
    }
}
