<?php

// Config de l'addon, fusionnée sous la clé « foorintodev-popups »
// (publiable vers config/foorintodev-popups.php).
// Le contenu, l'apparence, les déclencheurs, le ciblage et la fréquence de chaque pop-up
// ne sont PAS ici : ils se règlent dans le CP (collection « Pop-ups »), pour que le client
// puisse les gérer.

return [

    // Handle de la collection qui porte les pop-ups (une entrée = une pop-up).
    'collection' => env('POPUPS_COLLECTION', 'popups'),

    // Container d'assets proposé pour les images et vidéos des pop-ups.
    // null : le premier container du site.
    'asset_container' => env('POPUPS_ASSET_CONTAINER'),

    // Préfixe des clés de stockage dans le navigateur (localStorage, pas un cookie) : ce que
    // le visiteur a fait de chaque pop-up (fermée, action faite, nombre d'affichages).
    'storage_key' => env('POPUPS_STORAGE_KEY', 'popups'),

    // Met à jour le cache statique quand une pop-up est enregistrée, supprimée ou déplacée :
    // les pop-ups sont écrites dans chaque page. Vide le cache, ou remet chaque page en cache
    // si `statamic.static_caching.background_recache` est actif. À couper si le site le fait
    // déjà lui-même.
    'flush_static_cache' => (bool) env('POPUPS_FLUSH_STATIC_CACHE', true),

    // Tant qu'un élément visible de la page correspond à ce sélecteur CSS (le bandeau cookies),
    // aucune pop-up ne s'ouvre toute seule : ses déclencheurs ne partent qu'après le choix du
    // visiteur (le délai compte à partir de là). Par défaut : le bandeau de
    // foorintodev/statamic-cookie-consent. Un autre outil de consentement : son sélecteur
    // (plusieurs : séparés par des virgules). Vide : on n'attend rien.
    'wait_for' => env('POPUPS_WAIT_FOR', '[data-cookie-consent]'),

    // Statistiques (onglet « Statistiques » de chaque pop-up, widget « popups ») : par jour,
    // nombre d'affichages, de fermetures, d'actions et de formulaires envoyés. Aucune donnée
    // personnelle, rien dans le navigateur du visiteur : pas de consentement à demander.
    // false : rien n'est envoyé ni compté.
    'stats' => (bool) env('POPUPS_STATS', true),

    // Envois des statistiques acceptés par minute et par adresse IP (0 = sans limite) : un
    // visiteur en fait quelques-uns par page. Derrière un proxy ou un CDN (Cloudflare…), déclarer
    // ce proxy à Laravel (trustProxies), sinon tous les visiteurs ont l'adresse du proxy et la
    // limite vaut pour tous. Lue à l'enregistrement des routes (vider le cache des routes après).
    'stats_limit' => (int) env('POPUPS_STATS_LIMIT', 60),

];
