<?php

// Libellés et aides des réglages d'une pop-up dans le CP (PopupBlueprint).

return [

    'title' => 'Pop-up',

    'tabs' => [
        'content' => 'Contenu',
        'appearance' => 'Apparence',
        'trigger' => 'Déclenchement',
        'targeting' => 'Ciblage',
        'frequency' => 'Fréquence',
        'stats' => 'Statistiques',
        // Colonne de droite (statut, adresse…) ; un onglet sur un écran étroit.
        'sidebar' => 'Publication',
    ],

    'sections' => [
        'text' => ['display' => 'Texte'],
        'media' => ['display' => 'Image ou vidéo'],
        'buttons' => [
            'display' => 'Boutons',
            'instructions' => 'Deux au plus. Un clic sur un bouton qui mène à une page compte comme une action (voir l\'onglet Fréquence).',
        ],
        'form' => [
            'display' => 'Formulaire',
            'instructions' => 'En option : un formulaire Statamic dans la pop-up, par exemple pour s\'inscrire à une lettre d\'information. Un envoi compte comme une action.',
        ],
        'footnote' => ['display' => 'Bas de la pop-up'],
        'shape' => ['display' => 'Forme et taille'],
        'colors' => [
            'display' => 'Couleurs',
            'instructions' => 'Un texte trop pâle sur son fond est refusé : il doit rester lisible par tous (contraste d\'au moins 4,5:1).',
        ],
        'close' => [
            'display' => 'Bouton de fermeture',
            'instructions' => 'La croix en haut à droite. Elle est toujours là : tout le monde doit pouvoir fermer la pop-up.',
        ],
        'finish' => ['display' => 'Finitions'],
        'auto' => [
            'display' => 'Ouverture automatique',
            'instructions' => 'Plusieurs choix : la pop-up s\'ouvre au premier qui se produit. Aucun choix : elle ne s\'ouvre qu\'au clic sur un bouton du site (voir plus bas).',
        ],
        'manual' => [
            'display' => 'Ouverture par un bouton du site',
            'instructions' => 'Une pop-up peut toujours s\'ouvrir au clic sur un lien ou un bouton du site, en plus ou à la place de l\'ouverture automatique. Il suffit d\'y ajouter l\'attribut `data-popup="slug"`, où « slug » est l\'identifiant de la pop-up (colonne de droite). Dans un texte de page, un lien vers `#popup-slug` l\'ouvre aussi, de même qu\'une adresse qui se termine par `#popup-slug`.',
        ],
        'pages' => [
            'display' => 'Pages',
            'instructions' => 'Où la pop-up s\'ouvre toute seule. Un bouton ou un lien du site l\'ouvre sur toutes les pages.',
        ],
        'visitors' => [
            'display' => 'Visiteurs',
            'instructions' => 'Conditions de l\'ouverture automatique, vérifiées dans le navigateur du visiteur.',
        ],
        'period' => [
            'display' => 'Période',
            'instructions' => 'Vide : pas de limite. Heure du site. En dehors de cette période, la pop-up ne s\'ouvre pas du tout, même par un bouton.',
        ],
        'after' => [
            'display' => 'Une fois vue',
            'instructions' => 'Retenu dans le navigateur du visiteur (pas de cookie). Une visite se termine après 30 minutes sans page vue. Vaut pour l\'ouverture automatique : un bouton ou un lien du site ouvre toujours la pop-up.',
        ],
        'limits' => [
            'display' => 'Limites et priorité',
            'instructions' => 'Une seule pop-up s\'ouvre toute seule par page : la plus haute dans la liste des pop-ups (on les réordonne en les glissant) parmi celles qui peuvent encore s\'afficher pour ce visiteur.',
        ],
        'stats' => [
            'display' => 'Chiffres',
            'instructions' => 'Comptés sur le serveur, sans cookie ni donnée personnelle : on sait combien de fois la pop-up s\'est affichée, pas qui l\'a vue. Un visiteur qui la revoit compte à chaque affichage. L\'aperçu du CP ne compte pas.',
        ],
    ],

    'fields' => [
        'no_container' => 'Aucun dossier de médias n\'est configuré : créez-en un (CP › Médias) pour ajouter une image ou une vidéo.',
        'title' => [
            'display' => 'Nom',
            'instructions' => 'Pour la retrouver dans la liste. Les visiteurs ne le voient pas.',
        ],
        'heading' => [
            'display' => 'Titre',
            'instructions' => 'Affiché en haut de la pop-up. Vide : pas de titre.',
        ],
        'description' => ['display' => 'Description'],
        'media_type' => [
            'display' => 'Média',
            'options' => ['none' => 'Aucun', 'image' => 'Image', 'video' => 'Vidéo'],
        ],
        'image' => [
            'display' => 'Image',
            'instructions' => 'Le texte alternatif est celui de l\'image dans les médias : pensez à le remplir.',
        ],
        'video_source' => [
            'display' => 'Source de la vidéo',
            'options' => ['file' => 'Fichier (MP4 ou WebM)', 'embed' => 'YouTube ou Vimeo'],
        ],
        'video_file' => ['display' => 'Fichier vidéo'],
        'video_url' => [
            'display' => 'Adresse de la vidéo',
            'instructions' => 'YouTube et Vimeo déposent des traceurs : la vidéo ne se charge que si le visiteur clique sur lecture.',
        ],
        'video_poster' => [
            'display' => 'Image d\'attente',
            'instructions' => 'Affichée avant la lecture.',
        ],
        'video_autoplay' => [
            'display' => 'Lecture automatique',
            'instructions' => 'Toujours sans le son, et coupée si le visiteur a demandé moins d\'animations.',
        ],
        'media_position' => [
            'display' => 'Place du média',
            'instructions' => 'À gauche ou à droite, le média passe au-dessus sur mobile. En fond : image seulement.',
            'options' => ['top' => 'Au-dessus', 'left' => 'À gauche', 'right' => 'À droite', 'background' => 'En fond'],
        ],
        'media_height' => [
            'display' => 'Hauteur de l\'image (px)',
            'instructions' => 'Vide : l\'image garde ses proportions. Sinon, elle est recadrée autour de son point d\'intérêt (réglable dans les médias). Sur un petit écran, jamais plus de 60 % de sa hauteur.',
        ],
        'buttons' => [
            'display' => 'Boutons',
            'add_row' => 'Ajouter un bouton',
            'fields' => [
                'label' => ['display' => 'Texte du bouton'],
                'action' => [
                    'display' => 'Action',
                    'options' => ['link' => 'Ouvrir une page', 'close' => 'Fermer la pop-up'],
                ],
                'url' => ['display' => 'Page ou adresse'],
                'new_tab' => ['display' => 'Dans un nouvel onglet'],
                'style' => [
                    'display' => 'Style',
                    'options' => ['primary' => 'Principal', 'secondary' => 'Secondaire', 'custom' => 'Personnalisé'],
                ],
                'custom_background' => [
                    'display' => 'Couleur du bouton',
                    'instructions' => 'Cliquez sur la pastille pour choisir n\'importe quelle couleur, ou tapez son code (#c0392b).',
                ],
                'custom_text_color' => [
                    'display' => 'Couleur du texte',
                    'instructions' => 'Lisible sur la couleur du bouton (contraste d\'au moins 4,5:1).',
                ],
            ],
        ],
        'form_handle' => ['display' => 'Formulaire'],
        'form_submit' => [
            'display' => 'Texte du bouton d\'envoi',
            'instructions' => 'Vide : le texte grisé, dans la langue du site.',
        ],
        'form_success' => [
            'display' => 'Message après l\'envoi',
            'instructions' => 'Vide : le texte grisé, dans la langue du site.',
        ],
        'footnote' => [
            'display' => 'Petit texte',
            'instructions' => 'Une mention ou un lien vers la politique de confidentialité, par exemple.',
        ],
        'format' => [
            'display' => 'Forme',
            'options' => ['modal' => 'Fenêtre centrée', 'corner' => 'Dans un coin', 'bar' => 'Barre', 'fullscreen' => 'Plein écran'],
        ],
        'corner_position' => [
            'display' => 'Coin',
            'options' => ['bottom_right' => 'En bas à droite', 'bottom_left' => 'En bas à gauche', 'top_right' => 'En haut à droite', 'top_left' => 'En haut à gauche'],
        ],
        'bar_position' => [
            'display' => 'Position de la barre',
            'options' => ['bottom' => 'En bas', 'top' => 'En haut'],
        ],
        'size' => [
            'display' => 'Largeur',
            'instructions' => 'Sans effet pour une barre ou le plein écran.',
            'options' => ['small' => 'Petite', 'medium' => 'Moyenne', 'large' => 'Grande', 'custom' => 'Sur mesure'],
        ],
        'width' => ['display' => 'Largeur sur mesure (px)'],
        'padding' => [
            'display' => 'Marges intérieures',
            'options' => ['compact' => 'Serrées', 'normal' => 'Normales', 'spacious' => 'Larges'],
        ],
        'text_align' => [
            'display' => 'Alignement du texte',
            'options' => ['left' => 'À gauche', 'center' => 'Centré'],
        ],
        'background_color' => ['display' => 'Couleur de la fenêtre'],
        'text_color' => ['display' => 'Couleur du texte'],
        'button_color' => ['display' => 'Couleur des boutons principaux'],
        'button_text_color' => [
            'display' => 'Texte des boutons principaux',
            'instructions' => 'Les boutons secondaires prennent la couleur du texte.',
        ],
        'overlay' => [
            'display' => 'Voile derrière la pop-up',
            'instructions' => 'Assombrit le site pour attirer l\'attention sur la pop-up.',
        ],
        'overlay_color' => ['display' => 'Couleur du voile'],
        'overlay_opacity' => ['display' => 'Opacité du voile (%)'],
        'overlay_blur' => ['display' => 'Flou du site derrière (px)'],
        'close_style' => [
            'display' => 'Forme',
            'instructions' => 'Croix seule : un léger halo la garde visible sur une image.',
            'options' => ['circle' => 'Rond', 'square' => 'Carré', 'plain' => 'Croix seule'],
        ],
        'close_size' => [
            'display' => 'Taille',
            'options' => ['small' => 'Petite', 'medium' => 'Moyenne', 'large' => 'Grande'],
        ],
        'close_colors' => [
            'display' => 'Couleurs à part',
            'instructions' => 'Éteint : la croix prend la couleur du texte et son fond celle de la fenêtre.',
        ],
        'close_color' => [
            'display' => 'Couleur de la croix',
            'instructions' => 'Elle doit se voir sur son fond (contraste d\'au moins 3:1).',
        ],
        'close_background' => ['display' => 'Fond du bouton'],
        'corners' => [
            'display' => 'Angles',
            'options' => ['square' => 'Carrés', 'rounded' => 'Arrondis'],
        ],
        'radius' => [
            'display' => 'Arrondi',
            'options' => ['small' => 'Léger', 'medium' => 'Moyen', 'large' => 'Prononcé'],
        ],
        'shadow' => [
            'display' => 'Ombre',
            'options' => ['none' => 'Aucune', 'light' => 'Légère', 'strong' => 'Marquée'],
        ],
        'animation' => [
            'display' => 'Animation d\'ouverture',
            'instructions' => 'Coupée si le visiteur a demandé moins d\'animations.',
            'options' => ['fade' => 'Fondu', 'zoom' => 'Zoom', 'slide' => 'Glissement', 'none' => 'Aucune'],
        ],
        'close_on_overlay' => [
            'display' => 'Fermer en cliquant à côté',
            'instructions' => 'La touche Échap et le bouton de fermeture marchent toujours.',
        ],
        'css_class' => [
            'display' => 'Classe CSS',
            'instructions' => 'Pour les développeurs : ajoutée à la fenêtre, pour un habillage sur mesure.',
        ],
        'triggers' => [
            'display' => 'Ouvrir',
            'instructions' => 'Le premier qui arrive ouvre la pop-up. Rien de coché : seulement par un bouton ou un lien du site. « Avant de partir » : sur ordinateur, quand la souris sort de la fenêtre par le haut ; sans effet sur mobile.',
            'options' => [
                'delay' => 'Après un délai',
                'scroll' => 'Au défilement',
                'exit' => 'Avant de partir',
                'inactivity' => 'Après un moment sans activité',
            ],
        ],
        'manual_example' => [
            'display' => 'Exemple',
            'instructions' => 'Remplacez « slug » par l\'identifiant de cette pop-up.',
        ],
        'delay_seconds' => [
            'display' => 'Délai (secondes)',
            'instructions' => '0 : dès l\'arrivée sur la page.',
        ],
        'scroll_percent' => ['display' => 'Défilement (% de la page)'],
        'inactivity_seconds' => ['display' => 'Sans activité depuis (secondes)'],
        'pages_mode' => [
            'display' => 'Afficher sur',
            'options' => ['all' => 'Tout le site', 'only' => 'Seulement certaines pages', 'except' => 'Tout le site sauf certaines pages'],
        ],
        'pages' => ['display' => 'Pages'],
        'include_children' => ['display' => 'Avec leurs sous-pages'],
        'target_collections' => [
            'display' => 'Collections entières',
            'instructions' => 'Par exemple toutes les actualités.',
        ],
        'url_patterns' => [
            'display' => 'Adresses',
            'instructions' => 'Une par ligne. `*` remplace n\'importe quelle suite de caractères, par exemple `/blog/*`.',
        ],
        'devices' => [
            'display' => 'Appareils',
            'instructions' => 'Mobile : écran de moins de 768 px de large.',
            'options' => ['all' => 'Tous', 'desktop' => 'Ordinateurs', 'mobile' => 'Mobiles'],
        ],
        'visitors' => [
            'display' => 'Visiteurs',
            'instructions' => 'Nouveau : première visite du site depuis ce navigateur.',
            'options' => ['all' => 'Tous', 'new' => 'Nouveaux', 'returning' => 'Déjà venus'],
        ],
        'min_pages' => [
            'display' => 'À partir de la page n°',
            'instructions' => '1 : dès la première page de la visite ; 3 : à la troisième page vue.',
        ],
        'url_param' => [
            'display' => 'Seulement si l\'adresse contient',
            'instructions' => 'Pour une campagne, par exemple `utm_source=newsletter`. Retenu pendant toute la visite.',
        ],
        'priority_notice' => ['display' => 'Priorité'],
        'starts_at' => ['display' => 'Début'],
        'ends_at' => ['display' => 'Fin'],
        'after_close' => [
            'display' => 'Après une fermeture',
            'options' => [
                'every_page' => 'Revient à chaque page',
                'next_visit' => 'Revient à la visite suivante',
                'days' => 'Revient après quelques jours',
                'never' => 'Ne revient plus',
            ],
        ],
        'close_days' => ['display' => 'Nombre de jours'],
        'after_action' => [
            'display' => 'Après une action',
            'instructions' => 'Action : clic sur un bouton ou un lien de la pop-up qui mène à une page, ou envoi du formulaire.',
        ],
        'action_days' => ['display' => 'Nombre de jours'],
        'max_views' => [
            'display' => 'Nombre d\'affichages au plus',
            'instructions' => '0 : pas de limite. Compté pour chaque visiteur, toutes ouvertures comprises.',
        ],
        'reset_seen' => [
            'display' => 'Réafficher à tout le monde',
            'instructions' => 'Après un changement important : les visiteurs qui l\'ont déjà vue la reverront. Se décoche tout seul à l\'enregistrement.',
        ],
        'stats_report' => ['display' => 'Chiffres de la pop-up'],
        'reset_stats' => [
            'display' => 'Remettre les statistiques à zéro',
            'instructions' => 'Par exemple après vos propres essais, avant le lancement. Les chiffres sont effacés à l\'enregistrement, la case se décoche toute seule.',
        ],
    ],

    // Onglet Statistiques et widget « popups » du tableau de bord (Stats\Report).
    'stats' => [
        'period' => 'Période',
        'opens' => 'Affichages',
        'closes' => 'Fermetures',
        'actions' => 'Actions',
        'forms' => 'Formulaires envoyés',
        'rate' => 'Taux d\'action',
        'rate_help' => 'Actions et formulaires envoyés, rapportés aux affichages.',
        'days' => ':days derniers jours',
        'since' => 'Depuis le :date',
        'total' => 'Depuis le début',
        'empty' => 'Pas encore de chiffres : ils apparaissent dès les premiers affichages.',
        'new' => 'Les chiffres apparaîtront une fois la pop-up enregistrée et affichée sur le site.',
        'disabled' => 'Statistiques coupées (POPUPS_STATS=false dans le .env) : rien n\'est compté.',
        'percent' => ':value %',
        'thousands' => ' ',
        'widget_title' => 'Pop-ups : :days derniers jours',
        'widget_popup' => 'Pop-up',
        'widget_status' => 'État',
        'published' => 'Publiée',
        'draft' => 'Brouillon',
        'widget_empty' => 'Aucune pop-up pour ce site.',
        'widget_all' => 'Toutes les pop-ups',
    ],

    // Avertissement de la colonne de droite : d'autres pop-ups passent avant celle-ci (Priority).
    'priority' => [
        'title' => 'D\'autres pop-ups passent avant celle-ci',
        'intro' => 'Une seule pop-up s\'ouvre toute seule par page : la plus haute de la liste qui remplit ses conditions. Ces pop-ups sont plus haut et visent aussi certaines de ses pages :',
        'help' => 'Sur ces pages, celle-ci ne s\'ouvre toute seule que si les précédentes ne le peuvent pas (autre appareil, période, déjà fermées par le visiteur…). Pour qu\'elle passe avant, faites-la remonter dans la liste. D\'après les réglages enregistrés.',
        'list' => 'Ouvrir la liste des pop-ups',
        'quoted' => '« :name »',
        // Avant la liste des pages (espace insécable devant le deux-points en français).
        'colon' => "\u{00A0}:",
        'all_pages' => 'toutes les pages',
        'all_but' => 'toutes les pages sauf :pages',
        'and_more' => ':pages et :count autre page|:pages et :count autres pages',
        'and_others' => ':pages et d\'autres pages',
        'conditions' => [
            'mobile' => 'sur mobile',
            'desktop' => 'sur ordinateur',
            'new' => 'nouveaux visiteurs',
            'returning' => 'visiteurs qui reviennent',
            'min_pages' => 'à partir de la page :count de la visite',
            'param' => 'adresse avec :param',
        ],
    ],

    'validation' => [
        'contrast' => 'Le texte est difficile à lire sur cette couleur (contraste :ratio:1). Il faut au moins :min:1.',
        'close_contrast' => 'La croix est difficile à voir sur ce fond (contraste :ratio:1). Il faut au moins :min:1.',
        'decimal_separator' => ',',
    ],

];
