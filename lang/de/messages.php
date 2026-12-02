<?php

return [

    'collection' => [
        'title' => 'Pop-ups',
    ],

    'popup' => [
        'close' => 'Schließen',
        // Nom de la fenêtre pour les lecteurs d'écran quand elle n'a pas de titre affiché.
        'label' => 'Mitteilung der Website',
        'new_tab' => '(öffnet in neuem Tab)',
    ],

    'video' => [
        'play' => 'Video abspielen',
        'title' => 'Video',
        'notice' => 'Video von :provider: Es wird erst geladen, wenn Sie klicken. Ihre IP-Adresse wird dann an :provider übermittelt, das Daten in Ihrem Browser speichern kann.',
        'privacy' => 'Datenschutzerklärung von :provider',
    ],

    'form' => [
        'success' => 'Vielen Dank, die Nachricht wurde gesendet.',
        'submit' => 'Senden',
        'invalid' => 'Einige Felder müssen korrigiert werden.',
        'failure' => 'Das Senden ist fehlgeschlagen. Prüfen Sie Ihre Verbindung und versuchen Sie es erneut.',
    ],

    // Gedächtnis der Pop-ups, beschrieben in der Cookie-Liste von foorintodev/statamic-cookie-consent.
    'storage' => [
        'duration' => 'Bis Sie die Daten der Website löschen',
        'purpose' => 'Speichert, welche Pop-ups Sie bereits gesehen, geschlossen oder genutzt haben und wie viele Seiten Sie während des Besuchs aufgerufen haben, damit sie nicht ständig erneut erscheinen. Bleibt in Ihrem Browser.',
    ],

    // Aperçu depuis le CP (Support\Preview) : vu seulement par les rédacteurs.
    'preview' => [
        'note' => 'Vorschau des Pop-ups: Es öffnet sich sofort, ohne Auslöser, Ausrichtung und Häufigkeit. Nichts wird gespeichert oder gesendet.',
        'reopen' => 'Pop-up erneut öffnen',
    ],

];
