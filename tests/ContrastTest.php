<?php

namespace Foorintodev\Popups\Tests;

use Foorintodev\Popups\Support\Contrast;
use PHPUnit\Framework\TestCase as BaseTestCase;

class ContrastTest extends BaseTestCase
{
    public function test_noir_sur_blanc_vaut_21(): void
    {
        $this->assertEqualsWithDelta(21.0, Contrast::ratio('#000000', '#ffffff'), 0.01);
        $this->assertEqualsWithDelta(21.0, Contrast::ratio('#fff', '#000'), 0.01);
    }

    public function test_une_couleur_contre_elle_meme_vaut_1(): void
    {
        $this->assertEqualsWithDelta(1.0, Contrast::ratio('#3366cc', '#3366CC'), 0.001);
    }

    public function test_le_gris_777_sur_blanc_est_juste_sous_le_seuil(): void
    {
        $ratio = Contrast::ratio('#777777', '#ffffff');

        $this->assertEqualsWithDelta(4.48, $ratio, 0.01);
        $this->assertLessThan(Contrast::MIN_TEXT, $ratio);
    }

    public function test_la_transparence_est_ignoree(): void
    {
        $this->assertEqualsWithDelta(21.0, Contrast::ratio('#000000cc', '#ffffff'), 0.01);
    }

    public function test_une_valeur_illisible_ne_donne_pas_de_rapport(): void
    {
        $this->assertNull(Contrast::ratio('rouge', '#ffffff'));
        $this->assertNull(Contrast::ratio(null, '#ffffff'));
        $this->assertNull(Contrast::ratio('#12345', '#ffffff'));
    }
}
