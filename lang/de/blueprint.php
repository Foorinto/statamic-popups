<?php

// Beschriftungen und Hilfetexte der Pop-up-Einstellungen im CP (PopupBlueprint).

return [

    'title' => 'Pop-up',

    'tabs' => [
        'content' => 'Inhalt',
        'appearance' => 'Darstellung',
        'trigger' => 'Auslöser',
        'targeting' => 'Ausrichtung',
        'frequency' => 'Häufigkeit',
        'stats' => 'Statistik',
        // Colonne de droite (statut, adresse…) ; un onglet sur un écran étroit.
        'sidebar' => 'Veröffentlichung',
    ],

    'sections' => [
        'text' => ['display' => 'Text'],
        'media' => ['display' => 'Bild oder Video'],
        'buttons' => [
            'display' => 'Schaltflächen',
            'instructions' => 'Höchstens zwei. Ein Klick auf eine Schaltfläche, die zu einer Seite führt, zählt als Aktion (siehe Reiter „Häufigkeit“).',
        ],
        'form' => [
            'display' => 'Formular',
            'instructions' => 'Optional: ein Statamic-Formular im Pop-up, zum Beispiel für die Anmeldung zum Newsletter. Ein Absenden zählt als Aktion.',
        ],
        'footnote' => ['display' => 'Unterer Rand des Pop-ups'],
        'shape' => ['display' => 'Form und Größe'],
        'colors' => [
            'display' => 'Farben',
            'instructions' => 'Zu blasser Text auf seinem Hintergrund wird abgelehnt: Er muss für alle lesbar bleiben (Kontrast von mindestens 4,5:1).',
        ],
        'close' => [
            'display' => 'Schließen-Schaltfläche',
            'instructions' => 'Das Kreuz oben rechts. Es ist immer sichtbar: Jeder muss das Pop-up schließen können.',
        ],
        'finish' => ['display' => 'Feinschliff'],
        'auto' => [
            'display' => 'Automatisches Öffnen',
            'instructions' => 'Mehrere Auswahlen: Das Pop-up öffnet sich bei dem, was zuerst eintritt. Keine Auswahl: Es öffnet sich nur per Klick auf eine Schaltfläche der Website (siehe unten).',
        ],
        'manual' => [
            'display' => 'Öffnen über eine Schaltfläche der Website',
            'instructions' => 'Ein Pop-up lässt sich immer per Klick auf einen Link oder eine Schaltfläche der Website öffnen, zusätzlich zum oder statt des automatischen Öffnens. Fügen Sie dazu das Attribut `data-popup="slug"` hinzu, wobei „slug“ die Kennung des Pop-ups ist (rechte Spalte). In einem Seitentext öffnet es auch ein Link auf `#popup-slug`, ebenso eine Adresse, die auf `#popup-slug` endet.',
        ],
        'pages' => [
            'display' => 'Seiten',
            'instructions' => 'Wo sich das Pop-up von selbst öffnet. Eine Schaltfläche oder ein Link der Website öffnet es auf allen Seiten.',
        ],
        'visitors' => [
            'display' => 'Besucher',
            'instructions' => 'Bedingungen für das automatische Öffnen, geprüft im Browser der Besucher.',
        ],
        'period' => [
            'display' => 'Zeitraum',
            'instructions' => 'Leer: keine Begrenzung. Uhrzeit der Website. Außerhalb dieses Zeitraums öffnet sich das Pop-up gar nicht, auch nicht über eine Schaltfläche.',
        ],
        'after' => [
            'display' => 'Nach dem ersten Anzeigen',
            'instructions' => 'Im Browser des Besuchers gespeichert (kein Cookie). Ein Besuch endet nach 30 Minuten ohne Seitenaufruf. Gilt für das automatische Öffnen: Eine Schaltfläche oder ein Link der Website öffnet das Pop-up immer.',
        ],
        'limits' => [
            'display' => 'Grenzen und Priorität',
            'instructions' => 'Pro Seite öffnet sich nur ein Pop-up von selbst: das oberste in der Liste der Pop-ups (zum Umsortieren verschieben) unter denen, die diesem Besucher noch angezeigt werden dürfen.',
        ],
        'stats' => [
            'display' => 'Zahlen',
            'instructions' => 'Auf dem Server gezählt, ohne Cookies oder personenbezogene Daten: Man weiß, wie oft das Pop-up angezeigt wurde, nicht wer es gesehen hat. Wer es erneut sieht, zählt bei jeder Anzeige. Die Vorschau im CP zählt nicht.',
        ],
    ],

    'fields' => [
        'no_container' => 'Es ist kein Medienordner eingerichtet: Legen Sie einen an (CP › Medien), um ein Bild oder Video hinzuzufügen.',
        'title' => [
            'display' => 'Name',
            'instructions' => 'Um es in der Liste wiederzufinden. Besucher sehen ihn nicht.',
        ],
        'heading' => [
            'display' => 'Titel',
            'instructions' => 'Oben im Pop-up angezeigt. Leer: kein Titel.',
        ],
        'description' => ['display' => 'Beschreibung'],
        'media_type' => [
            'display' => 'Medium',
            'options' => ['none' => 'Keines', 'image' => 'Bild', 'video' => 'Video'],
        ],
        'image' => [
            'display' => 'Bild',
            'instructions' => 'Der Alternativtext ist der des Bildes in den Medien: Bitte ausfüllen.',
        ],
        'video_source' => [
            'display' => 'Videoquelle',
            'options' => ['file' => 'Datei (MP4 oder WebM)', 'embed' => 'YouTube oder Vimeo'],
        ],
        'video_file' => ['display' => 'Videodatei'],
        'video_url' => [
            'display' => 'Adresse des Videos',
            'instructions' => 'YouTube und Vimeo setzen Tracker: Das Video wird erst geladen, wenn der Besucher auf Abspielen klickt.',
        ],
        'video_poster' => [
            'display' => 'Vorschaubild',
            'instructions' => 'Vor der Wiedergabe angezeigt.',
        ],
        'video_autoplay' => [
            'display' => 'Automatische Wiedergabe',
            'instructions' => 'Immer ohne Ton, und abgeschaltet, wenn der Besucher weniger Bewegung wünscht.',
        ],
        'media_position' => [
            'display' => 'Position des Mediums',
            'instructions' => 'Links oder rechts: Auf dem Handy rückt das Medium nach oben. Hintergrund: nur Bilder.',
            'options' => ['top' => 'Oben', 'left' => 'Links', 'right' => 'Rechts', 'background' => 'Hintergrund'],
        ],
        'media_height' => [
            'display' => 'Bildhöhe (px)',
            'instructions' => 'Leer: Das Bild behält seine Proportionen. Sonst wird es um seinen Fokuspunkt zugeschnitten (in den Medien einstellbar). Auf einem kleinen Bildschirm nie mehr als 60 % seiner Höhe.',
        ],
        'buttons' => [
            'display' => 'Schaltflächen',
            'add_row' => 'Schaltfläche hinzufügen',
            'fields' => [
                'label' => ['display' => 'Text der Schaltfläche'],
                'action' => [
                    'display' => 'Aktion',
                    'options' => ['link' => 'Eine Seite öffnen', 'close' => 'Pop-up schließen'],
                ],
                'url' => ['display' => 'Seite oder Adresse'],
                'new_tab' => ['display' => 'In einem neuen Tab'],
                'style' => [
                    'display' => 'Stil',
                    'options' => ['primary' => 'Primär', 'secondary' => 'Sekundär', 'custom' => 'Eigene Farben'],
                ],
                'custom_background' => [
                    'display' => 'Farbe der Schaltfläche',
                    'instructions' => 'Klicken Sie auf das Farbfeld, um eine beliebige Farbe zu wählen, oder geben Sie ihren Code ein (#c0392b).',
                ],
                'custom_text_color' => [
                    'display' => 'Textfarbe',
                    'instructions' => 'Lesbar auf der Farbe der Schaltfläche (Kontrast von mindestens 4,5:1).',
                ],
            ],
        ],
        'form_handle' => ['display' => 'Formular'],
        'form_submit' => [
            'display' => 'Text der Senden-Schaltfläche',
            'instructions' => 'Leer: der ausgegraute Text, in der Sprache der Website.',
        ],
        'form_success' => [
            'display' => 'Nachricht nach dem Absenden',
            'instructions' => 'Leer: der ausgegraute Text, in der Sprache der Website.',
        ],
        'footnote' => [
            'display' => 'Kleingedrucktes',
            'instructions' => 'Zum Beispiel ein Hinweis oder ein Link zur Datenschutzerklärung.',
        ],
        'format' => [
            'display' => 'Form',
            'options' => ['modal' => 'Zentriertes Fenster', 'corner' => 'In einer Ecke', 'bar' => 'Leiste', 'fullscreen' => 'Vollbild'],
        ],
        'corner_position' => [
            'display' => 'Ecke',
            'options' => ['bottom_right' => 'Unten rechts', 'bottom_left' => 'Unten links', 'top_right' => 'Oben rechts', 'top_left' => 'Oben links'],
        ],
        'bar_position' => [
            'display' => 'Position der Leiste',
            'options' => ['bottom' => 'Unten', 'top' => 'Oben'],
        ],
        'size' => [
            'display' => 'Breite',
            'instructions' => 'Ohne Wirkung bei einer Leiste oder im Vollbild.',
            'options' => ['small' => 'Schmal', 'medium' => 'Mittel', 'large' => 'Breit', 'custom' => 'Eigene'],
        ],
        'width' => ['display' => 'Eigene Breite (px)'],
        'padding' => [
            'display' => 'Innenabstand',
            'options' => ['compact' => 'Eng', 'normal' => 'Normal', 'spacious' => 'Großzügig'],
        ],
        'text_align' => [
            'display' => 'Textausrichtung',
            'options' => ['left' => 'Links', 'center' => 'Zentriert'],
        ],
        'background_color' => ['display' => 'Farbe des Fensters'],
        'text_color' => ['display' => 'Textfarbe'],
        'button_color' => ['display' => 'Farbe der primären Schaltflächen'],
        'button_text_color' => [
            'display' => 'Text der primären Schaltflächen',
            'instructions' => 'Sekundäre Schaltflächen übernehmen die Textfarbe.',
        ],
        'overlay' => [
            'display' => 'Abdunkelung hinter dem Pop-up',
            'instructions' => 'Dunkelt die Website ab, um die Aufmerksamkeit auf das Pop-up zu lenken.',
        ],
        'overlay_color' => ['display' => 'Farbe der Abdunkelung'],
        'overlay_opacity' => ['display' => 'Deckkraft der Abdunkelung (%)'],
        'overlay_blur' => ['display' => 'Unschärfe der Website dahinter (px)'],
        'close_style' => [
            'display' => 'Form',
            'instructions' => 'Nur Kreuz: Ein leichter Schein hält es auf einem Bild sichtbar.',
            'options' => ['circle' => 'Rund', 'square' => 'Eckig', 'plain' => 'Nur Kreuz'],
        ],
        'close_size' => [
            'display' => 'Größe',
            'options' => ['small' => 'Klein', 'medium' => 'Mittel', 'large' => 'Groß'],
        ],
        'close_colors' => [
            'display' => 'Eigene Farben',
            'instructions' => 'Aus: Das Kreuz übernimmt die Textfarbe und sein Hintergrund die Fensterfarbe.',
        ],
        'close_color' => [
            'display' => 'Farbe des Kreuzes',
            'instructions' => 'Es muss sich von seinem Hintergrund abheben (Kontrast von mindestens 3:1).',
        ],
        'close_background' => ['display' => 'Hintergrund der Schaltfläche'],
        'corners' => [
            'display' => 'Ecken',
            'options' => ['square' => 'Eckig', 'rounded' => 'Abgerundet'],
        ],
        'radius' => [
            'display' => 'Rundung',
            'options' => ['small' => 'Leicht', 'medium' => 'Mittel', 'large' => 'Stark'],
        ],
        'shadow' => [
            'display' => 'Schatten',
            'options' => ['none' => 'Keiner', 'light' => 'Leicht', 'strong' => 'Deutlich'],
        ],
        'animation' => [
            'display' => 'Öffnungsanimation',
            'instructions' => 'Abgeschaltet, wenn der Besucher weniger Bewegung wünscht.',
            'options' => ['fade' => 'Einblenden', 'zoom' => 'Zoom', 'slide' => 'Hineingleiten', 'none' => 'Keine'],
        ],
        'close_on_overlay' => [
            'display' => 'Durch Klick daneben schließen',
            'instructions' => 'Die Escape-Taste und die Schließen-Schaltfläche funktionieren immer.',
        ],
        'css_class' => [
            'display' => 'CSS-Klasse',
            'instructions' => 'Für Entwickler: wird dem Fenster hinzugefügt, für eine eigene Gestaltung.',
        ],
        'triggers' => [
            'display' => 'Öffnen',
            'instructions' => 'Was zuerst eintritt, öffnet das Pop-up. Nichts angekreuzt: nur über eine Schaltfläche oder einen Link der Website. „Vor dem Verlassen“: am Computer, wenn die Maus das Fenster nach oben verlässt; auf dem Handy ohne Wirkung.',
            'options' => [
                'delay' => 'Nach einer Verzögerung',
                'scroll' => 'Beim Scrollen',
                'exit' => 'Vor dem Verlassen',
                'inactivity' => 'Nach einer Weile ohne Aktivität',
            ],
        ],
        'manual_example' => [
            'display' => 'Beispiel',
            'instructions' => 'Ersetzen Sie „slug“ durch die Kennung dieses Pop-ups.',
        ],
        'delay_seconds' => [
            'display' => 'Verzögerung (Sekunden)',
            'instructions' => '0: sofort beim Aufrufen der Seite.',
        ],
        'scroll_percent' => ['display' => 'Scrollen (% der Seite)'],
        'inactivity_seconds' => ['display' => 'Ohne Aktivität seit (Sekunden)'],
        'pages_mode' => [
            'display' => 'Anzeigen auf',
            'options' => ['all' => 'Der ganzen Website', 'only' => 'Nur bestimmten Seiten', 'except' => 'Der ganzen Website außer bestimmten Seiten'],
        ],
        'pages' => ['display' => 'Seiten'],
        'include_children' => ['display' => 'Mit ihren Unterseiten'],
        'target_collections' => [
            'display' => 'Ganze Sammlungen',
            'instructions' => 'Zum Beispiel alle Neuigkeiten.',
        ],
        'url_patterns' => [
            'display' => 'Adressen',
            'instructions' => 'Eine pro Zeile. `*` steht für eine beliebige Zeichenfolge, zum Beispiel `/blog/*`.',
        ],
        'devices' => [
            'display' => 'Geräte',
            'instructions' => 'Handy: Bildschirm schmaler als 768 px.',
            'options' => ['all' => 'Alle', 'desktop' => 'Computer', 'mobile' => 'Handys'],
        ],
        'visitors' => [
            'display' => 'Besucher',
            'instructions' => 'Neu: erster Besuch der Website mit diesem Browser.',
            'options' => ['all' => 'Alle', 'new' => 'Neue', 'returning' => 'Wiederkehrende'],
        ],
        'min_pages' => [
            'display' => 'Ab Seite Nr.',
            'instructions' => '1: ab der ersten Seite des Besuchs; 3: auf der dritten aufgerufenen Seite.',
        ],
        'url_param' => [
            'display' => 'Nur wenn die Adresse enthält',
            'instructions' => 'Für eine Kampagne, zum Beispiel `utm_source=newsletter`. Gilt für den ganzen Besuch.',
        ],
        'priority_notice' => ['display' => 'Priorität'],
        'starts_at' => ['display' => 'Beginn'],
        'ends_at' => ['display' => 'Ende'],
        'after_close' => [
            'display' => 'Nach dem Schließen',
            'options' => [
                'every_page' => 'Kommt auf jeder Seite wieder',
                'next_visit' => 'Kommt beim nächsten Besuch wieder',
                'days' => 'Kommt nach einigen Tagen wieder',
                'never' => 'Kommt nicht wieder',
            ],
        ],
        'close_days' => ['display' => 'Anzahl der Tage'],
        'after_action' => [
            'display' => 'Nach einer Aktion',
            'instructions' => 'Aktion: ein Klick auf eine Schaltfläche oder einen Link im Pop-up, der zu einer Seite führt, oder das Absenden des Formulars.',
        ],
        'action_days' => ['display' => 'Anzahl der Tage'],
        'max_views' => [
            'display' => 'Höchstzahl der Anzeigen',
            'instructions' => '0: keine Begrenzung. Für jeden Besucher gezählt, jedes Öffnen eingeschlossen.',
        ],
        'reset_seen' => [
            'display' => 'Allen erneut anzeigen',
            'instructions' => 'Nach einer wichtigen Änderung: Besucher, die es schon gesehen haben, sehen es erneut. Wird beim Speichern automatisch abgewählt.',
        ],
        'stats_report' => ['display' => 'Zahlen des Pop-ups'],
        'reset_stats' => [
            'display' => 'Statistik zurücksetzen',
            'instructions' => 'Zum Beispiel nach Ihren eigenen Tests, vor dem Start. Die Zahlen werden beim Speichern gelöscht, der Schalter schaltet sich selbst aus.',
        ],
    ],

    // Onglet Statistiques et widget « popups » du tableau de bord (Stats\Report).
    'stats' => [
        'period' => 'Zeitraum',
        'opens' => 'Anzeigen',
        'closes' => 'Schließungen',
        'actions' => 'Aktionen',
        'forms' => 'Gesendete Formulare',
        'rate' => 'Aktionsrate',
        'rate_help' => 'Aktionen und gesendete Formulare im Verhältnis zu den Anzeigen.',
        'days' => 'Letzte :days Tage',
        'since' => 'Seit :date',
        'total' => 'Seit Beginn',
        'empty' => 'Noch keine Zahlen: Sie erscheinen mit den ersten Anzeigen.',
        'new' => 'Die Zahlen erscheinen, sobald das Pop-up gespeichert und auf der Website angezeigt wird.',
        'disabled' => 'Statistik ausgeschaltet (POPUPS_STATS=false in der .env): Es wird nichts gezählt.',
        'percent' => ':value %',
        'thousands' => '.',
        'widget_title' => 'Pop-ups: letzte :days Tage',
        'widget_popup' => 'Pop-up',
        'widget_status' => 'Status',
        'published' => 'Veröffentlicht',
        'draft' => 'Entwurf',
        'widget_empty' => 'Kein Pop-up für diese Website.',
        'widget_all' => 'Alle Pop-ups',
    ],

    // Hinweis in der rechten Spalte: andere Pop-ups kommen vor diesem (Priority).
    'priority' => [
        'title' => 'Andere Pop-ups kommen vor diesem',
        'intro' => 'Pro Seite öffnet sich nur ein Pop-up von selbst: das oberste in der Liste, das seine Bedingungen erfüllt. Diese Pop-ups stehen weiter oben und zielen ebenfalls auf einige seiner Seiten:',
        'help' => 'Auf diesen Seiten öffnet sich dieses nur von selbst, wenn die oberen es nicht können (anderes Gerät, Zeitraum, vom Besucher bereits geschlossen…). Damit es zuerst kommt, verschieben Sie es in der Liste nach oben. Nach den gespeicherten Einstellungen.',
        'list' => 'Liste der Pop-ups öffnen',
        'quoted' => '„:name“',
        'colon' => ':',
        'all_pages' => 'alle Seiten',
        'all_but' => 'alle Seiten außer :pages',
        'and_more' => ':pages und :count weitere Seite|:pages und :count weitere Seiten',
        'and_others' => ':pages und weitere Seiten',
        'conditions' => [
            'mobile' => 'auf Handys',
            'desktop' => 'auf Computern',
            'new' => 'neue Besucher',
            'returning' => 'wiederkehrende Besucher',
            'min_pages' => 'ab Seite :count des Besuchs',
            'param' => 'Adresse mit :param',
        ],
    ],

    'validation' => [
        'contrast' => 'Der Text ist auf dieser Farbe schwer lesbar (Kontrast :ratio:1). Nötig sind mindestens :min:1.',
        'close_contrast' => 'Das Kreuz ist auf diesem Hintergrund schwer zu erkennen (Kontrast :ratio:1). Nötig sind mindestens :min:1.',
        'decimal_separator' => ',',
    ],

];
