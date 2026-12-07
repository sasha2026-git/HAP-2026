/**
 * v3.13.0 — 咨询弹层
 * 微信（链接/二维码） + WhatsApp + 表单兜底；无请求、无第三方 SDK。
 */
(function () {
  'use strict';

  var modal = document.querySelector('[data-consult-modal]');
  if (!modal) return;

  var dialog = modal.querySelector('.consult-modal__dialog');
  var lastTrigger = null;
  var waLink = modal.querySelector('[data-consult-wa]');
  var formLink = modal.querySelector('[data-consult-form]');
  var wechatNote = modal.querySelector('[data-consult-wechat-note-text]');

  function fill(template, product, price) {
    return String(template || '')
      .replace(/\{product\}/g, product || '')
      .replace(/\{price\}/g, price || '')
      .replace(/\s*[（(]\s*[）)]/g, '');
  }

  function setTriggerData(trigger) {
    var product = trigger ? (trigger.getAttribute('data-product-name') || '') : '';
    var price = trigger ? (trigger.getAttribute('data-product-price') || '') : '';

    if (wechatNote) {
      wechatNote.textContent = fill(modal.getAttribute('data-wechat-note'), product, price);
    }

    if (waLink) {
      var waBase = modal.getAttribute('data-wa-base') || '';
      var text = fill(modal.getAttribute('data-wa-text'), product, price);
      waLink.href = waBase ? waBase + '?text=' + encodeURIComponent(text) : '#';
    }

    if (formLink) {
      var base = modal.getAttribute('data-form-base') || '/contact/';
      try {
        var url = new URL(base, window.location.origin);
        if (product) url.searchParams.set('product', product);
        if (price) url.searchParams.set('price', price);
        formLink.href = url.toString();
      } catch (error) {
        formLink.href = base;
      }
    }
  }

  function focusables() {
    return Array.prototype.slice.call(
      dialog.querySelectorAll('a[href], button:not([disabled]), input, textarea, select, [tabindex]:not([tabindex="-1"])')
    ).filter(function (element) {
      return element.offsetParent !== null;
    });
  }

  function open(trigger) {
    lastTrigger = trigger || null;
    setTriggerData(trigger);
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.classList.add('consult-modal-open');
    window.setTimeout(function () {
      var first = focusables()[0] || dialog;
      first.focus();
    }, 20);
  }

  function close() {
    if (!modal.classList.contains('is-open')) return;
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('consult-modal-open');
    if (lastTrigger && typeof lastTrigger.focus === 'function') {
      lastTrigger.focus();
    }
  }

  document.addEventListener('click', function (event) {
    var target = event.target instanceof Element ? event.target : null;
    if (!target) return;

    var opener = target.closest('[data-consult-open]');
    if (opener) {
      event.preventDefault();
      open(opener);
      return;
    }

    var closer = target.closest('[data-consult-close]');
    if (closer && modal.contains(closer)) {
      event.preventDefault();
      close();
    }
  });

  document.addEventListener('keydown', function (event) {
    if (!modal.classList.contains('is-open')) return;

    if (event.key === 'Escape' || event.key === 'Esc') {
      event.preventDefault();
      close();
      return;
    }

    if (event.key !== 'Tab') return;
    var items = focusables();
    if (!items.length) return;
    var first = items[0];
    var last = items[items.length - 1];
    if (event.shiftKey && document.activeElement === first) {
      event.preventDefault();
      last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault();
      first.focus();
    }
  });
})();
