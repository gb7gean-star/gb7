/* ==========================================================================
   SEGUE INSTAA — catálogo estilo TurboGram (home + redes sociais)
   Código próprio, inspirado no comportamento observado no turbogram.shop:
   - botões [data-tg-sheet-open] abrem a gaveta (bottom sheet no mobile,
     modal no desktop); [data-tg-sheet-close], overlay, Esc e o botão
     voltar do navegador fecham;
   - trilho horizontal com botões anterior/próximo e dica de rolagem;
   - select [data-tg-sort] reordena os cards por preço, quantidade ou
     custo por unidade;
   - botões [data-tg-net-filter] filtram a grade de categorias por rede;
   - #cat-<id> na URL abre a gaveta da categoria ao carregar.
   Não altera checkout, preços ou lógica — só interação do catálogo.
   ========================================================================== */
(function () {
  'use strict';

  var overlay = document.querySelector('.tg-overlay');
  var openStack = [];

  function focusableIn(el) {
    return Array.prototype.filter.call(
      el.querySelectorAll('button, a[href], select, input, [tabindex]:not([tabindex="-1"])'),
      function (n) { return !n.disabled && n.offsetParent !== null; }
    );
  }

  function lockScroll(lock) {
    document.documentElement.style.overflow = lock ? 'hidden' : '';
  }

  function showOverlay() { if (overlay) overlay.classList.add('is-open'); }
  function hideOverlay() { if (overlay && openStack.length === 0) overlay.classList.remove('is-open'); }

  function openSheet(sheet, trigger) {
    if (!sheet || sheet.classList.contains('is-open')) return;
    sheet._tgTrigger = trigger || document.activeElement;
    sheet.setAttribute('aria-hidden', 'false');
    sheet.classList.add('is-open');
    openStack.push(sheet);
    showOverlay();
    lockScroll(true);
    var target = sheet.querySelector('[data-tg-autofocus]') || focusableIn(sheet)[0];
    if (target) { try { target.focus({ preventScroll: true }); } catch (e) {} }
  }

  function closeSheet(sheet) {
    if (!sheet || !sheet.classList.contains('is-open')) return;
    sheet.classList.remove('is-open');
    sheet.setAttribute('aria-hidden', 'true');
    openStack = openStack.filter(function (s) { return s !== sheet; });
    hideOverlay();
    if (openStack.length === 0) lockScroll(false);
    var trigger = sheet._tgTrigger;
    if (trigger && trigger.focus) { try { trigger.focus({ preventScroll: true }); } catch (e) {} }
  }

  function closeTopSheet() {
    if (openStack.length) closeSheet(openStack[openStack.length - 1]);
  }

  document.addEventListener('click', function (e) {
    var opener = e.target.closest ? e.target.closest('[data-tg-sheet-open]') : null;
    if (opener) {
      e.preventDefault();
      var sheet = document.getElementById(opener.getAttribute('data-tg-sheet-open'));
      if (sheet) openSheet(sheet, opener);
      return;
    }
    var closer = e.target.closest ? e.target.closest('[data-tg-sheet-close]') : null;
    if (closer) {
      var s = closer.closest('.tg-sheet');
      if (s) closeSheet(s);
      return;
    }
    if (overlay && e.target === overlay) closeTopSheet();
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeTopSheet();
    if (e.key === 'Tab' && openStack.length) {
      var sheet = openStack[openStack.length - 1];
      var items = focusableIn(sheet);
      if (!items.length) return;
      var first = items[0], last = items[items.length - 1];
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }
  });

  /* ---------- Trilho de pacotes (home) ---------- */
  document.querySelectorAll('.tg-catalog').forEach(function (category) {
    var rail = category.querySelector('.tg-package-rail');
    if (!rail) return;
    var nav = category.querySelector('.tg-rail-nav');
    var prev = category.querySelector('[data-tg-prev]');
    var next = category.querySelector('[data-tg-next]');
    var hint = category.querySelector('.tg-rail-hint');
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function update() {
      var max = rail.scrollWidth - rail.clientWidth;
      if (prev) prev.disabled = rail.scrollLeft <= 2;
      if (next) next.disabled = rail.scrollLeft >= max - 2;
      if (hint) hint.textContent = max > 2 ? 'Deslize para comparar os pacotes' : 'Todos os pacotes desta categoria';
      if (nav) nav.hidden = false;
    }
    function move(direction) {
      rail.scrollBy({ left: direction * (rail.clientWidth * 0.85), behavior: reduceMotion ? 'auto' : 'smooth' });
    }
    if (prev) prev.addEventListener('click', function () { move(-1); });
    if (next) next.addEventListener('click', function () { move(1); });
    rail.addEventListener('scroll', update, { passive: true });
    rail.addEventListener('keydown', function (e) {
      if (e.target !== rail) return;
      if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
        e.preventDefault();
        move(e.key === 'ArrowRight' ? 1 : -1);
      }
    });

    var sort = category.querySelector('[data-tg-sort]');
    if (sort) {
      sort.addEventListener('change', function () {
        var mode = sort.value;
        var cards = Array.prototype.slice.call(rail.querySelectorAll('.premium-card'));
        cards.sort(function (a, b) {
          var key = mode === 'qty-desc' ? 'qty' : mode === 'unit-asc' ? 'unit' : 'price';
          var diff = Number(a.dataset[key]) - Number(b.dataset[key]);
          return (mode === 'price-desc' || mode === 'qty-desc') ? -diff : diff;
        });
        cards.forEach(function (card) { rail.appendChild(card); });
        rail.scrollLeft = 0;
        update();
      });
    }

    if (window.ResizeObserver) { new ResizeObserver(update).observe(rail); }
    window.addEventListener('resize', update);
    update();
  });

  /* ---------- Filtro por rede (home) ---------- */
  var filterBtns = document.querySelectorAll('[data-tg-net-filter]');
  var netCountDisplay = document.querySelector('[data-tg-net-count-display]');
  if (filterBtns.length) {
    filterBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        filterBtns.forEach(function (b) {
          b.classList.toggle('is-active', b === btn);
          b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
        });
        var net = btn.getAttribute('data-tg-net-filter');
        document.querySelectorAll('.tgc[data-tg-net]').forEach(function (card) {
          card.style.display = (net === 'all' || card.getAttribute('data-tg-net') === net) ? '' : 'none';
        });
        if (netCountDisplay) {
          var n = btn.getAttribute('data-tg-net-count');
          if (n !== null) netCountDisplay.textContent = n;
        }
      });
    });
    /* Rede padrão (ex.: Instagram) já filtrada ao carregar a home. */
    var netBar = document.querySelector('[data-tg-net-bar]');
    if (netBar) {
      var defNet = netBar.getAttribute('data-tg-net-default');
      if (defNet) {
        var defBtn = netBar.querySelector('[data-tg-net-filter="' + defNet + '"]');
        if (defBtn) defBtn.click();
      }
    }
  }

  /* ---------- Rolagem suave para #categorias ---------- */
  document.querySelectorAll('[data-scroll-categories]').forEach(function (el) {
    el.addEventListener('click', function (e) {
      var target = document.getElementById('categorias');
      if (!target) return;
      e.preventDefault();
      target.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  });

  /* ---------- Abrir gaveta por #cat-<id> na URL ---------- */
  function openFromHash() {
    var hash = window.location.hash || '';
    var m = hash.match(/^#cat-(\d+)$/);
    if (!m) return;
    var sheet = document.getElementById('tgcat-' + m[1]) || document.getElementById('drawer-cat-' + m[1]);
    if (sheet) openSheet(sheet, null);
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', openFromHash);
  } else {
    openFromHash();
  }
  window.addEventListener('hashchange', openFromHash);
})();
