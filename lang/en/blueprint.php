<?php

// Labels and help texts of a popup's settings in the CP (PopupBlueprint).

return [

    'title' => 'Popup',

    'tabs' => [
        'content' => 'Content',
        'appearance' => 'Appearance',
        'trigger' => 'Trigger',
        'targeting' => 'Targeting',
        'frequency' => 'Frequency',
        'stats' => 'Statistics',
        // Colonne de droite (statut, adresse…) ; un onglet sur un écran étroit.
        'sidebar' => 'Publishing',
    ],

    'sections' => [
        'text' => ['display' => 'Text'],
        'media' => ['display' => 'Image or video'],
        'buttons' => [
            'display' => 'Buttons',
            'instructions' => 'Two at most. A click on a button that leads to a page counts as an action (see the Frequency tab).',
        ],
        'form' => [
            'display' => 'Form',
            'instructions' => 'Optional: a Statamic form inside the popup, for example a newsletter sign-up. A submission counts as an action.',
        ],
        'footnote' => ['display' => 'Bottom of the popup'],
        'shape' => ['display' => 'Shape and size'],
        'colors' => [
            'display' => 'Colours',
            'instructions' => 'Text that is too faint on its background is refused: it must stay readable for everyone (contrast of at least 4.5:1).',
        ],
        'close' => [
            'display' => 'Close button',
            'instructions' => 'The cross in the top right corner. It is always shown: everyone must be able to close the popup.',
        ],
        'finish' => ['display' => 'Finishing touches'],
        'auto' => [
            'display' => 'Automatic opening',
            'instructions' => 'Several choices: the popup opens on whichever happens first. No choice: it only opens when a button on the site is clicked (see below).',
        ],
        'manual' => [
            'display' => 'Opening from a button on the site',
            'instructions' => 'A popup can always be opened by clicking a link or button on the site, in addition to or instead of opening automatically. Just add the attribute `data-popup="slug"`, where "slug" is the popup\'s identifier (right-hand column). In page text, a link to `#popup-slug` opens it too, as does an address ending in `#popup-slug`.',
        ],
        'pages' => [
            'display' => 'Pages',
            'instructions' => 'Where the popup opens on its own. A button or link on the site opens it on every page.',
        ],
        'visitors' => [
            'display' => 'Visitors',
            'instructions' => 'Conditions for opening automatically, checked in the visitor\'s browser.',
        ],
        'period' => [
            'display' => 'Period',
            'instructions' => 'Empty: no limit. Site time. Outside this period, the popup does not open at all, not even from a button.',
        ],
        'after' => [
            'display' => 'Once seen',
            'instructions' => 'Remembered in the visitor\'s browser (no cookie). A visit ends after 30 minutes without a page view. Applies to automatic opening: a button or link on the site always opens the popup.',
        ],
        'limits' => [
            'display' => 'Limits and priority',
            'instructions' => 'Only one popup opens by itself on a page: the highest in the list of popups (drag them to reorder) among those that can still be shown to this visitor.',
        ],
        'stats' => [
            'display' => 'Figures',
            'instructions' => 'Counted on the server, without cookies or personal data: we know how many times the pop-up was shown, not who saw it. A visitor who sees it again counts each time. The CP preview does not count.',
        ],
    ],

    'fields' => [
        'no_container' => 'No asset container is set up: create one (CP › Assets) to add an image or a video.',
        'title' => [
            'display' => 'Name',
            'instructions' => 'To find it in the list. Visitors don\'t see it.',
        ],
        'heading' => [
            'display' => 'Title',
            'instructions' => 'Shown at the top of the popup. Empty: no title.',
        ],
        'description' => ['display' => 'Description'],
        'media_type' => [
            'display' => 'Media',
            'options' => ['none' => 'None', 'image' => 'Image', 'video' => 'Video'],
        ],
        'image' => [
            'display' => 'Image',
            'instructions' => 'The alternative text is the image\'s own, in the assets: remember to fill it in.',
        ],
        'video_source' => [
            'display' => 'Video source',
            'options' => ['file' => 'File (MP4 or WebM)', 'embed' => 'YouTube or Vimeo'],
        ],
        'video_file' => ['display' => 'Video file'],
        'video_url' => [
            'display' => 'Video address',
            'instructions' => 'YouTube and Vimeo set trackers: the video only loads when the visitor clicks play.',
        ],
        'video_poster' => [
            'display' => 'Poster image',
            'instructions' => 'Shown before playback.',
        ],
        'video_autoplay' => [
            'display' => 'Autoplay',
            'instructions' => 'Always muted, and turned off when the visitor has asked for less motion.',
        ],
        'media_position' => [
            'display' => 'Media position',
            'instructions' => 'On the left or right, the media moves above on mobile. Background: image only.',
            'options' => ['top' => 'Above', 'left' => 'Left', 'right' => 'Right', 'background' => 'Background'],
        ],
        'media_height' => [
            'display' => 'Image height (px)',
            'instructions' => 'Empty: the image keeps its proportions. Otherwise it is cropped around its focal point (set in the assets). On a small screen, never more than 60% of its height.',
        ],
        'buttons' => [
            'display' => 'Buttons',
            'add_row' => 'Add a button',
            'fields' => [
                'label' => ['display' => 'Button text'],
                'action' => [
                    'display' => 'Action',
                    'options' => ['link' => 'Open a page', 'close' => 'Close the popup'],
                ],
                'url' => ['display' => 'Page or address'],
                'new_tab' => ['display' => 'In a new tab'],
                'style' => [
                    'display' => 'Style',
                    'options' => ['primary' => 'Primary', 'secondary' => 'Secondary', 'custom' => 'Custom'],
                ],
                'custom_background' => [
                    'display' => 'Button colour',
                    'instructions' => 'Click the swatch to pick any colour, or type its code (#c0392b).',
                ],
                'custom_text_color' => [
                    'display' => 'Text colour',
                    'instructions' => 'Readable on the button colour (contrast of at least 4.5:1).',
                ],
            ],
        ],
        'form_handle' => ['display' => 'Form'],
        'form_submit' => [
            'display' => 'Submit button text',
            'instructions' => 'Empty: the greyed-out text, in the site\'s language.',
        ],
        'form_success' => [
            'display' => 'Message after sending',
            'instructions' => 'Empty: the greyed-out text, in the site\'s language.',
        ],
        'footnote' => [
            'display' => 'Small print',
            'instructions' => 'A notice or a link to the privacy policy, for example.',
        ],
        'format' => [
            'display' => 'Shape',
            'options' => ['modal' => 'Centred window', 'corner' => 'In a corner', 'bar' => 'Bar', 'fullscreen' => 'Full screen'],
        ],
        'corner_position' => [
            'display' => 'Corner',
            'options' => ['bottom_right' => 'Bottom right', 'bottom_left' => 'Bottom left', 'top_right' => 'Top right', 'top_left' => 'Top left'],
        ],
        'bar_position' => [
            'display' => 'Bar position',
            'options' => ['bottom' => 'Bottom', 'top' => 'Top'],
        ],
        'size' => [
            'display' => 'Width',
            'instructions' => 'No effect on a bar or full screen.',
            'options' => ['small' => 'Small', 'medium' => 'Medium', 'large' => 'Large', 'custom' => 'Custom'],
        ],
        'width' => ['display' => 'Custom width (px)'],
        'padding' => [
            'display' => 'Inner spacing',
            'options' => ['compact' => 'Compact', 'normal' => 'Normal', 'spacious' => 'Spacious'],
        ],
        'text_align' => [
            'display' => 'Text alignment',
            'options' => ['left' => 'Left', 'center' => 'Centred'],
        ],
        'background_color' => ['display' => 'Window colour'],
        'text_color' => ['display' => 'Text colour'],
        'button_color' => ['display' => 'Primary button colour'],
        'button_text_color' => [
            'display' => 'Primary button text',
            'instructions' => 'Secondary buttons use the text colour.',
        ],
        'overlay' => [
            'display' => 'Overlay behind the popup',
            'instructions' => 'Darkens the site to draw attention to the popup.',
        ],
        'overlay_color' => ['display' => 'Overlay colour'],
        'overlay_opacity' => ['display' => 'Overlay opacity (%)'],
        'overlay_blur' => ['display' => 'Blur of the site behind (px)'],
        'close_style' => [
            'display' => 'Shape',
            'instructions' => 'Cross only: a faint halo keeps it visible on an image.',
            'options' => ['circle' => 'Round', 'square' => 'Square', 'plain' => 'Cross only'],
        ],
        'close_size' => [
            'display' => 'Size',
            'options' => ['small' => 'Small', 'medium' => 'Medium', 'large' => 'Large'],
        ],
        'close_colors' => [
            'display' => 'Own colours',
            'instructions' => 'Off: the cross takes the text colour and its background the window colour.',
        ],
        'close_color' => [
            'display' => 'Cross colour',
            'instructions' => 'It must stand out from its background (contrast of at least 3:1).',
        ],
        'close_background' => ['display' => 'Button background'],
        'corners' => [
            'display' => 'Corners',
            'options' => ['square' => 'Square', 'rounded' => 'Rounded'],
        ],
        'radius' => [
            'display' => 'Rounding',
            'options' => ['small' => 'Slight', 'medium' => 'Medium', 'large' => 'Strong'],
        ],
        'shadow' => [
            'display' => 'Shadow',
            'options' => ['none' => 'None', 'light' => 'Light', 'strong' => 'Strong'],
        ],
        'animation' => [
            'display' => 'Opening animation',
            'instructions' => 'Turned off when the visitor has asked for less motion.',
            'options' => ['fade' => 'Fade', 'zoom' => 'Zoom', 'slide' => 'Slide', 'none' => 'None'],
        ],
        'close_on_overlay' => [
            'display' => 'Close by clicking outside',
            'instructions' => 'The Escape key and the close button always work.',
        ],
        'css_class' => [
            'display' => 'CSS class',
            'instructions' => 'For developers: added to the window, for custom styling.',
        ],
        'triggers' => [
            'display' => 'Open',
            'instructions' => 'The first one to happen opens the popup. Nothing checked: only through a button or link on the site. "Before leaving": on desktop, when the mouse leaves the window through the top; no effect on mobile.',
            'options' => [
                'delay' => 'After a delay',
                'scroll' => 'On scroll',
                'exit' => 'Before leaving',
                'inactivity' => 'After a moment of inactivity',
            ],
        ],
        'manual_example' => [
            'display' => 'Example',
            'instructions' => 'Replace "slug" with this popup\'s identifier.',
        ],
        'delay_seconds' => [
            'display' => 'Delay (seconds)',
            'instructions' => '0: as soon as the page loads.',
        ],
        'scroll_percent' => ['display' => 'Scroll (% of the page)'],
        'inactivity_seconds' => ['display' => 'Inactive for (seconds)'],
        'pages_mode' => [
            'display' => 'Show on',
            'options' => ['all' => 'The whole site', 'only' => 'Only some pages', 'except' => 'The whole site except some pages'],
        ],
        'pages' => ['display' => 'Pages'],
        'include_children' => ['display' => 'Including their sub-pages'],
        'target_collections' => [
            'display' => 'Whole collections',
            'instructions' => 'For example all news articles.',
        ],
        'url_patterns' => [
            'display' => 'Addresses',
            'instructions' => 'One per line. `*` stands for any sequence of characters, for example `/blog/*`.',
        ],
        'devices' => [
            'display' => 'Devices',
            'instructions' => 'Mobile: screen narrower than 768 px.',
            'options' => ['all' => 'All', 'desktop' => 'Desktop', 'mobile' => 'Mobile'],
        ],
        'visitors' => [
            'display' => 'Visitors',
            'instructions' => 'New: first visit to the site from this browser.',
            'options' => ['all' => 'All', 'new' => 'New', 'returning' => 'Returning'],
        ],
        'min_pages' => [
            'display' => 'From page number',
            'instructions' => '1: from the first page of the visit; 3: on the third page viewed.',
        ],
        'url_param' => [
            'display' => 'Only if the address contains',
            'instructions' => 'For a campaign, for example `utm_source=newsletter`. Remembered for the whole visit.',
        ],
        'priority_notice' => ['display' => 'Priority'],
        'starts_at' => ['display' => 'Start'],
        'ends_at' => ['display' => 'End'],
        'after_close' => [
            'display' => 'After closing',
            'options' => [
                'every_page' => 'Comes back on every page',
                'next_visit' => 'Comes back on the next visit',
                'days' => 'Comes back after a few days',
                'never' => 'Never comes back',
            ],
        ],
        'close_days' => ['display' => 'Number of days'],
        'after_action' => [
            'display' => 'After an action',
            'instructions' => 'Action: a click on a button or link in the popup that leads to a page, or a form submission.',
        ],
        'action_days' => ['display' => 'Number of days'],
        'max_views' => [
            'display' => 'Maximum number of displays',
            'instructions' => '0: no limit. Counted for each visitor, every opening included.',
        ],
        'reset_seen' => [
            'display' => 'Show again to everyone',
            'instructions' => 'After a major change: visitors who have already seen it will see it again. Unticks itself on save.',
        ],
        'stats_report' => ['display' => 'Pop-up figures'],
        'reset_stats' => [
            'display' => 'Reset statistics',
            'instructions' => 'For example after your own tests, before launch. Figures are erased on save; the toggle switches itself off.',
        ],
    ],

    // Onglet Statistiques et widget « popups » du tableau de bord (Stats\Report).
    'stats' => [
        'period' => 'Period',
        'opens' => 'Views',
        'closes' => 'Closes',
        'actions' => 'Actions',
        'forms' => 'Forms sent',
        'rate' => 'Action rate',
        'rate_help' => 'Actions and forms sent, relative to views.',
        'days' => 'Last :days days',
        'since' => 'Since :date',
        'total' => 'Since the start',
        'empty' => 'No figures yet: they appear with the first views.',
        'new' => 'Figures will appear once the pop-up is saved and shown on the site.',
        'disabled' => 'Statistics turned off (POPUPS_STATS=false in .env): nothing is counted.',
        'percent' => ':value%',
        'thousands' => ',',
        'widget_title' => 'Pop-ups: last :days days',
        'widget_popup' => 'Pop-up',
        'widget_status' => 'Status',
        'published' => 'Published',
        'draft' => 'Draft',
        'widget_empty' => 'No pop-up for this site.',
        'widget_all' => 'All pop-ups',
    ],

    // Notice in the right-hand column: other popups come before this one (Priority).
    'priority' => [
        'title' => 'Other popups come before this one',
        'intro' => 'Only one popup opens by itself on a page: the highest in the list that meets its conditions. These popups are higher up and also target some of its pages:',
        'help' => 'On these pages, this one only opens by itself when the ones above cannot (other device, period, already closed by the visitor…). To put it first, move it up the list. Based on the saved settings.',
        'list' => 'Open the list of popups',
        'quoted' => '“:name”',
        'colon' => ':',
        'all_pages' => 'all pages',
        'all_but' => 'all pages except :pages',
        'and_more' => ':pages and :count other page|:pages and :count other pages',
        'and_others' => ':pages and other pages',
        'conditions' => [
            'mobile' => 'on mobile',
            'desktop' => 'on desktop',
            'new' => 'new visitors',
            'returning' => 'returning visitors',
            'min_pages' => 'from page :count of the visit',
            'param' => 'address with :param',
        ],
    ],

    'validation' => [
        'contrast' => 'The text is hard to read on this colour (contrast :ratio:1). It needs at least :min:1.',
        'close_contrast' => 'The cross is hard to see on this background (contrast :ratio:1). It needs at least :min:1.',
        'decimal_separator' => '.',
    ],

];
