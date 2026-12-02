<?php

namespace Foorintodev\Popups\Rules;

use Closure;
use Foorintodev\Popups\Support\Contrast as Ratio;
use Foorintodev\Popups\Support\Lang;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Arr;

/**
 * Refuse une couleur de texte illisible sur sa couleur de fond (contraste < 4,5:1).
 * Dans un blueprint : 'new Foorintodev\Popups\Rules\Contrast(background_color)',
 * l'argument étant le handle du champ qui porte la couleur de fond.
 */
class Contrast implements DataAwareRule, ValidationRule
{
    private array $data = [];

    public function __construct(private string $against)
    {
    }

    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $ratio = Ratio::ratio(is_string($value) ? $value : null, Arr::get($this->data, $this->against));

        // Couleur vide ou illisible : rien à comparer (la valeur par défaut s'appliquera).
        if ($ratio === null || $ratio >= Ratio::MIN_TEXT) {
            return;
        }

        $fail(Lang::cp('validation.contrast', [
            'ratio' => number_format(floor($ratio * 10) / 10, 1, Lang::cp('validation.decimal_separator'), ''),
            'min' => number_format(Ratio::MIN_TEXT, 1, Lang::cp('validation.decimal_separator'), ''),
        ]));
    }
}
