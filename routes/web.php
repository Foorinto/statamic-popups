<?php

use Foorintodev\Popups\Http\Controllers\PreviewController;
use Foorintodev\Popups\Support\Preview;
use Illuminate\Support\Facades\Route;

// /statamic-popups-preview/{id} : adresse technique des pop-ups, pour l'aperçu du CP (voir
// Support\Preview). Déclarée avant la route « attrape-tout » de Statamic, qui servirait sinon la
// pop-up comme une page. Avec un éventuel préfixe de site (/fr/…) et toutes les méthodes.
Route::any('{path}', PreviewController::class)
    ->where('path', '(?:.+/)?'.Preview::SEGMENT.'(?:/[^/]*)?');
