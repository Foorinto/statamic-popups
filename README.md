# Foorintodev Popups (addon Statamic)

Pop-ups réglables depuis le CP de Statamic 6, sans toucher au code. **Gratuit (licence MIT).**

- **Une pop-up = une entrée** de la collection « Pop-ups » : autant de pop-ups que voulu,
  brouillon ou publiée, droits de Statamic, multisite.
- **Contenu** : titre, texte riche, image ou vidéo (fichier, YouTube, Vimeo), boutons
  (ouvrir une page ou fermer ; principal, secondaire ou à ses propres couleurs), formulaire
  Statamic, petit texte en bas.
- **Apparence** : fenêtre centrée, coin, barre ou plein écran ; largeur, marges, couleurs,
  voile et flou derrière, bouton de fermeture (forme, taille, couleurs), angles, ombre,
  animation. Un texte peu lisible sur sa couleur est refusé (contraste d'au moins 4,5:1),
  une croix peu visible aussi (3:1).
- **Ouverture automatique** après un délai, au défilement, avant de partir ou après un moment
  sans activité ; **ou par un bouton ou un lien du site**.
- **Ciblage** : pages choisies ou exclues (avec leurs sous-pages), collections entières,
  adresses (`/blog/*`), appareil, nouveaux ou anciens visiteurs, page n° X de la visite,
  paramètre d'adresse (`utm_campaign=noel`), dates de début et de fin.
- **Fréquence** : après une fermeture ou après une action (bouton suivi, formulaire envoyé),
  la pop-up revient à chaque page, à la visite suivante, après X jours ou plus jamais ;
  nombre d'affichages au plus ; « Réafficher à tout le monde ».
- **Priorité** : l'ordre de la liste du CP. Une seule pop-up s'ouvre d'elle-même par page,
  jamais par-dessus une autre ni par-dessus le bandeau cookies. Le formulaire prévient quand
  une pop-up plus haute vise les mêmes pages.
- **Aperçu en direct** dans le formulaire du CP, sans enregistrer.
- **Statistiques sans donnée personnelle** : affichages, fermetures, actions, formulaires
  envoyés, taux d'action ; onglet de chaque pop-up et widget du tableau de bord.
- **Compatible avec le cache statique complet** : ce qui dépend du visiteur et du moment se
  décide dans le navigateur.
- **Accessible** : fenêtre `<dialog>` native (focus, Échap, lecteurs d'écran), mouvements
  réduits respectés.
- **Sobre** : JavaScript et CSS sans dépendance ni compilation, chargés seulement s'il y a une
  pop-up publiée ; image et vidéo chargées à l'ouverture ; YouTube et Vimeo seulement au clic.
- **Indépendant du site** : même rendu et même défilement quels que soient le reset CSS, le
  framework (Tailwind…) ou les scripts de défilement du site.
- CP et textes du site en **français, anglais et allemand**.

## Installer

L'addon n'est pas sur Packagist : il s'installe avec Composer depuis son dépôt GitHub
(public).

1. Déclarer le dépôt dans le `composer.json` du projet :
   ```bash
   composer config repositories.foorintodev-popups vcs https://github.com/Foorinto/statamic-popups.git
   ```
2. Installer. Le JavaScript et la CSS sont publiés dans `public/vendor/statamic-popups/` :
   ```bash
   composer require foorintodev/statamic-popups:^1.0
   ```
3. Créer la collection « Pop-ups » (CP › Collections › Pop-ups) :
   ```bash
   php artisan popups:install
   ```
4. Dans le layout, une seule fois, juste avant `</body>` :
   ```antlers
   {{ popups }}
   ```
   Sans pop-up publiée, la balise n'écrit rien (ni CSS ni JavaScript).

Après une mise à jour de l'addon, si le JavaScript ou la CSS ont changé :

```bash
php artisan vendor:publish --tag=statamic-popups --force
```

## Créer une pop-up

CP › Collections › Pop-ups › Créer. Une nouvelle pop-up est un **brouillon** : rien ne
s'affiche sur le site avant de la publier. Le formulaire a six onglets.

| Onglet | Réglages |
|---|---|
| **Contenu** | nom (interne, jamais montré), titre, description, image ou vidéo et sa place (au-dessus, à gauche, à droite, en fond), hauteur de l'image au-dessus, boutons (texte, page à ouvrir ou fermeture, style principal, secondaire ou personnalisé avec sa couleur et celle de son texte), formulaire, petit texte |
| **Apparence** | forme (fenêtre centrée, dans un coin, barre, plein écran), largeur, marges, alignement, couleurs de la fenêtre, du texte et des boutons, voile (couleur, opacité, flou du site derrière), bouton de fermeture (rond, carré ou croix seule ; petit, moyen ou grand ; couleurs de la fenêtre ou à part), fermer en cliquant à côté, angles, ombre, animation, classe CSS |
| **Déclenchement** | ouvrir après un délai, au défilement (% de la page), avant de partir (souris qui quitte la page par le haut, ordinateur seulement), après un moment sans activité ; aucun choix : seulement par un bouton du site |
| **Ciblage** | tout le site, seulement certaines pages, ou tout sauf certaines pages ; appareils ; visiteurs ; à partir de la page n° X ; paramètre d'adresse ; début et fin |
| **Fréquence** | après une fermeture, après une action, nombre d'affichages au plus, « Réafficher à tout le monde » |
| **Statistiques** | chiffres de la pop-up, remise à zéro |

Les images et les vidéos viennent d'un container d'assets (le premier du site, ou celui de
`asset_container`). Les images sont redimensionnées par Glide, jamais agrandies, dans leur
format d'origine. Les SVG et GIF sont gardés tels quels.

**Priorité** : CP › Collections › Pop-ups › Réorganiser. Quand plusieurs pop-ups pourraient
s'ouvrir d'elles-mêmes sur une page, c'est la première de la liste qui l'emporte (une seule
par page). Une pop-up en attente (fréquence, appareil…) laisse sa place à la suivante.

Le formulaire d'une pop-up le signale dans sa colonne de droite : « D'autres pop-ups passent
avant celle-ci », avec pour chacune les pages en commun (« /cours », « toutes les pages sauf
/contact »…) et ses conditions plus étroites (« sur mobile », « nouveaux visiteurs »…). Rien
n'est signalé pour une pop-up sans ouverture automatique (l'ordre ne compte pas pour un bouton),
ni pour des pop-ups qui ne peuvent pas viser le même visiteur au même moment (mobile et
ordinateur, nouveaux et revenus, périodes séparées). Le calcul se fait avec les réglages
enregistrés et compare les pages publiées du site (1 000 au plus) et les adresses écrites sans
`*` ; une adresse avec `*` qui ne correspond à aucune page de Statamic n'est pas vue.

## Ouvrir une pop-up depuis le site

Toute pop-up publiée et dans sa période peut s'ouvrir sur n'importe quelle page, même ciblée
ailleurs et même sans déclencheur. Son identifiant est son **slug** (colonne de droite du
formulaire).

```antlers
<button type="button" data-popup="newsletter">S'inscrire à la lettre</button>
<a href="#popup-newsletter">S'inscrire à la lettre</a>
```

- `data-popup="slug"` sur n'importe quel élément cliquable ;
- un lien vers `#popup-slug`, aussi dans un texte Bard (bouton « lien » de l'éditeur) ;
- une adresse qui finit par `#popup-slug` (dans une campagne, par exemple) : la pop-up
  s'ouvre au chargement de la page ;
- en JavaScript : `window.Popups.open('slug')`.

Une ouverture demandée ainsi ne tient pas compte de la fréquence : c'est le visiteur qui la
demande. Seules les dates de début et de fin s'appliquent toujours.

## Ciblage

Le serveur choisit les pop-ups de chaque page (le cache statique est par adresse) ; le
navigateur vérifie ce qui dépend du visiteur et du moment.

- **Pages** : choisies dans l'arbre des pages, avec leurs sous-pages si la case est cochée
  (« Accueil avec ses sous-pages » vise l'accueil seul, pas tout le site). En multisite, une
  page choisie vaut pour ses traductions.
- **Collections entières** : toutes les entrées d'une collection (articles, événements…).
- **Adresses** : une par ligne, `*` pour « n'importe quoi » (`/blog/*`, `/boutique/*/avis`),
  sans domaine ni `?`.
- **Appareils** : ordinateurs ou mobiles (écran de moins de 768 px).
- **Visiteurs** : nouveaux (première visite) ou déjà venus.
- **À partir de la page n°** : la pop-up attend la Xᵉ page de la visite (une visite se
  termine après 30 minutes sans page vue).
- **Seulement si l'adresse contient** : un ou plusieurs couples `clé=valeur`
  (`utm_source=newsletter&utm_campaign=noel`) ; retenu pour toute la visite.
- **Début et fin** : avant le début, rien ; après la fin, la pop-up disparaît des pages, même
  en cache, et ne s'ouvre plus du tout.

## Fréquence

Ce que le visiteur a fait de chaque pop-up est retenu dans son navigateur (voir « Cookies et
vie privée »).

- **Après une fermeture** (croix, Échap, clic à côté, bouton « Fermer ») et **après une
  action** (bouton-lien suivi, lien du texte suivi, formulaire envoyé), réglés séparément :
  revient à chaque page, à la visite suivante, après quelques jours, ou ne revient plus. Par
  défaut : 7 jours après une fermeture, plus jamais après une action.
- **Nombre d'affichages au plus** (0 = sans limite), toutes ouvertures comprises.
- **Réafficher à tout le monde** : cocher puis enregistrer, et tout ce qui a été retenu pour
  cette pop-up est oublié chez tous les visiteurs (nouvelle offre, texte changé…).

Pour revoir ses propres pop-ups pendant les essais, dans la console du navigateur :
`Popups.reset()`.

## Formulaire Statamic

Onglet Contenu › Formulaire : choisir un formulaire de Statamic (CP › Formulaires), le texte du
bouton d'envoi et le message de réussite.

- Envoyé sans quitter la page : erreurs sous chaque champ, puis message de réussite à la place
  du formulaire. Sans JavaScript, il est envoyé normalement.
- Un envoi réussi compte comme une action (fréquence, statistiques).
- Le même formulaire peut aussi être dans la page : les identifiants des champs ne se
  mélangent pas.
- Fonctionne avec le cache statique complet (le jeton de sécurité est demandé au besoin).
- Piège à robots de Statamic compris. Les messages d'erreur viennent de Laravel : un site en
  français a besoin de `lang/fr/validation.php`.

Pour changer le gabarit : copier `resources/views/form.antlers.html` de l'addon dans
`resources/views/vendor/statamic-popups/form.antlers.html` du site.

## Vidéo

- **Fichier** (MP4 ou WebM) du container d'assets, avec une image d'attente et la lecture
  automatique en option (sans le son).
- **YouTube ou Vimeo** : rien n'est chargé avant le clic du visiteur. Une mention dit que son
  adresse IP partira chez le fournisseur, avec le lien vers ses règles de confidentialité ;
  le lecteur passe par `youtube-nocookie.com` ou Vimeo avec `dnt=1`, et il est retiré à la
  fermeture.

## Aperçu dans le CP

Dans le formulaire d'une pop-up, **Aperçu en direct** montre la pop-up telle qu'elle est en
train d'être réglée, sans enregistrer, sur la page où elle s'afficherait (la première page
visée, sinon l'accueil). Elle s'ouvre tout de suite, sans tenir compte des déclencheurs, du
ciblage ni de la fréquence ; une fois fermée, un bouton la rouvre. Rien n'est retenu, envoyé
ni compté. **Visiter l'URL** montre la version enregistrée.

`popups:install` donne pour cela une adresse technique aux pop-ups,
`/statamic-popups-preview/{id}` : elle ne répond qu'aux personnes connectées au CP (404 pour
tout le monde, jamais indexée ni mise en cache). Une pop-up n'a pas de page publique.

## Statistiques

Pour chaque pop-up et chaque jour : affichages, fermetures, actions (bouton ou lien suivi) et
formulaires envoyés. Onglet **Statistiques** de la pop-up : 7, 30 et 90 derniers jours, depuis
le début, taux d'action (actions et formulaires rapportés aux affichages). Une case remet les
chiffres à zéro à l'enregistrement (par exemple après ses propres essais). Supprimer une
pop-up efface ses chiffres.

**Aucune donnée personnelle** : seuls l'identifiant de la pop-up et l'événement sont envoyés,
sans cookie ni page d'origine, et rien n'est retenu chez le visiteur pour cela. Un visiteur
qui revoit une pop-up compte à chaque affichage. L'aperçu du CP ne compte pas. Les chiffres
sont dans `storage/app/statamic-popups/stats/` (un petit fichier par pop-up ; le détail par
jour est gardé un peu plus d'un an, le total depuis le début reste).

Widget du tableau de bord, dans `config/statamic/cp.php` :

```php
'widgets' => [
    ['type' => 'popups', 'width' => 100, 'days' => 30],
],
```

Il liste les pop-ups du site choisi que la personne connectée peut voir, dans l'ordre de
priorité.

Le serveur accepte 60 envois par minute et par adresse IP (`stats_limit`). Derrière un proxy
ou un CDN (Cloudflare…), déclarer ce proxy à Laravel (`trustProxies` dans
`bootstrap/app.php`), sinon tous les visiteurs ont l'adresse du proxy et la limite vaut pour
tous. Pour ne rien compter du tout : `POPUPS_STATS=false`.

## Cookies et vie privée

- La **mémoire des pop-ups** (fermée, action faite, nombre d'affichages, pages vues pendant la
  visite) est dans le `localStorage` du navigateur, clé `popups` : jamais envoyée, elle ne sert
  qu'à ne pas réafficher sans cesse une pop-up. C'est une donnée **nécessaire** au service
  demandé.
- Avec **Foorintodev Cookie Consent** (1.2 ou plus), elle est déclarée automatiquement comme
  nécessaire : décrite dans la liste des cookies, jamais signalée par la détection.
- **Rien ne s'ouvre tout seul tant que le bandeau cookies attend un choix** : les
  déclencheurs partent après (le délai compte à partir de là). Par défaut, l'addon attend le
  bandeau de Foorintodev Cookie Consent ; pour un autre outil, mettre son sélecteur CSS dans
  `wait_for` (vide : rien à attendre). Un bouton du site ouvre quand même sa pop-up.
- Statistiques : voir plus haut, sans consentement à demander.
- YouTube et Vimeo : chargés seulement au clic, après une mention.

## Cache statique

Les pop-ups publiées sont écrites dans chaque page (contenu dans un `<template>`). Quand une
pop-up est enregistrée ou supprimée, ou que l'ordre change, toutes les pages en cache des sites
de la collection doivent changer (sinon une modification n'apparaîtrait qu'à la remise en cache
suivante). L'addon s'en occupe, selon le réglage `background_recache` de Statamic
(`STATAMIC_BACKGROUND_RECACHE`, dans `config/statamic/static_caching.php`) :

- **sans** (défaut de Statamic) : l'addon vide tout le cache statique. Les visiteurs suivants
  attendent que chaque page soit recalculée.
- **avec** : l'addon demande à Statamic de remettre en cache chaque page déjà en cache.
  L'ancienne version reste servie jusqu'à ce que la nouvelle soit prête : aucun visiteur
  n'attend. Rien d'autre à régler (pas de règle d'invalidation à ajouter).
  - Avec une file d'attente (`php artisan queue:work`, réglages `warm_queue_connection` et
    `warm_queue` de Statamic), les pages sont recalculées en tâche de fond.
  - Avec la file `sync` (hébergement sans file d'attente), elles sont recalculées juste après
    la réponse au CP, une seule fois même si plusieurs pop-ups changent dans la même requête,
    une page après l'autre (le processus PHP reste occupé le temps d'une requête par page ; sur
    un gros site, préférer une file d'attente). Sous PHP-FPM ou LiteSpeed (la plupart des
    hébergements), la réponse est envoyée et fermée avant : l'enregistrement n'attend pas. Sous
    le module PHP d'Apache (`mod_php`) ou `php artisan serve`, la connexion ne se ferme qu'après :
    le CP attend la remise en cache.
  - `php artisan serve` ne traite qu'une requête à la fois : il ne peut pas répondre à ses
    propres demandes de remise en cache. Le lancer avec `PHP_CLI_SERVER_WORKERS=4 php artisan
    serve --no-reload`.
  - Le serveur appelle son propre site, à l'adresse des sites Statamic (ou `APP_URL` pour une
    adresse relative) : elle doit répondre depuis le serveur lui-même.
  - Si une remise en cache échoue (site injoignable depuis le serveur, page en erreur…),
    l'erreur va dans le journal, et cette page et les suivantes sont retirées du cache : elles
    seront recalculées à la visite suivante, aucune ne reste à l'ancienne version.

Sur un site qui gère déjà lui-même ce cas : `POPUPS_FLUSH_STATIC_CACHE=false` (ni vidage, ni
remise en cache).

Tout le reste (dates, appareil, visiteur, fréquence, déclencheurs) se décide dans le
navigateur : une page en cache reste juste pour tous les visiteurs.

## Image, boutons et bouton de fermeture

- **Hauteur de l'image** (image au-dessus du texte, sauf pour une barre) : vide, l'image garde
  ses proportions (au plus la moitié de la hauteur de l'écran) ; avec une hauteur (80 à
  1 000 px), elle est recadrée. Sur un écran peu haut, jamais plus de 60 % de sa hauteur.
- Une image recadrée (hauteur choisie, à côté du texte, en fond) garde son **point
  d'intérêt** : celui réglé dans les médias de Statamic (CP › Médias › l'image › point
  d'intérêt), sinon le centre.
- **Boutons** : « Principal » prend les couleurs des boutons principaux (onglet Apparence),
  « Secondaire » la couleur du texte sur fond transparent, « Personnalisé » ses deux couleurs
  à lui : celle du bouton et celle de son texte, n'importe lesquelles (clic sur la pastille :
  sélecteur de couleurs du système, ou code comme `#c0392b`). Un texte illisible sur son
  bouton est refusé (contraste d'au moins 4,5:1). Classe `pp-btn--custom`, couleurs en
  variables `--pp-btn-bg` et `--pp-btn-text` sur le bouton.
- **Bouton de fermeture** : la croix en haut à droite, toujours là (avec la touche Échap).
  Rond, carré (arrondi comme les boutons) ou croix seule, sans fond : un léger halo de la
  couleur de la fenêtre la garde visible sur une image. Trois tailles (28, 36 ou 44 px).
  Sans « couleurs à part », elle prend la couleur du texte et son fond celle de la fenêtre ;
  avec, une croix trop peu visible sur son fond (ou sur la fenêtre pour la croix seule) est
  refusée : contraste d'au moins 3:1, le seuil des WCAG pour une icône.

## Habillage

Les réglages du CP couvrent les couleurs et les formes. Pour aller plus loin :

- variables CSS sur `.pp`, à redéfinir dans la CSS du site :
  ```css
  html .pp {
    --pp-pad: 2rem;          /* marges intérieures */
    --pp-radius: 4px;        /* arrondi de la fenêtre */
    --pp-btn-radius: 999px;  /* arrondi des boutons */
    --pp-shadow: none;
    --pp-speed: 300ms;       /* durée de l'animation */
    --pp-edge: 1.5rem;       /* marge avec le bord de l'écran */
    --pp-z: 990;             /* fenêtres sans voile : sous le bandeau cookies (1000) */
    --pp-close-size: 2.5rem; /* bouton de fermeture */
    --pp-close-icon: 22px;   /* croix */
  }
  ```
  Les couleurs, la largeur et la hauteur réglées dans le CP arrivent en variables sur chaque
  fenêtre (`--pp-bg`, `--pp-text`, `--pp-btn-bg`, `--pp-btn-text`, `--pp-overlay`,
  `--pp-blur`, `--pp-width`, `--pp-close-color`, `--pp-close-bg`, `--pp-media-height`) ;
- une **classe CSS** par pop-up (onglet Apparence) ;
- les classes de l'addon : `.pp` (la fenêtre), `.pp--modal`, `.pp--corner`, `.pp--bar`,
  `.pp--fullscreen`, `.pp__title`, `.pp__text`, `.pp__media`, `.pp__actions`, `.pp-btn`,
  `.pp-btn--primary`, `.pp-btn--secondary`, `.pp-btn--custom`, `.pp__close`, `.pp-field`… ;
- ou aucune CSS de l'addon : `{{ popups styles="false" }}`.

## Compatibilité avec la CSS et le JS du site

Les pop-ups s'affichent et défilent de la même façon sur n'importe quel site, quels que soient
son reset CSS, son framework (Tailwind, Bootstrap…) ou ses scripts. Rien à régler.

**CSS.** `popups.css` est du CSS pur, sans compilation, et n'est rangé dans aucun `@layer` :
il passe devant toutes les règles d'un site rangées dans un layer (Tailwind 4 range tout
ainsi). Tout ce qui compte pour la mise en page et la lisibilité y est écrit au lieu d'être
laissé au navigateur : position et centrage de la fenêtre, marges, puces et numéros des
listes, graisse du titre, couleur du texte, apparence des boutons et des champs, taille des
images. Un reset comme `* { margin: 0 }` ou `ul { list-style: none }`, ou une règle comme
`body > * { position: relative }`, n'y change donc rien.

- La fenêtre est ajoutée directement dans `<body>` : seules les règles globales du site
  l'atteignent. Une classe de l'addon passe devant une règle sur un élément (`h2`, `p`, `ul`,
  `img`, `dialog`…). Les boutons, liens et champs ont une classe de plus (`.pp .pp-btn`) :
  ils passent aussi devant `a:hover`, `button[type="submit"]` ou `input[type="email"]:focus`.
- Les couleurs du texte, des boutons et de la croix restent celles du CP, dont le contraste
  est vérifié, même quand le site colore `p`, `label` ou `button:hover`.
- Ce qui vient du site, volontairement : la typographie (famille de police, taille et
  graisse du texte courant, majuscules ou espacement des lettres qu'il donne aux titres `h2`).
- Pour changer un style de l'addon depuis la CSS du site : les variables (voir « Habillage »),
  ou une règle au moins aussi précise que celle de l'addon, par exemple
  `html .pp .pp-btn { text-transform: uppercase; }`.

**JavaScript.** La molette (`wheel`) et le doigt (`touchmove`) dans une pop-up ne remontent
pas jusqu'aux scripts du site : l'addon arrête leur propagation (`stopPropagation()`) sans
jamais les annuler, et le navigateur fait défiler la pop-up normalement. Un script de
défilement « doux » ou de sections plein écran qui écoute `window` et annule ces événements
(`preventDefault()`) ne bloque donc plus la pop-up, et la page ne bouge plus derrière. Chaque
fenêtre porte aussi `data-lenis-prevent`, que [Lenis](https://github.com/darkroomengineering/lenis)
respecte.

- **Limite** : un écouteur du site posé en phase de capture
  (`addEventListener('wheel', fn, { capture: true })`) reçoit l'événement avant la pop-up. Il
  le voit toujours et peut encore l'annuler. Ce script doit alors ignorer ce qui vient d'une
  pop-up : `if (event.target.closest('dialog.pp')) return;`.
- Les touches du clavier (espace, flèches) ne sont pas concernées : un script qui les
  intercepte pour faire défiler la page le fait aussi derrière une pop-up ouverte.
- Le déclencheur « inactivité » de l'addon écoute en phase de capture : faire défiler une
  pop-up compte bien comme une activité.

## JavaScript

```js
Popups.open('slug');   // ouvre une pop-up (dans sa période) ; false si impossible
Popups.close();        // ferme celle qui est ouverte (ou Popups.close('slug'))
Popups.current();      // slug de la pop-up ouverte, ou null
Popups.list();         // slugs des pop-ups de la page
Popups.reset();        // oublie ce que ce navigateur a retenu

document.addEventListener('popups:open', (e) => console.log(e.detail.slug, e.detail.source));
```

Événements sur `document` :

| Événement | `detail` |
|---|---|
| `popups:ready` | `auto` : slug de la pop-up qui s'ouvrira d'elle-même sur cette page, ou `null` |
| `popups:open` | `slug`, `id`, `source` : `api`, `click`, `link`, `delay`, `scroll`, `exit`, `inactivity`, `preview` |
| `popups:close` | `slug`, `id`, `reason` : `close` (fermée) ou `action` (un bouton-lien a été suivi) |
| `popups:action` | `slug`, `id`, `url` (bouton ou lien suivi) ou `form` (handle du formulaire envoyé) |

Dans l'aperçu du CP, les événements portent `detail.preview = true` (à ignorer dans les
scripts de mesure du site).

## Multisite

Une pop-up se traduit comme toute entrée (Statamic Pro) : chaque site a ses textes, ses
réglages, son ordre et ses chiffres. Chaque site ne montre que ses propres pop-ups publiées.

## Blueprint

Le blueprint des pop-ups est fourni par l'addon (libellés dans la langue de chaque personne
du CP). Un fichier du site dans `resources/blueprints/collections/popups/` le remplace : à
réserver à un besoin précis, en gardant les handles des champs, et sans les mises à jour du
formulaire apportées par les nouvelles versions de l'addon.

## Configuration

`php artisan vendor:publish --tag=foorintodev-popups` publie `config/foorintodev-popups.php` :

| Clé | `.env` | Défaut | Rôle |
|---|---|---|---|
| `collection` | `POPUPS_COLLECTION` | `popups` | handle de la collection des pop-ups (avant `popups:install`) |
| `asset_container` | `POPUPS_ASSET_CONTAINER` | `null` | container des images et vidéos (`null` : le premier du site) |
| `storage_key` | `POPUPS_STORAGE_KEY` | `popups` | clé de la mémoire dans le `localStorage` du navigateur |
| `flush_static_cache` | `POPUPS_FLUSH_STATIC_CACHE` | `true` | quand une pop-up change : vide le cache statique, ou le remet en cache avec `background_recache` (voir « Cache statique ») |
| `wait_for` | `POPUPS_WAIT_FOR` | `[data-cookie-consent]` | bandeau cookies à attendre avant toute ouverture automatique (vide : rien) |
| `stats` | `POPUPS_STATS` | `true` | statistiques |
| `stats_limit` | `POPUPS_STATS_LIMIT` | `60` | envois des statistiques acceptés par minute et par adresse IP (0 : sans limite ; vider le cache des routes après un changement) |

## Code

`src/Popup.php` (lecture et vérification d'une pop-up : tout ce qui va dans la page est
contrôlé), `src/PopupBlueprint.php` (formulaire du CP), `src/Targeting.php` (pages visées),
`src/Priority.php` (pop-ups qui passent avant une autre, avertissement du formulaire),
`src/Renderer.php` et `resources/views/` (rendu), `src/Tags/Popups.php` (balise),
`src/Support/Preview.php` et `src/Http/Controllers/PreviewController.php` (aperçu),
`src/Stats/` et `src/Widgets/Popups.php` (statistiques), `src/Listeners/` (découverts par
Statamic), `resources/dist/` (JavaScript et CSS du navigateur, sans compilation), `lang/`
(textes du site dans `messages.php`, du CP dans `blueprint.php`).

## Tests

```bash
composer install   # une fois
composer test
```

## Licence

MIT, voir [LICENSE.md](LICENSE.md).
