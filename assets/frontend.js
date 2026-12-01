(function () {
  'use strict';

  function init() {
  function closeSiblings(item) {
    var parent = item.parentElement;
    if (!parent) return;
    Array.prototype.forEach.call(parent.children, function (sibling) {
      if (sibling !== item && sibling.classList.contains('open')) {
        sibling.classList.remove('open');
        var button = sibling.querySelector(':scope > .orch-sub-toggle');
        if (button) button.setAttribute('aria-expanded', 'false');
      }
    });
  }

  document.querySelectorAll('.orch-ui .menu, .orch-ui .fmenu').forEach(function (menu) {
    menu.querySelectorAll('li.menu-item-has-children').forEach(function (item) {
      var submenu = item.querySelector(':scope > ul.sub');
      var link = item.querySelector(':scope > a');
      if (!submenu || !link || item.querySelector(':scope > .orch-sub-toggle')) return;

      var toggle = document.createElement('button');
      toggle.type = 'button';
      toggle.className = 'tgl orch-sub-toggle';
      toggle.setAttribute('aria-expanded', 'false');
      toggle.setAttribute('aria-label', 'Открыть вложенное меню');
      toggle.innerHTML = '<svg class="chev" viewBox="0 0 10 10" aria-hidden="true"><path d="M1 3l4 4 4-4"/></svg>';
      link.insertAdjacentElement('afterend', toggle);
    });
  });

  document.addEventListener('click', function (event) {
    var toggle = event.target.closest('.orch-ui .orch-sub-toggle');
    if (toggle) {
      var item = toggle.parentElement;
      var isOpen = !item.classList.contains('open');
      closeSiblings(item);
      item.classList.toggle('open', isOpen);
      toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
      toggle.setAttribute('aria-label', isOpen ? 'Закрыть вложенное меню' : 'Открыть вложенное меню');
      return;
    }

    var langButton = event.target.closest('.orch-ui [data-orch-lang] .lang__btn');
    if (langButton) {
      var lang = langButton.closest('[data-orch-lang]');
      var open = !lang.classList.contains('open');
      lang.classList.toggle('open', open);
      langButton.setAttribute('aria-expanded', open ? 'true' : 'false');
      return;
    }

    document.querySelectorAll('.orch-ui [data-orch-lang].open').forEach(function (lang) {
      if (!lang.contains(event.target)) {
        lang.classList.remove('open');
        var button = lang.querySelector('.lang__btn');
        if (button) button.setAttribute('aria-expanded', 'false');
      }
    });
  });

  document.querySelectorAll('.orch-header-ui .burger').forEach(function (burger) {
    burger.addEventListener('click', function () {
      var navId = burger.getAttribute('aria-controls');
      var nav = navId ? document.getElementById(navId) : null;
      if (!nav) return;
      var open = !nav.classList.contains('open');
      nav.classList.toggle('open', open);
      burger.setAttribute('aria-expanded', open ? 'true' : 'false');
      burger.setAttribute('aria-label', open ? 'Закрыть меню' : 'Открыть меню');
    });
  });

  var desktop = window.matchMedia('(min-width:1181px) and (hover:hover)');
  document.querySelectorAll('.orch-header-ui .menu > li').forEach(function (item) {
    item.addEventListener('mouseenter', function () {
      if (!desktop.matches || !item.classList.contains('menu-item-has-children')) return;
      closeSiblings(item);
      item.classList.add('open');
      var button = item.querySelector(':scope > .orch-sub-toggle');
      if (button) button.setAttribute('aria-expanded', 'true');
    });
    item.addEventListener('mouseleave', function () {
      if (!desktop.matches) return;
      item.classList.remove('open');
      var button = item.querySelector(':scope > .orch-sub-toggle');
      if (button) button.setAttribute('aria-expanded', 'false');
    });
  });

  document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') return;
    document.querySelectorAll('.orch-ui li.open').forEach(function (item) {
      item.classList.remove('open');
      var button = item.querySelector(':scope > .orch-sub-toggle');
      if (button) button.setAttribute('aria-expanded', 'false');
    });
    document.querySelectorAll('.orch-ui [data-orch-lang].open').forEach(function (lang) {
      lang.classList.remove('open');
      var button = lang.querySelector('.lang__btn');
      if (button) button.setAttribute('aria-expanded', 'false');
    });
  });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init, { once: true });
  } else {
    init();
  }
})();
