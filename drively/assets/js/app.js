/* Drively — interface behaviour */
(function () {
  'use strict';

  var header = document.querySelector('[data-header]');
  if (header) {
    var onScroll = function () {
      header.classList.toggle('is-scrolled', window.scrollY > 8);
    };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  /* Toasts ---------------------------------------------------------------- */
  document.querySelectorAll('.toast').forEach(function (toast) {
    var close = function () {
      if (toast.classList.contains('is-leaving')) return;
      toast.classList.add('is-leaving');
      setTimeout(function () { toast.remove(); }, 320);
    };
    var btn = toast.querySelector('[data-toast-close]');
    if (btn) btn.addEventListener('click', close);
    setTimeout(close, 6000);
  });

  /* Reveal on scroll ------------------------------------------------------ */
  var reveal = document.querySelectorAll('[data-reveal]');
  if ('IntersectionObserver' in window && reveal.length) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    reveal.forEach(function (el) { io.observe(el); });
  } else {
    reveal.forEach(function (el) { el.classList.add('is-visible'); });
  }

  /* Date pickers ---------------------------------------------------------- */
  var pad = function (n) { return String(n).padStart(2, '0'); };
  var toInputValue = function (date) {
    return date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate()) +
      'T' + pad(date.getHours()) + ':' + pad(date.getMinutes());
  };

  document.querySelectorAll('[data-pickup]').forEach(function (pickup) {
    var scope = pickup.closest('form') || document;
    var ret = scope.querySelector('[data-return]');
    if (!ret) return;

    var sync = function () {
      if (!pickup.value) return;
      ret.min = pickup.value;
      if (ret.value && ret.value <= pickup.value) {
        var d = new Date(pickup.value);
        d.setDate(d.getDate() + 1);
        ret.value = toInputValue(d);
      }
    };
    pickup.addEventListener('change', sync);
    sync();
  });

  /* Demo credential fill -------------------------------------------------- */
  document.querySelectorAll('[data-demo-email]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var email = document.querySelector('#email');
      var password = document.querySelector('#password');
      if (email) email.value = btn.getAttribute('data-demo-email');
      if (password) password.value = btn.getAttribute('data-demo-password');
      if (email) email.focus();
    });
  });

  /* Confirmation prompts -------------------------------------------------- */
  document.querySelectorAll('[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!window.confirm(form.getAttribute('data-confirm'))) {
        event.preventDefault();
      }
    });
  });

  /* Dropdown close on outside click --------------------------------------- */
  document.querySelectorAll('details.account, details.mobile-menu').forEach(function (details) {
    document.addEventListener('click', function (event) {
      if (details.open && !details.contains(event.target)) details.open = false;
    });
    details.querySelectorAll('a').forEach(function (link) {
      link.addEventListener('click', function () { details.open = false; });
    });
  });

  /* Active filters: remove one query parameter ---------------------------- */
  document.querySelectorAll('[data-remove-param]').forEach(function (link) {
    link.addEventListener('click', function (event) {
      event.preventDefault();
      var url = new URL(window.location.href);
      url.searchParams.delete(link.getAttribute('data-remove-param'));
      window.location.href = url.toString();
    });
  });

  /* Client-side table filter --------------------------------------------- */
  document.querySelectorAll('[data-table-filter]').forEach(function (input) {
    var table = document.getElementById(input.getAttribute('data-table-filter'));
    if (!table) return;
    input.addEventListener('input', function () {
      var term = input.value.trim().toLowerCase();
      table.querySelectorAll('tbody tr[data-search]').forEach(function (row) {
        row.style.display = row.getAttribute('data-search').indexOf(term) !== -1 ? '' : 'none';
      });
    });
  });

  /* Payment balance auto-fill -------------------------------------------- */
  var balanceSelect = document.querySelector('[data-balance-select]');
  var balanceTarget = document.querySelector('[data-balance-target]');
  if (balanceSelect && balanceTarget) {
    balanceSelect.addEventListener('change', function () {
      var option = balanceSelect.options[balanceSelect.selectedIndex];
      balanceTarget.value = option && option.getAttribute('data-balance') ? option.getAttribute('data-balance') : '';
    });
  }
})();
