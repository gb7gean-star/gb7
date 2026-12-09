/* ==========================================================================
   SEGUE INSTAA — catálogo estilo TurboGram (home + redes sociais)
   Código próprio, inspirado no comportamento observado no turbogram.shop:
   - botões [data-tg-sheet-open] abrem a gaveta (bottom sheet no mobile,
     modal no desktop); [data-tg-sheet-close], overlay, Esc e o botão
     voltar do navegador fecham;
   - trilho horizontal com botões anterior/próximo e dica de rolagem;
     roda do mouse rola o trilho na horizontal e arrastar com o mouse
     também rola (sem quebrar o clique em "Comprar agora"); a barra de
     rolagem é escondida e o snap alinha 1 card por vista (2 no desktop);
   - linha de quantidade personalizada abaixo dos pacotes, com validação
     no navegador e total proporcional na hora (o servidor recalcula);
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
    function cardStep() {
      // Uma seta avança exatamente 1 card (o snap alinha no início
      // do card, sem deixar meio card cortado na borda).
      var card = rail.querySelector('.premium-card');
      if (!card) return rail.clientWidth;
      var gap = 12;
      try {
        var cs = window.getComputedStyle(rail);
        gap = parseFloat(cs.columnGap || cs.gap) || 12;
      } catch (e) {}
      return card.offsetWidth + gap;
    }
    function move(direction) {
      rail.scrollBy({ left: direction * cardStep(), behavior: reduceMotion ? 'auto' : 'smooth' });
    }
    function snapRailToCard() {
      // Encaixa no card mais próximo: em repouso nenhum card fica
      // cortado na borda. As posições de encaixe são múltiplos de
      // cardStep() (largura do card + gap), iguais às da seta e às do
      // scroll-snap nativo — que não reage sozinho quando o arraste
      // solta com o snap desligado durante o arrastar (is-dragging).
      var max = rail.scrollWidth - rail.clientWidth;
      if (max <= 2) return;
      var step = cardStep();
      if (step <= 0) return;
      var target = Math.round(rail.scrollLeft / step) * step;
      target = Math.max(0, Math.min(max, target));
      if (Math.abs(target - rail.scrollLeft) > 1) {
        rail.scrollTo({ left: target, behavior: reduceMotion ? 'auto' : 'smooth' });
      }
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

    /* Roda do mouse sobre o trilho: rola na horizontal. Só assume a
       roda quando o trilho pode rolar nessa direção; no limite, a
       rolagem vertical passa para o sheet normalmente. */
    var wheelSnapTimer = null;
    rail.addEventListener('wheel', function (e) {
      if (e.deltaX) return; // já é rolagem horizontal
      var max = rail.scrollWidth - rail.clientWidth;
      if (max <= 2) return;
      var goingRight = e.deltaY > 0;
      if ((goingRight && rail.scrollLeft >= max - 1) || (!goingRight && rail.scrollLeft <= 1)) return;
      e.preventDefault();
      rail.scrollLeft += e.deltaY;
      // Ao fim da rolagem pela roda, encaixa no card mais próximo.
      if (wheelSnapTimer) clearTimeout(wheelSnapTimer);
      wheelSnapTimer = setTimeout(function () { if (!dragging) snapRailToCard(); }, 120);
    }, { passive: false });

    /* Arrastar com o mouse (desktop): segura e arrasta para rolar.
       Um clique simples continua abrindo o checkout — só o clique
       que fecha um arrastar é suprimido. Toque (celular) usa a
       rolagem nativa (touch-action: pan-x no CSS). */
    var dragging = false, dragMoved = false, dragStartX = 0, dragStartLeft = 0, captureId = null;
    rail.addEventListener('pointerdown', function (e) {
      if (e.pointerType !== 'mouse' || e.button !== 0) return;
      dragging = true; dragMoved = false; captureId = null;
      dragStartX = e.clientX; dragStartLeft = rail.scrollLeft;
      rail.classList.add('is-dragging');
      /* Sem setPointerCapture aqui: capturar no pointerdown retargeta
         o clique para o trilho e o botão "Comprar agora" nunca recebe
         o clique (só teclado funcionava). A captura só entra quando
         o arrastar de fato começa (ver pointermove). */
    });
    rail.addEventListener('pointermove', function (e) {
      if (!dragging || e.pointerType !== 'mouse') return;
      var dx = e.clientX - dragStartX;
      if (Math.abs(dx) > 5) {
        dragMoved = true;
        if (captureId === null) {
          captureId = e.pointerId;
          try { rail.setPointerCapture(e.pointerId); } catch (err) {}
        }
      }
      if (dragMoved) rail.scrollLeft = dragStartLeft - dx;
    });
    function endDrag() {
      if (!dragging) return;
      dragging = false;
      rail.classList.remove('is-dragging');
      if (captureId !== null) {
        try { rail.releasePointerCapture(captureId); } catch (err) {}
        captureId = null;
      }
      if (dragMoved) {
        // Ao soltar, encaixa no card mais próximo (o snap nativo não
        // reage sozinho quando volta a valer depois do arraste).
        snapRailToCard();
        // O clique que fecha o arrastar chega logo depois; se não
        // chegar (soltou fora do trilho), limpa o sinalizador.
        setTimeout(function () { dragMoved = false; }, 250);
      }
    }
    rail.addEventListener('pointerup', endDrag);
    rail.addEventListener('pointercancel', endDrag);
    rail.addEventListener('click', function (e) {
      if (dragMoved) {
        e.preventDefault();
        e.stopPropagation();
        dragMoved = false;
      }
    }, true);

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

  /* ---------- Quantidade personalizada (sheet/drawer) ----------
     Valida no navegador (inteiro dentro de [min, max]) e mostra o
     total na hora; o servidor recalcula e valida de novo no checkout. */
  document.querySelectorAll('[data-tg-custom-qty]').forEach(function (form) {
    var input = form.querySelector('.tg-custom-qty__input');
    var total = form.querySelector('.tg-custom-qty__total');
    var error = form.querySelector('.tg-custom-qty__error');
    var hidden = form.querySelector('input[name="custom_quantity"]');
    if (!input || !hidden) return;
    var min = parseInt(form.getAttribute('data-min'), 10) || 1;
    var max = parseInt(form.getAttribute('data-max'), 10) || min;
    var unit = parseFloat(form.getAttribute('data-unit')) || 0;
    // Preços finais dos pacotes do grupo (quantidade -> preço com
    // o desconto daquele pacote): quantidade exata usa o preço do
    // pacote; as demais, o proporcional do unitário.
    var packages = {};
    try { packages = JSON.parse(form.getAttribute('data-packages') || '{}'); } catch (e) { packages = {}; }
    function fmtBRL(v) {
      return 'R$ ' + v.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, ".");
    }
    function showError(msg) {
      if (!error) return;
      if (msg) { error.textContent = msg; error.style.display = ''; }
      else { error.style.display = 'none'; }
    }
    function refreshTotal() {
      var raw = input.value.trim();
      if (!raw || !/^\d+$/.test(raw)) { total.textContent = ''; showError(''); return; }
      var qty = parseInt(raw, 10);
      if (qty < min || qty > max) {
        total.textContent = '';
        showError('Quantidade de ' + min.toLocaleString('pt-BR') + ' a ' + max.toLocaleString('pt-BR') + '.');
        return;
      }
      showError('');
      var exact = packages[String(qty)];
      if (exact !== undefined && exact !== null) {
        total.textContent = fmtBRL(Math.max(0.01, parseFloat(exact)));
        return;
      }
      total.textContent = fmtBRL(Math.max(0.01, Math.round(unit * qty * 100) / 100));
    }
    input.addEventListener('input', refreshTotal);
    form.addEventListener('submit', function (e) {
      var raw = input.value.trim();
      if (!raw || !/^\d+$/.test(raw)) {
        e.preventDefault();
        showError('Digite uma quantidade válida (somente números).');
        input.focus();
        return;
      }
      var qty = parseInt(raw, 10);
      if (qty < min || qty > max) {
        e.preventDefault();
        showError('Quantidade de ' + min.toLocaleString('pt-BR') + ' a ' + max.toLocaleString('pt-BR') + '.');
        input.focus();
        return;
      }
      hidden.value = qty;
    });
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
