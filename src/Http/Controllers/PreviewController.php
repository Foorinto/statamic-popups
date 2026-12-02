<?php

namespace Foorintodev\Popups\Http\Controllers;

use Facades\Statamic\CP\LivePreview;
use Foorintodev\Popups\Support\Popups;
use Foorintodev\Popups\Support\Preview;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Statamic\Contracts\Entries\Entry;
use Statamic\Facades\Entry as Entries;
use Statamic\Facades\User;
use Symfony\Component\HttpFoundation\Response;

/**
 * /statamic-popups-preview/{id} : adresse technique d'une pop-up (voir Support\Preview).
 *
 * - Aperçu en direct du CP (requête avec le jeton de Statamic) : renvoie vers la page de
 *   l'aperçu en gardant le jeton.
 * - Bouton « Visiter » du CP : pour une personne connectée qui peut voir la pop-up, crée un
 *   jeton d'aperçu (une heure) avec la version enregistrée, puis renvoie de même.
 * - Sinon : 404. Une pop-up n'a pas de page publique.
 */
class PreviewController extends Controller
{
    public function __invoke(Request $request): Response
    {
        if ($entry = Preview::entry($request)) {
            return $this->redirect(Preview::pageUrl($entry), (string) $request->input('token'));
        }

        $id = Preview::idFromPath($request->path());
        $entry = $id ? Entries::find($id) : null;

        if (! $this->isPopup($entry) || ! User::current()?->can('view', $entry)) {
            return $this->notFound();
        }

        $token = LivePreview::tokenize(null, $entry)->token();

        return $this->redirect(Preview::pageUrl($entry), $token);
    }

    private function isPopup(?Entry $entry): bool
    {
        return $entry && $entry->collectionHandle() === Popups::collection();
    }

    private function redirect(string $url, string $token): Response
    {
        return redirect()->away(Preview::withToken($url, $token))->withHeaders($this->headers());
    }

    private function notFound(): Response
    {
        return response('', 404, $this->headers());
    }

    // Jamais indexée ni gardée en cache, même le 404 (le cache statique « half » garde les 404,
    // et la même adresse sert ensuite au bouton « Visiter » d'une personne connectée).
    private function headers(): array
    {
        return [
            'X-Robots-Tag' => 'noindex, nofollow',
            'Cache-Control' => 'no-store, private',
            'X-Statamic-Uncacheable' => 'true',
        ];
    }
}
