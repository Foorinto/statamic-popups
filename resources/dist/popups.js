/*!
 * Foorintodev Popups — ouverture et fermeture des pop-ups.
 * Sans dépendance ni compilation. Config : <script type="application/json" data-popups-config>.
 *
 * Ouvrir une pop-up :
 *   - un élément du site avec data-popup="slug" ;
 *   - un lien vers #popup-slug (utilisable dans un texte Bard), ou une adresse qui finit par #popup-slug ;
 *   - window.Popups.open('slug').
 * Hors de sa période (dates du CP), une pop-up ne s'ouvre pas, même ainsi.
 *
 * Ouverture automatique : une seule par page, la première de la liste du CP dont les
 * conditions sont remplies (page visée, appareil, visiteur, page n° X, paramètre d'adresse,
 * dates, fréquence) ; elle s'ouvre au premier de ses déclencheurs (délai, défilement, avant
 * de partir, inactivité), jamais par-dessus une autre pop-up ouverte. Tant que le bandeau
 * cookies est affiché (config.waitFor), rien ne s'ouvre tout seul : les déclencheurs partent
 * après le choix du visiteur (le délai compte à partir de là).
 *
 * Formulaire Statamic dans la pop-up : envoyé sans quitter la page (erreurs sous les champs,
 * message de réussite à la place du formulaire) ; un envoi réussi compte comme une action.
 *
 * Fréquence (ouverture automatique seulement) : après une fermeture ou une action (bouton ou
 * lien de la pop-up suivi, formulaire envoyé ; pas les liens dans [data-pp-neutral]), la pop-up revient à chaque page, à la visite suivante, après X
 * jours ou plus jamais ; nombre d'affichages au plus, toutes ouvertures comprises. Une
 * nouvelle version (« Réafficher à tout le monde » dans le CP) efface ce qui était retenu.
 *
 * Mémoire (localStorage, clé storageKey, jamais envoyée) : nombre de visites, pages vues et
 * paramètres de campagne de la visite en cours (une visite se termine après 30 min sans page
 * vue) ; pour chaque pop-up : version, affichages, dernière fermeture, dernière action.
 * window.Popups.reset() oublie tout (pour revoir ses pop-ups en les essayant).
 *
 * Événements sur document : popups:ready (detail.auto = pop-up automatique de la page),
 * popups:open (detail.source : api, click, link, delay, scroll, exit, inactivity, preview),
 * popups:close (detail.reason : « close » = fermée, « action » = un bouton-lien a été
 * suivi), popups:action (detail.url, ou detail.form : handle du formulaire envoyé).
 *
 * Statistiques (config.statsUrl) : chaque affichage, fermeture, action et formulaire envoyé
 * est compté sur le serveur, de façon anonyme : seulement l'identifiant de la pop-up et
 * l'événement, sans cookie ni page d'origine (credentials: omit, no-referrer), rien retenu
 * dans le navigateur.
 *
 * Défilement : la molette et le doigt dans une pop-up ne remontent pas jusqu'aux scripts du
 * site (stopPropagation, jamais preventDefault) ; data-lenis-prevent sur chaque <dialog>.
 *
 * Aperçu du CP (config.preview) : une seule pop-up, ouverte tout de suite, sans condition
 * (dates, appareil, fréquence, bandeau cookies) ; rien n'est retenu dans le navigateur, le
 * formulaire n'est pas envoyé (message de réussite montré), rien n'est compté, les événements portent
 * detail.preview = true. Une fois fermée, un bouton la rouvre ([data-pp-preview]).
 */
