<?php

return [

    'collection' => [
        'title' => 'Popups',
    ],

    'popup' => [
        'close' => 'Close',
        // Nom de la fenêtre pour les lecteurs d'écran quand elle n'a pas de titre affiché.
        'label' => 'Site message',
        'new_tab' => '(opens in a new tab)',
    ],

    'video' => [
        'play' => 'Play the video',
        'title' => 'Video',
        'notice' => 'Video hosted by :provider: it only loads if you click. Your IP address is then sent to :provider, which may store data in your browser.',
        'privacy' => ':provider privacy policy',
    ],

    'form' => [
        'success' => 'Thank you, it has been sent.',
        'submit' => 'Send',
        'invalid' => 'Some fields need to be corrected.',
        'failure' => 'Sending failed. Check your connection and try again.',
    ],

    // Pop-up memory, described in the cookie list of foorintodev/statamic-cookie-consent.
    'storage' => [
        'duration' => 'Until you clear the site\'s data',
        'purpose' => 'Remembers the pop-ups you have already seen, closed or followed, and how many pages you have viewed during your visit, so they are not shown again and again. Stays in your browser.',
    ],

    // Aperçu depuis le CP (Support\Preview) : vu seulement par les rédacteurs.
    'preview' => [
        'note' => 'Pop-up preview: it opens right away, ignoring triggers, targeting and frequency. Nothing is remembered or sent.',
        'reopen' => 'Reopen the pop-up',
    ],

];
