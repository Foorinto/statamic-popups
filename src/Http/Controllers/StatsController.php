<?php

namespace Foorintodev\Popups\Http\Controllers;

use Foorintodev\Popups\Stats\Stats;
use Foorintodev\Popups\Support\Popups;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Statamic\Facades\Entry;

/**
 * POST /!/statamic-popups/stats  id=<id de la pop-up>&event=open|close|action|form
 * envoyé par popups.js. Répond toujours 204 : rien à apprendre pour qui essaie.
 * Sans session ni cookie (routes/actions.php), limité en nombre d'envois par adresse IP ;
 * l'adresse IP ne sert qu'à cette limite et n'est pas gardée.
 */
class StatsController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $id = $request->input('id');
        $event = $request->input('event');

        if (
            config('foorintodev-popups.stats')
            && in_array($event, Stats::EVENTS, true)
            && Stats::isValidId($id)
            && Entry::find($id)?->collectionHandle() === Popups::collection()
        ) {
            Stats::record($id, $event);
        }

        return response()->noContent();
    }
}
