/**
 * v3.13.0 — 网站改造落地页 / 免费体检
 * 1) 免费自助体检（纯本地计分，无请求、无第三方 SDK）
 * 2) 锚点平滑滚动
 *
 * 体检支持同一页面多个实例：每个 .hireai-checkup 独立初始化，
 * 状态保存在各自闭包里，所有查询都以 root 为作用域。
 */
(function () {
  'use strict';

  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var scrollBehavior = reduceMotion ? 'auto' : 'smooth';

  var TOTAL = 10;
  var GROUPS = ['content', 'update', 'i18n'];

  function bandFor(score) {
    if (score <= 3) return 'critical';
    if (score <= 6) return 'fragile';
    if (score <= 8) return 'solid';
    return 'healthy';
  }

  function initCheckup(root) {
    var form = root.querySelector('[data-sr-check-form]');
    var result = root.querySelector('[data-sr-check-result]');
    if (!form || !result) return;

    var layout = root.querySelector('.sr-check__layout');
    var adviceList = result.querySelector('[data-sr-advice-list]');
    var bandEl = result.querySelector('[data-sr-band]');
    var scoreEl = result.querySelector('[data-sr-score]');
    var ring = result.querySelector('[data-sr-score-ring]');

    function collect() {
      var items = Array.prototype.slice.call(form.querySelectorAll('[data-sr-check-item]'));
      var score = 0;
      var groups = {};

      GROUPS.forEach(function (key) {
        groups[key] = { got: 0, total: 0 };
      });

      items.forEach(function (item) {
        var key = item.getAttribute('data-group') || 'content';
        if (!groups[key]) groups[key] = { got: 0, total: 0 };
        groups[key].total += 1;
        if (item.checked) {
          score += 1;
          groups[key].got += 1;
        }
      });

      return { score: score, groups: groups };
    }

    function ratio(group) {
      if (!group || !group.total) return 1;
      return group.got / group.total;
    }

    function render() {
      var data = collect();
      var score = data.score;
      var band = bandFor(score);

      if (ring) {
        ring.style.setProperty('--sr-score', (score / TOTAL * 360) + 'deg');
      }
      if (scoreEl) {
        scoreEl.textContent = String(score);
      }
      if (bandEl) {
        bandEl.textContent = result.getAttribute('data-band-' + band) || '';
        bandEl.setAttribute('data-band', band);
      }

      if (adviceList) {
        adviceList.textContent = '';
        var good = score >= 7;
        var advice = [];

        // 1) 未勾选项就是最低分项：按题号取各自的专属建议，最多 3 条
        Array.prototype.forEach.call(form.querySelectorAll('[data-sr-check-item]'), function (item) {
          if (advice.length >= 3 || item.checked) return;
          var text = (item.getAttribute('data-advice') || '').trim();
          if (text !== '') advice.push(text);
        });

        // 2) 不足 3 条时，用得分最高分组（已达标）的「保持」建议补齐
        GROUPS.slice().sort(function (a, b) {
          return ratio(data.groups[b]) - ratio(data.groups[a]);
        }).forEach(function (key) {
          if (advice.length >= 3) return;
          var text = result.getAttribute('data-advice-' + key + (good ? '-good' : '')) || '';
          if (text === '') text = result.getAttribute('data-advice-' + key) || '';
          if (text !== '' && advice.indexOf(text) === -1) advice.push(text);
        });

        advice.slice(0, 3).forEach(function (text) {
          var li = document.createElement('li');
          li.textContent = text;
          adviceList.appendChild(li);
        });
      }

      result.hidden = false;
      if (layout) layout.classList.remove('is-awaiting');

      result.scrollIntoView({ behavior: scrollBehavior, block: 'start' });
    }

    if (layout) layout.classList.add('is-awaiting');
    result.hidden = true;

    form.addEventListener('submit', function (event) {
      event.preventDefault();
      render();
    });

    form.addEventListener('reset', function () {
      window.setTimeout(function () {
        result.hidden = true;
        if (layout) layout.classList.add('is-awaiting');
        if (adviceList) adviceList.textContent = '';
        if (bandEl) {
          bandEl.textContent = '';
          bandEl.removeAttribute('data-band');
        }
      }, 0);
    });
  }

  Array.prototype.forEach.call(document.querySelectorAll('.hireai-checkup'), initCheckup);

  document.addEventListener('click', function (event) {
    var target = event.target instanceof Element ? event.target : null;
    if (!target) return;
    var trigger = target.closest('[data-sr-scroll]');
    if (!trigger) return;

    var href = trigger.getAttribute('href') || '';
    if (href.charAt(0) !== '#') return;
    var section = document.querySelector(href);
    if (!section) return;

    event.preventDefault();
    section.scrollIntoView({ behavior: scrollBehavior, block: 'start' });
    if (window.history && window.history.replaceState) {
      window.history.replaceState(null, '', href);
    }
    if (trigger.hasAttribute('data-sr-check-cta')) {
      section.setAttribute('tabindex', '-1');
      section.focus({ preventScroll: true });
    }
  });
})();
