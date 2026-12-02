<?php

return [

    'collection' => [
        'title' => 'Pop-ups',
    ],

    'popup' => [
        'close' => 'Fermer',
        // Nom de la fenêtre pour les lecteurs d'écran quand elle n'a pas de titre affiché.
        'label' => 'Message du site',
        'new_tab' => '(nouvel onglet)',
    ],

    'video' => [
        'play' => 'Lire la vidéo',
        'title' => 'Vidéo',
        'notice' => 'Vidéo hébergée par :provider : elle ne se charge que si vous cliquez. Votre adresse IP est alors transmise à :provider, qui peut enregistrer des données dans votre navigateur.',
        'privacy' => 'Règles de confidentialité de :provider',
    ],

    'form' => [
        'success' => 'Merci, c\'est bien envoyé.',
        'submit' => 'Envoyer',
        'invalid' => 'Certains champs sont à corriger.',
        'failure' => 'L\'envoi n\'a pas abouti. Vérifiez votre connexion et réessayez.',
    ],

    // Mémoire des pop-ups, décrite dans la liste des cookies de foorintodev/statamic-cookie-consent.
    'storage' => [
        'duration' => 'Jusqu\'à ce que vous effaciez les données du site',
        'purpose' => 'Retient les pop-ups déjà vues, fermées ou suivies, et le nombre de pages vues pendant la visite, pour ne pas les réafficher sans cesse. Reste dans votre navigateur.',
    ],

    // Aperçu depuis le CP (Support\Preview) : vu seulement par les rédacteurs.
    'preview' => [
        'note' => 'Aperçu de la pop-up : elle s\'ouvre tout de suite, sans tenir compte des déclencheurs, du ciblage ni de la fréquence. Rien n\'est retenu ni envoyé.',
        'reopen' => 'Rouvrir la pop-up',
    ],

];
