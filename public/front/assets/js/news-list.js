/**
 * /actualites — navigation sans rechargement de la page.
 *
 * Les boutons « Actualités » / « Événements », la pagination et la recherche chargent
 * la nouvelle version de la zone #news-region en arrière-plan puis la remplacent sur place.
 * L'adresse est mise à jour (history.pushState) : le bouton « Retour » du navigateur
 * et le partage du lien fonctionnent comme avant. En cas d'erreur, navigation classique.
 */
(function () {
  'use strict';

  var region = document.getElementById('news-region');
  if (!region || !window.fetch || !window.history || !window.DOMParser) return;

  var controller = null;

  /* ---------------------------------------------------------- Recherche (loupe) */
  function searchWrap() { return region.querySelector('[data-search-wrap]'); }

  function setSearchOpen(open) {
    var wrap = searchWrap();
    if (!wrap) return;
    var toggle = wrap.querySelector('[data-search-toggle]');
    wrap.classList.toggle('is-open', open);
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    toggle.setAttribute('aria-label', open ? 'Fermer la recherche' : 'Ouvrir la recherche');
    if (open) {
      setTimeout(function () {
        var input = wrap.querySelector('#news-search-input');
        if (input) { input.focus(); input.setSelectionRange(input.value.length, input.value.length); }
      }, 150);
    }
  }

  /* ---------------------------------------------------------- Chargement d'une vue */
  function load(href, options, push) {
    options = options || {};
    var url = new URL(href, window.location.href);
    url.hash = '';

    if (controller) controller.abort();
    controller = new AbortController();
    region.setAttribute('aria-busy', 'true');

    fetch(url.toString(), {
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
      credentials: 'same-origin',
      signal: controller.signal
    })
      .then(function (response) {
        if (!response.ok) throw new Error('HTTP ' + response.status);
        return response.text();
      })
      .then(function (html) {
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var fresh = doc.getElementById('news-region');
        if (!fresh) throw new Error('Zone introuvable');

        // Garde la liste exactement à la même hauteur à l'écran (pas de saut de défilement)
        var anchor = document.getElementById('liste');
        var before = anchor ? anchor.getBoundingClientRect().top : null;

        region.innerHTML = fresh.innerHTML;

        var after = document.getElementById('liste');
        if (before !== null && after && !options.scroll) {
          window.scrollBy(0, after.getBoundingClientRect().top - before);
        }
        document.title = doc.title;
        if (push !== false) {
          window.history.pushState({ newsRegion: true }, '', url.pathname + url.search + '#liste');
        }
        enhanceCards();

        if (options.focusSearch) setSearchOpen(true);
        if (options.scroll) scrollToList();
      })
      .catch(function (error) {
        if (error.name === 'AbortError') return;
        if (window.console) console.warn('Chargement de la liste impossible, navigation classique :', error);
        window.location.href = url.toString() + '#liste'; // repli : navigation classique
      })
      .finally(function () {
        region.removeAttribute('aria-busy');
      });
  }

  /* ---------------------------------------------------------- Défilement */
  // Ramène le haut de la liste juste sous l'en-tête fixe du site (sinon les boutons passent dessous)
  function scrollToList() {
    var list = document.getElementById('liste');
    if (!list) return;
    var header = document.getElementById('header');
    var offset = (header ? header.getBoundingClientRect().height : 0) + 16;
    var top = list.getBoundingClientRect().top;
    if (top < offset || top > window.innerHeight * 0.6) {
      window.scrollTo({ top: window.scrollY + top - offset, behavior: 'smooth' });
    }
  }

  /* ---------------------------------------------------------- Cartes cliquables */
  // main.js rend les cartes cliquables au chargement ; on fait de même pour les cartes remplacées.
  function enhanceCards() {
    region.querySelectorAll('.actualite-card:not([role="link"])').forEach(function (card) {
      if (!card.querySelector('.actualite-link')) return;
      card.style.cursor = 'pointer';
      card.setAttribute('tabindex', '0');
      card.setAttribute('role', 'link');
      card.dataset.newsCard = '1';
    });
  }

  /* ---------------------------------------------------------- Événements */
  document.addEventListener('click', function (e) {
    // Loupe : ouvrir / fermer la recherche
    if (e.target.closest('#news-region [data-search-toggle]')) {
      var wrap = searchWrap();
      setSearchOpen(!(wrap && wrap.classList.contains('is-open')));
      return;
    }

    // Boutons de type, pagination, effacement de la recherche
    var link = e.target.closest('#news-region .news-type-switch__btn, #news-region .actualites-pagination a, #news-region .news-search__clear');
    if (link && !e.metaKey && !e.ctrlKey && !e.shiftKey && e.button === 0) {
      e.preventDefault();
      load(link.href, {
        scroll: !!link.closest('.actualites-pagination'),
        focusSearch: link.classList.contains('news-search__clear')
      });
      return;
    }

    // Cartes remplacées : clic sur toute la carte
    var card = e.target.closest('#news-region .actualite-card[data-news-card]');
    if (card && !e.target.closest('a, button, input')) {
      var target = card.querySelector('.actualite-link');
      if (target) window.location.href = target.href;
      return;
    }

    // Clic à l'extérieur : referme la recherche si elle est vide
    var openWrap = region.querySelector('[data-search-wrap].is-open');
    if (openWrap && !openWrap.contains(e.target)) {
      var input = openWrap.querySelector('#news-search-input');
      if (input && !input.value.trim()) setSearchOpen(false);
    }
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && region.querySelector('[data-search-wrap].is-open')) {
      setSearchOpen(false);
      var toggle = region.querySelector('[data-search-toggle]');
      if (toggle) toggle.focus();
    }
    var card = e.target.closest && e.target.closest('#news-region .actualite-card[data-news-card]');
    if (card && (e.key === 'Enter' || e.key === ' ')) {
      e.preventDefault();
      var target = card.querySelector('.actualite-link');
      if (target) window.location.href = target.href;
    }
  });

  document.addEventListener('submit', function (e) {
    var form = e.target.closest('#news-region .news-search');
    if (!form) return;
    e.preventDefault();
    var url = new URL(form.getAttribute('action'), window.location.href);
    url.search = '';
    new FormData(form).forEach(function (value, key) {
      if (String(value).trim() !== '') url.searchParams.set(key, value);
    });
    load(url.toString(), { focusSearch: true });
  });

  // Boutons Précédent / Suivant du navigateur
  window.history.replaceState({ newsRegion: true }, '', window.location.href);
  window.addEventListener('popstate', function (e) {
    if (e.state && e.state.newsRegion) load(window.location.href, {}, false);
  });
})();
