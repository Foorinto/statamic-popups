<?php

// Faux Foorintodev\CookieConsent\Necessary (l'addon cookie-consent n'est pas installé ici) :
// chargé à la main par CookieConsentTest, garde ce que les addons déclarent.

namespace Foorintodev\CookieConsent;

final class Necessary
{
    public array $sources = [];

    public function add(callable $source): void
    {
        $this->sources[] = $source;
    }
}