(function () {
  'use strict';

  var configElement = document.querySelector('script[data-popups-config]');

  if (!configElement || window.Popups) {
    return;
  }

  var config;

  try {
    config = JSON.parse(configElement.textContent);
  } catch (e) {
    return;
  }

  var preview = config.preview === true;
  var DURATION = 220; // un peu plus que --pp-speed
  var HASH_PREFIX = '#popup-';
  var PLAYERS = /^https:\/\/(www\.youtube-nocookie\.com\/embed\/|player\.vimeo\.com\/video\/)/;
  var VISIT_GAP = 30 * 60 * 1000; // une visite se termine après 30 min sans page vue
  var EXIT_DELAY = 1000; // « avant de partir » ignoré pendant la première seconde
  var DAY = 24 * 60 * 60 * 1000;
  var MAX_RECORDS = 50; // pop-ups retenues au plus (les plus anciennes sont oubliées)
  var media = function (query) {
    return window.matchMedia ? window.matchMedia(query) : { matches: false };
  };
  var reduceMotion = media('(prefers-reduced-motion: reduce)');

  var settings = {}; // slug → config de la pop-up
  var dialogs = {}; // slug → <dialog>, créé à la première ouverture
  var current = null; // slug de la pop-up ouverte
  var shown = {}; // slug → ouverte au moins une fois sur cette page

  (config.popups || []).forEach(function (popup) {
    settings[popup.slug] = popup;
  });

  /* ---------- Mémoire du navigateur ---------- */

  var storageKey = config.storageKey || 'popups';

  function load() {
    if (preview) {
      return {};
    }

    try {
      var state = JSON.parse(window.localStorage.getItem(storageKey));
      return state && typeof state === 'object' ? state : {};
    } catch (e) {
      return {};
    }
  }

  function save(state) {
    if (preview) {
      return; // l'aperçu ne compte ni visite, ni affichage, ni fermeture
    }

    try {
      window.localStorage.setItem(storageKey, JSON.stringify(state));
    } catch (e) {
      // Stockage refusé (navigation privée, réglage du navigateur) : mémoire de la page seulement.
    }
  }

  // Tous les couples nom=valeur demandés sont dans l'adresse ; « nom » seul : présent.
  function hasParam(wanted) {
    if (!window.URLSearchParams) {
      return false;
    }

    var actual = new URLSearchParams(location.search);
    var found = false;
    var missing = false;

    new URLSearchParams(wanted).forEach(function (value, name) {
      found = true;

      if (value === '' ? !actual.has(name) : actual.getAll(name).indexOf(value) === -1) {
        missing = true;
      }
    });

    return found && !missing;
  }

  function isObject(value) {
    return !!value && typeof value === 'object' && !Array.isArray(value);
  }

  // Seuls les paramètres demandés dans le CP sont retenus, pas l'adresse.
  function rememberParams(visit) {
    (config.popups || []).forEach(function (popup) {
      if (popup.param && visit.params.indexOf(popup.param) === -1 && hasParam(popup.param)) {
        visit.params.push(popup.param);
      }
    });
  }

  function newVisit(state, now) {
    state.visits = (parseInt(state.visits, 10) || 0) + 1;
    state.visit = { start: now, last: now, pages: 0, params: [] };
  }

  // Une page vue de plus.
  var memory = (function () {
    var now = Date.now();
    var state = load();

    if (!isObject(state.visit) || !(now - state.visit.last < VISIT_GAP)) {
      newVisit(state, now);
    }

    state.visit.pages = (parseInt(state.visit.pages, 10) || 0) + 1;
    state.visit.last = now;
    state.visit.params = Array.isArray(state.visit.params) ? state.visit.params : [];
    state.popups = isObject(state.popups) ? state.popups : {};
    rememberParams(state.visit);
    save(state);

    return state;
  })();

  // Modifie la mémoire en repartant de ce qui est enregistré : un autre onglet du site a pu
  // retenir une fermeture entre-temps. Stockage refusé : la mémoire de la page sert seule.
  function update(change) {
    var latest = load();

    if (isObject(latest.visit)) {
      latest.popups = isObject(latest.popups) ? latest.popups : {};
      latest.visit.params = Array.isArray(latest.visit.params) ? latest.visit.params : [];
      memory = latest;
    }

    change(memory);
    save(memory);
  }

  // Ce que le visiteur a fait de cette version de la pop-up (null : rien).
  function record(state, popup) {
    var seen = state.popups[popup.id];

    return isObject(seen) && seen.version === popup.version ? seen : null;
  }

  // what : « view » (affichée), « close » (fermée) ou « action » (bouton ou lien suivi).
  function remember(slug, what) {
    var popup = settings[slug];

    if (!popup || !popup.id) {
      return;
    }

    update(function (state) {
      var now = Date.now();
      var seen = record(state, popup) || { version: popup.version, views: 0 };

      if (what === 'view') {
        seen.views = (parseInt(seen.views, 10) || 0) + 1;
      } else {
        seen[what] = now;
        seen[what + 'Visit'] = state.visit.start;
      }

      seen.last = now;
      state.popups[popup.id] = seen;

      var ids = Object.keys(state.popups);

      if (ids.length > MAX_RECORDS) {
        ids.sort(function (a, b) {
          return (state.popups[a].last || 0) - (state.popups[b].last || 0);
        });
        ids.slice(0, ids.length - MAX_RECORDS).forEach(function (id) {
          delete state.popups[id];
        });
      }
    });
  }

  // Après une fermeture (ou une action) à l'instant « at », pendant la visite « visit » :
  // la pop-up doit-elle encore attendre ?
  function waiting(rule, days, at, visit) {
    if (!at || rule === 'every_page') {
      return false;
    }

    if (rule === 'next_visit') {
      return visit === memory.visit.start;
    }

    if (rule === 'days') {
      return Date.now() - at < days * DAY;
    }

    return true; // « never », ou réglage inconnu
  }

  /* ---------- Conditions ---------- */

  function inPeriod(popup) {
    if (preview) {
      return true;
    }

    var now = Date.now();

    return (!popup.start || now >= popup.start) && (!popup.end || now <= popup.end);
  }

  // Peut-elle s'ouvrir toute seule sur cette page, pour ce visiteur, maintenant ?
  function eligible(popup) {
    if (!popup.auto || !inPeriod(popup)) {
      return false;
    }

    var mobile = media('(max-width: 767.98px)').matches;

    if ((popup.devices === 'mobile' && !mobile) || (popup.devices === 'desktop' && mobile)) {
      return false;
    }

    var returning = memory.visits > 1;

    if ((popup.visitors === 'new' && returning) || (popup.visitors === 'returning' && !returning)) {
      return false;
    }

    if (memory.visit.pages < (popup.minPages || 1)) {
      return false;
    }

    if (popup.param && memory.visit.params.indexOf(popup.param) === -1) {
      return false;
    }

    var seen = record(memory, popup);

    if (!seen) {
      return true;
    }

    if (popup.maxViews > 0 && seen.views >= popup.maxViews) {
      return false;
    }

    return !waiting(popup.afterClose || 'days', popup.closeDays || 7, seen.close, seen.closeVisit)
      && !waiting(popup.afterAction || 'never', popup.actionDays || 30, seen.action, seen.actionVisit);
  }

  function each(list, fn) {
    Array.prototype.forEach.call(list, fn);
  }

  function emit(name, detail) {
    if (preview) {
      detail.preview = true;
    }

    document.dispatchEvent(new CustomEvent('popups:' + name, { detail: detail }));

    // Une fermeture par un bouton-lien est comptée comme action (au clic), pas comme fermeture.
    if (name === 'open' || (name === 'close' && detail.reason !== 'action')) {
      track(name, detail.slug);
    } else if (name === 'action') {
      track(detail.form ? 'form' : 'action', detail.slug);
    }
  }

  // Compteur anonyme sur le serveur (voir en tête). keepalive : part même si la page change.
  function track(event, slug) {
    var popup = settings[slug];

    if (preview || !config.statsUrl || !popup || !popup.id || !window.fetch || !window.URLSearchParams) {
      return;
    }

    try {
      fetch(config.statsUrl, {
        method: 'POST',
        body: new URLSearchParams({ id: popup.id, event: event }),
        credentials: 'omit',
        referrerPolicy: 'no-referrer',
        keepalive: true,
      }).catch(function () {});
    } catch (e) {
      // Navigateur sans keepalive ou réseau coupé : ce compteur est perdu, rien de plus.
    }
  }

  function animated(popup) {
    return popup.animation !== 'none' && !(reduceMotion && reduceMotion.matches);
  }

  function isTyping(element) {
    return !!element && (element.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(element.tagName));
  }

  /* La fenêtre vit dans un <template> tant qu'elle n'a pas servi : image et vidéo ne se
     chargent qu'à la première ouverture. */
  function dialogFor(slug) {
    if (dialogs[slug]) {
      return dialogs[slug];
    }

    var template = null;

    each(document.querySelectorAll('template[data-popup-template]'), function (candidate) {
      if (!template && candidate.getAttribute('data-popup-template') === slug) {
        template = candidate;
      }
    });

    var source = template && template.content.querySelector('dialog');

    if (!source) {
      return null;
    }

    var dialog = document.importNode(source, true);
    document.body.appendChild(dialog);
    listen(dialog, slug);

    return (dialogs[slug] = dialog);
  }

  function listen(dialog, slug) {
    var popup = settings[slug];
    var pressedOutside = false;

    // Molette et doigt dans la pop-up : ils ne remontent pas au site. Un script de la page qui
    // écoute window (défilement « doux », sections plein écran…) et appelle preventDefault()
    // empêcherait sinon la pop-up de défiler, et ferait bouger la page derrière. Jamais
    // preventDefault() ici : le navigateur fait défiler la pop-up normalement. Les écouteurs
    // en phase de capture (dont le déclencheur « inactivité ») reçoivent toujours l'événement.
    ['wheel', 'touchmove'].forEach(function (type) {
      dialog.addEventListener(type, function (event) {
        event.stopPropagation();
      }, { passive: true });
    });

    // Un clic sur le voile arrive sur le <dialog> lui-même. On vérifie aussi où le clic a
    // commencé : sélectionner du texte et relâcher sur le voile ne ferme pas la fenêtre.
    dialog.addEventListener('pointerdown', function (event) {
      pressedOutside = event.target === dialog;
    });

    dialog.addEventListener('click', function (event) {
      var target = event.target;

      if (target === dialog) {
        if (pressedOutside && popup.closeOnOverlay) {
          close(slug, 'close');
        }

        return;
      }

      if (target.closest('[data-pp-close]')) {
        close(slug, 'close');
        return;
      }

      var player = target.closest('[data-pp-embed]');

      if (player) {
        play(player);
        return;
      }

      var link = target.closest('[data-pp-action]');

      if (link) {
        emit('action', { slug: slug, id: popup.id, url: link.href });
        close(slug, 'action');
        return;
      }

      // Lien du texte (vers une page, mailto:, tel:) : action aussi, retenue tout de suite car
      // la page peut changer. Pas les ancres de la page, ni les liens qui ouvrent une pop-up, ni
      // ceux qui informent (confidentialité de la vidéo, liens du formulaire) : [data-pp-neutral].
      var anchor = target.closest('a[href]');

      if (anchor && (anchor.getAttribute('href') || '').charAt(0) !== '#' && !anchor.closest('[data-popup], [data-pp-neutral]')) {
        remember(slug, 'action');
        emit('action', { slug: slug, id: popup.id, url: anchor.href });
      }
    });

    // Formulaire Statamic : envoyé sans quitter la page (sans fetch : envoi normal).
    dialog.addEventListener('submit', function (event) {
      var form = event.target;

      if (form.hasAttribute && form.hasAttribute('data-pp-form') && window.fetch && window.FormData) {
        event.preventDefault();
        send(form, slug);
      }
    });

    // Échap sur une fenêtre modale : fermeture animée plutôt qu'immédiate.
    dialog.addEventListener('cancel', function (event) {
      event.preventDefault();
      close(slug, 'close');
    });

    // Échap sur une fenêtre flottante (le navigateur ne le gère pas).
    dialog.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && !popup.modal) {
        event.preventDefault();
        close(slug, 'close');
      }
    });

    // Toute fermeture passe par ici, y compris celle que le navigateur impose.
    dialog.addEventListener('close', function () {
      closed(slug);
    });
  }

  // Une seule fois par fermeture : l'événement « close » du navigateur arrive plus tard que
  // l'appel à dialog.close(), on l'anticipe quand une autre pop-up prend la place.
  function closed(slug) {
    var dialog = dialogs[slug];

    // Déjà traitée, ou rouverte avant que l'événement « close » n'arrive.
    if (!dialog || dialog._ppClosed || dialog.open) {
      return;
    }

    dialog._ppClosed = true;
    clearTimeout(dialog._ppTimer);
    dialog.classList.remove('pp--visible');
    stopMedia(dialog);

    if (current === slug) {
      current = null;
    }

    // Fermée sans passer par close() (remplacée par une autre, formulaire « method=dialog »…).
    if (!dialog._ppRemembered) {
      remember(slug, dialog._ppReason === 'action' ? 'action' : 'close');
    }

    emit('close', { slug: slug, id: settings[slug].id, reason: dialog._ppReason || 'close' });
    dialog._ppReason = null;
  }

  function open(slug, source) {
    var popup = settings[slug];

    if (!popup || !inPeriod(popup)) {
      return false;
    }

    if (current && current !== slug && dialogs[current] && dialogs[current].open) {
      var previous = current;
      dialogs[previous]._ppReason = 'close';
      dialogs[previous].close();
      closed(previous);
    }

    var dialog = dialogFor(slug);

    if (!dialog) {
      return false;
    }

    clearTimeout(dialog._ppTimer);
    current = slug;

    // Rouverte pendant l'animation de fermeture : elle reste simplement ouverte.
    if (dialog.open) {
      dialog.classList.add('pp--visible');
      return true;
    }

    dialog._ppClosed = false;
    dialog._ppRemembered = false;
    shown[slug] = true;

    if (popup.modal) {
      dialog.showModal();
    } else {
      // Une fenêtre flottante ne coupe pas la saisie en cours.
      var active = document.activeElement;
      dialog.show();

      if (isTyping(active)) {
        active.focus({ preventScroll: true });
      }
    }

    void dialog.offsetWidth; // départ de l'animation
    dialog.classList.add('pp--visible');
    startMedia(dialog);
    remember(slug, 'view');

    emit('open', { slug: slug, id: popup.id, source: source || 'api' });

    return true;
  }

  function close(slug, reason) {
    var dialog = slug && dialogs[slug];

    if (!dialog || !dialog.open) {
      return false;
    }

    dialog._ppReason = reason || 'close';
    dialog.classList.remove('pp--visible');
    clearTimeout(dialog._ppTimer);

    // Retenu tout de suite : un bouton-lien change de page avant la fin de l'animation.
    if (!dialog._ppRemembered) {
      dialog._ppRemembered = true;
      remember(slug, dialog._ppReason);
    }

    if (animated(settings[slug])) {
      dialog._ppTimer = setTimeout(function () {
        dialog.close();
      }, DURATION);
    } else {
      dialog.close();
    }

    return true;
  }

  function startMedia(dialog) {
    var video = dialog.querySelector('video[data-pp-autoplay]');

    if (video && !(reduceMotion && reduceMotion.matches)) {
      var playing = video.play();

      if (playing && playing.catch) {
        playing.catch(function () {});
      }
    }
  }

  // À la fermeture : vidéo en pause, lecteur YouTube/Vimeo retiré (il s'arrête), vignette remise.
  function stopMedia(dialog) {
    each(dialog.querySelectorAll('video'), function (video) {
      video.pause();
    });

    each(dialog.querySelectorAll('iframe[data-pp-player]'), function (frame) {
      var button = frame.parentNode.querySelector('[data-pp-embed]');
      frame.parentNode.removeChild(frame);

      if (button) {
        button.hidden = false;
      }
    });
  }

  function play(button) {
    var src = button.getAttribute('data-pp-embed') || '';

    if (!PLAYERS.test(src)) {
      return;
    }

    var frame = document.createElement('iframe');
    frame.src = src;
    frame.title = button.getAttribute('data-pp-embed-title') || '';
    frame.allow = 'autoplay; encrypted-media; fullscreen; picture-in-picture';
    frame.allowFullscreen = true;
    frame.referrerPolicy = 'strict-origin-when-cross-origin';
    frame.setAttribute('data-pp-player', '');

    button.hidden = true;
    button.parentNode.insertBefore(frame, button.nextSibling);
    frame.focus();
  }

  /* ---------- Formulaire Statamic ---------- */

  var CSRF_PLACEHOLDER = 'STATAMIC_CSRF_TOKEN';
  var csrfToken = null;

  // Cache statique complet : Statamic remplace le jeton dans la page, pas dans les <template>.
  document.addEventListener('statamic:csrf.replaced', function (event) {
    csrfToken = (event.detail && event.detail.csrf) || csrfToken;
  });

  // Jeton CSRF valable dans le formulaire ; fresh : en redemander un (session expirée).
  function ensureToken(form, fresh) {
    var input = form.querySelector('input[name="_token"]');

    if (!input || (!fresh && input.value && input.value !== CSRF_PLACEHOLDER)) {
      return Promise.resolve();
    }

    if (!fresh && csrfToken) {
      input.value = csrfToken;
      return Promise.resolve();
    }

    return fetch(config.csrfUrl, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json' } })
      .then(function (response) {
        return response.json();
      })
      .then(function (data) {
        if (data && data.csrf) {
          csrfToken = input.value = data.csrf;
        }
      });
  }

  // Réponse de Statamic : 200 { success } ; 400 { error: { champ: message } } ; 419 jeton expiré.
  function post(form) {
    return fetch(form.action, {
      method: 'POST',
      body: new FormData(form),
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
    }).then(function (response) {
      return response.json().catch(function () {
        return {};
      }).then(function (data) {
        return { status: response.status, data: data || {} };
      });
    });
  }

  function statusOf(form) {
    return form.parentNode.querySelector('[data-pp-status]');
  }

  function say(status, text) {
    if (status) {
      status.textContent = text || '';
    }
  }

  function described(input, id, add) {
    var ids = (input.getAttribute('aria-describedby') || '').split(/\s+/).filter(function (value) {
      return value && value !== id;
    });

    if (add) {
      ids.push(id);
    }

    if (ids.length) {
      input.setAttribute('aria-describedby', ids.join(' '));
    } else {
      input.removeAttribute('aria-describedby');
    }
  }

  function clearErrors(form) {
    each(form.querySelectorAll('[data-pp-error]'), function (slot) {
      slot.hidden = true;
      slot.textContent = '';
    });

    each(form.querySelectorAll('[aria-invalid]'), function (input) {
      input.removeAttribute('aria-invalid');
      var field = input.closest('.pp-field');
      var slot = field && field.querySelector('[data-pp-error]');

      if (slot) {
        described(input, slot.id, false);
      }
    });

    say(statusOf(form), '');
  }

  // Erreurs sous leurs champs (« champ.0 » → « champ »), les autres dans le message général.
  function showErrors(form, errors) {
    var first = null;
    var general = [];
    var count = 0;

    Object.keys(errors).forEach(function (key) {
      var handle = key.split('.')[0];
      var slot = null;

      each(form.querySelectorAll('[data-pp-error]'), function (candidate) {
        if (!slot && candidate.getAttribute('data-pp-error') === handle) {
          slot = candidate;
        }
      });

      if (!slot) {
        general.push(String(errors[key]));
        return;
      }

      if (!slot.hidden) {
        return; // un message par champ
      }

      slot.textContent = String(errors[key]);
      slot.hidden = false;
      count++;

      each((slot.closest('.pp-field') || slot.parentNode).querySelectorAll('input:not([type="hidden"]), select, textarea'), function (input) {
        input.setAttribute('aria-invalid', 'true');
        described(input, slot.id, true);
        first = first || input;
      });
    });

    var status = statusOf(form);
    say(status, general.length ? general.join(' ') : status && status.getAttribute('data-pp-invalid'));

    if (first) {
      first.focus();
    }

    return count > 0 || general.length > 0;
  }

  // Envoyé : le message remplace le formulaire, et c'est une action (fréquence). Les boutons
  // qui ferment (« Non merci ») n'ont plus de sens : retirés, la croix reste.
  function sent(form, slug) {
    var status = statusOf(form);
    var dialog = form.closest('dialog');

    form.hidden = true;

    each(dialog ? dialog.querySelectorAll('.pp__actions [data-pp-close]') : [], function (button) {
      button.hidden = true;
    });

    each(dialog ? dialog.querySelectorAll('.pp__actions') : [], function (actions) {
      actions.hidden = !actions.querySelector('.pp-btn:not([hidden])');
    });
    say(status, status && status.getAttribute('data-pp-success'));

    if (status) {
      status.focus();
    }

    remember(slug, 'action');
    emit('action', { slug: slug, id: settings[slug].id, form: form.getAttribute('data-pp-form') });
  }

  function send(form, slug) {
    if (form._ppBusy) {
      return;
    }

    // Aperçu : rien n'est envoyé, on montre ce que verra le visiteur après un envoi réussi.
    if (preview) {
      clearErrors(form);
      sent(form, slug);
      return;
    }

    form._ppBusy = true;
    form.setAttribute('aria-busy', 'true');
    clearErrors(form);

    var failed = function () {
      var status = statusOf(form);
      say(status, status && status.getAttribute('data-pp-failure'));
    };

    ensureToken(form)
      .then(function () {
        return post(form);
      })
      .then(function (result) {
        // Page restée ouverte longtemps, session expirée : un nouveau jeton, une seule fois.
        return result.status === 419 ? ensureToken(form, true).then(function () {
          return post(form);
        }) : result;
      })
      .then(function (result) {
        if (result.status < 300 && result.data.success) {
          sent(form, slug);
        } else if (!(isObject(result.data.error) && showErrors(form, result.data.error))) {
          failed();
        }
      }, failed)
      .then(function () {
        form._ppBusy = false;
        form.removeAttribute('aria-busy');
      });
  }

  function slugFromHash(hash) {
    if (!hash || hash.indexOf(HASH_PREFIX) !== 0) {
      return null;
    }

    var slug;

    try {
      slug = decodeURIComponent(hash.slice(HASH_PREFIX.length));
    } catch (e) {
      return null;
    }

    return settings[slug] ? slug : null;
  }

  // Boutons et liens du site qui ouvrent une pop-up.
  document.addEventListener('click', function (event) {
    if (!event.target.closest) {
      return;
    }

    var trigger = event.target.closest('[data-popup]');
    var slug = trigger && trigger.getAttribute('data-popup');

    if (!slug || !settings[slug]) {
      var link = event.target.closest('a[href*="' + HASH_PREFIX + '"]');
      slug = link && link.pathname === location.pathname ? slugFromHash(link.hash) : null;
    }

    if (slug) {
      event.preventDefault();
      open(slug, 'click');
    }
  });

  window.addEventListener('hashchange', function () {
    var slug = slugFromHash(location.hash);

    if (slug) {
      open(slug, 'link');
    }
  });

  /* ---------- Ouverture automatique ---------- */

  // Un élément visible correspond à config.waitFor (bandeau cookies en attente d'un choix) ?
  function blocked() {
    if (!config.waitFor) {
      return false;
    }

    try {
      return Array.prototype.some.call(document.querySelectorAll(config.waitFor), function (element) {
        return !element.hidden && element.getClientRects().length > 0;
      });
    } catch (e) {
      return false; // sélecteur invalide
    }
  }

  // fn tout de suite, ou dès que plus rien ne bloque.
  function whenFree(fn) {
    if (!blocked()) {
      fn();
      return;
    }

    var timer = setInterval(function () {
      if (!blocked()) {
        clearInterval(timer);
        fn();
      }
    }, 250);
  }

  function scrolledPercent() {
    var max = document.documentElement.scrollHeight - window.innerHeight;

    // Page sans défilement : le visiteur la voit déjà en entier.
    return max <= 0 ? 100 : (window.scrollY / max) * 100;
  }

  function arm(popup) {
    var triggers = popup.triggers || {};
    var stops = [];
    var done = false;

    function listen(target, type, handler, options) {
      target.addEventListener(type, handler, options);
      stops.push(function () {
        target.removeEventListener(type, handler, options);
      });
    }

    function stop() {
      done = true;
      stops.forEach(function (fn) {
        fn();
      });
    }

    function fire(source) {
      if (done) {
        return;
      }

      stop();

      // Bandeau cookies rouvert entre-temps : on attend qu'il se referme. Une autre pop-up est
      // ouverte (bouton du site…) : on ne l'interrompt pas.
      whenFree(function () {
        if (!current && !shown[popup.slug]) {
          open(popup.slug, source);
        }
      });
    }

    // Ouverte autrement avant son déclencheur (bouton, adresse) : c'est fait pour cette page.
    listen(document, 'popups:open', function (event) {
      if (event.detail.slug === popup.slug) {
        stop();
      }
    });

    if ('delay' in triggers) {
      var timer = setTimeout(function () {
        fire('delay');
      }, triggers.delay * 1000);

      stops.push(function () {
        clearTimeout(timer);
      });
    }

    if ('scroll' in triggers) {
      var onScroll = function () {
        if (scrolledPercent() >= triggers.scroll) {
          fire('scroll');
        }
      };

      listen(window, 'scroll', onScroll, { passive: true });
      onScroll();
    }

    // Souris qui sort de la fenêtre par le haut (vers les onglets, la barre d'adresse) :
    // ordinateurs seulement, il n'y a pas d'équivalent fiable sur mobile.
    if (triggers.exit && media('(hover: hover) and (pointer: fine)').matches) {
      var armedAt = Date.now() + EXIT_DELAY;

      listen(document, 'mouseout', function (event) {
        if (!event.relatedTarget && event.clientY <= 0 && Date.now() >= armedAt) {
          fire('exit');
        }
      });
    }

    if ('inactivity' in triggers) {
      var lastActivity = Date.now();
      var activity = function () {
        lastActivity = Date.now();
      };

      ['mousemove', 'mousedown', 'keydown', 'wheel', 'touchstart', 'scroll'].forEach(function (type) {
        listen(window, type, activity, { passive: true, capture: true });
      });

      // Le temps passé sur un autre onglet ne compte pas.
      listen(document, 'visibilitychange', activity);

      var ticker = setInterval(function () {
        if (!document.hidden && Date.now() - lastActivity >= triggers.inactivity * 1000) {
          fire('inactivity');
        }
      }, 1000);

      stops.push(function () {
        clearInterval(ticker);
      });
    }
  }

  // Une seule pop-up automatique par page : la première de la liste qui remplit ses conditions.
  var auto = null;

  for (var i = 0; i < (config.popups || []).length && !auto && !preview; i++) {
    if (eligible(config.popups[i])) {
      auto = config.popups[i];
    }
  }

  window.Popups = {
    open: function (slug) {
      return open(String(slug), 'api');
    },
    close: function (slug) {
      return close(slug ? String(slug) : current, 'close');
    },
    current: function () {
      return current;
    },
    list: function () {
      return Object.keys(settings);
    },
    // Oublie tout ce que ce navigateur a retenu : visites, pop-ups vues, fermées, suivies.
    reset: function () {
      memory = { popups: {} };
      newVisit(memory, Date.now());
      memory.visit.pages = 1;
      rememberParams(memory.visit);
      save(memory);

      return true;
    },
  };

  emit('ready', { popups: Object.keys(settings), auto: auto ? auto.slug : null });

  // Aperçu du CP : la pop-up tout de suite, puis un bouton pour la rouvrir une fois fermée.
  if (preview) {
    var reopen = document.querySelector('[data-pp-preview]');

    if (reopen) {
      document.addEventListener('popups:open', function () {
        reopen.hidden = true;
      });
      document.addEventListener('popups:close', function () {
        reopen.hidden = false;
      });
    }

    if (config.popups && config.popups[0]) {
      open(config.popups[0].slug, 'preview');
    }

    return;
  }

  // Rien ne s'ouvre tout seul par-dessus le bandeau cookies : on attend le choix du visiteur.
  // Un bouton du site, lui, ouvre sa pop-up tout de suite (c'est le visiteur qui la demande).
  whenFree(function () {
    // Adresse qui finit par #popup-slug (lien partagé, lien depuis une autre page).
    var linked = slugFromHash(location.hash);

    if (linked && !shown[linked]) {
      open(linked, 'link');
    }

    // Déjà ouverte (adresse, bouton pendant l'attente) : son déclencheur n'a plus lieu d'être.
    if (auto && !shown[auto.slug]) {
      arm(auto);
    }
  });
})();
