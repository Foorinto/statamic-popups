<?php

namespace Foorintodev\Popups\Tests;

use Statamic\Facades\Entry;

class ForgetHiddenRangesTest extends TestCase
{
    // Ce que le CP enregistre quand « Au défilement » n'est pas coché et le voile coupé :
    // les curseurs cachés arrivent à 0 (Range::process(null) === 0).
    private const SAVED_BY_THE_CP = [
        'title' => 'Essai',
        'triggers' => ['delay'],
        'scroll_percent' => 0,
        'overlay' => false,
        'overlay_opacity' => 0,
        'overlay_blur' => 0,
    ];

    public function test_les_curseurs_caches_ne_gardent_pas_leur_zero(): void
    {
        $this->installPopups();

        $popup = Entry::make()->collection('popups')->slug('essai')->data(self::SAVED_BY_THE_CP);
        $popup->save();

        $popup = Entry::find($popup->id());
        $this->assertFalse($popup->has('scroll_percent'));
        $this->assertFalse($popup->has('overlay_opacity'));
        $this->assertFalse($popup->has('overlay_blur'));
    }

    public function test_rouverts_ils_reprennent_leur_valeur_par_defaut(): void
    {
        $this->installPopups();

        $popup = Entry::make()->collection('popups')->slug('essai')->data(self::SAVED_BY_THE_CP);
        $popup->save();

        $values = Entry::find($popup->id())->blueprint()->fields()
            ->addValues(Entry::find($popup->id())->data()->all())
            ->preProcess()
            ->values();

        $this->assertSame(50, $values['scroll_percent']);
        $this->assertSame(60, $values['overlay_opacity']);
    }

    public function test_les_curseurs_visibles_gardent_leur_valeur(): void
    {
        $this->installPopups();

        $popup = Entry::make()->collection('popups')->slug('essai')->data([
            'title' => 'Essai',
            'triggers' => ['scroll'],
            'scroll_percent' => 80,
            'overlay' => true,
            'overlay_opacity' => 0,
            'overlay_blur' => 4,
        ]);
        $popup->save();

        $popup = Entry::find($popup->id());
        $this->assertSame(80, $popup->get('scroll_percent'));
        $this->assertSame(0, $popup->get('overlay_opacity'), 'Un voile transparent voulu reste à 0');
        $this->assertSame(4, $popup->get('overlay_blur'));
    }
}
