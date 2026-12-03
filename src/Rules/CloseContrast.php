<?php

namespace Foorintodev\Popups\Rules;

use Closure;
use Foorintodev\Popups\Support\Contrast as Ratio;
use Foorintodev\Popups\Support\Lang;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Arr;

/**
 * Refuse une croix de fermeture difficile à voir (contraste < 3:1, seuil des WCAG pour un
 * élément graphique d'interface). Comparée au fond du bouton, ou à la couleur de la fenêtre
 * pour la croix seule (sans fond). Rien à vérifier si la croix suit les couleurs de la
 * fenêtre : le texte est déjà contrôlé (4,5:1).
 */
class CloseContrast implements DataAwareRule, ValidationRule
{
    private array $data = [];

    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! filter_var(Arr::get($this->data, 'close_colors'), FILTER_VALIDATE_BOOLEAN)) {
            return;
        }

        $against = Arr::get($this->data, 'close_style') === 'plain' ? 'background_color' : 'close_background';
        $ratio = Ratio::ratio(is_string($value) ? $value : null, Arr::get($this->data, $against));

        // Couleur vide ou illisible : rien à comparer (la valeur par défaut s'appliquera).
        if ($ratio === null || $ratio >= Ratio::MIN_GRAPHIC) {
            return;
        }

        $fail(Lang::cp('validation.close_contrast', [
            'ratio' => number_format(floor($ratio * 10) / 10, 1, Lang::cp('validation.decimal_separator'), ''),
            // « 3:1 », comme dans l'aide du champ.
            'min' => number_format(Ratio::MIN_GRAPHIC, 0),
        ]));
    }
}
