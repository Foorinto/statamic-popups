<?php

namespace Foorintodev\Popups\Tests;

use Statamic\Facades\Collection;
use Statamic\Facades\Entry;

class ResetSeenVersionTest extends TestCase
{
    public function test_reafficher_a_tout_le_monde_passe_a_la_version_suivante(): void
    {
        $this->installPopups();

        $popup = Entry::make()->collection('popups')->slug('newsletter')->data(['title' => 'Newsletter']);
        $popup->save();

        $this->assertNull($popup->get('version')); // version 1 = valeur par défaut, non écrite

        $popup->set('reset_seen', true)->save();

        $popup = Entry::find($popup->id());
        $this->assertSame(2, $popup->get('version'));
        $this->assertNull($popup->get('reset_seen'), 'La case doit se décocher');

        $popup->set('reset_seen', true)->save();
        $this->assertSame(3, Entry::find($popup->id())->get('version'));
    }

    public function test_sans_la_case_la_version_ne_change_pas(): void
    {
        $this->installPopups();

        $popup = Entry::make()->collection('popups')->slug('promo')->data(['title' => 'Promo', 'version' => 4]);
        $popup->save();
        $popup->set('heading', 'Nouveau titre')->save();

        $this->assertSame(4, Entry::find($popup->id())->get('version'));
    }

    public function test_les_autres_collections_ne_sont_pas_touchees(): void
    {
        $this->installPopups();
        Collection::make('pages')->routes('{slug}')->save();

        $page = Entry::make()->collection('pages')->slug('accueil')->data(['title' => 'Accueil', 'reset_seen' => true]);
        $page->save();

        $this->assertTrue(Entry::find($page->id())->get('reset_seen'));
        $this->assertNull(Entry::find($page->id())->get('version'));
    }
}
