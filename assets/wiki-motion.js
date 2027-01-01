/*!
 * wiki-motion.js — optional motion layer for php-wiki.
 *
 * Does nothing unless <html data-motion="1"> is present, which the appearance
 * settings only emit when the "motion" switch is on. Adapted from the timing
 * ideas of xiaxia-motion-library
 * (https://github.com/xiaxia-motion/xiaxia-motion-library), MIT License,
 * Copyright (c) xiaxia-motion.
 */
(function () {
  'use strict';

  var root = document.documentElement;
  if (root.getAttribute('data-motion') !== '1') return;

  var reduceQuery = window.matchMedia
    ? window.matchMedia('(prefers-reduced-motion: reduce)')
    : null;
  var reduced = !!(reduceQuery && reduceQuery.matches);

  /**
   * Sticky header: add a shadow class once the page is scrolled, so the
   * content behind the translucent bar reads as a separate layer.
   */
  function trackHeader() {
    var header = document.querySelector('.site-header, .admin-header');
    if (!header) return;

    var frame = 0;
    function update() {
      frame = 0;
      header.classList.toggle('wx-scrolled', window.scrollY > 4);
    }
    function schedule() {
      if (frame) return;
      frame = window.requestAnimationFrame(update);
    }

    window.addEventListener('scroll', schedule, { passive: true });
    update();
  }

  /**
   * Scroll reveal for reading content. Elements are only wrapped once the
   * observer is available, so a failed or blocked script never hides text.
   */
  function revealContent() {
    if (reduced || !('IntersectionObserver' in window)) return;

    var selector = [
      '.markdown-body > h2',
      '.markdown-body > h3',
      '.markdown-body > p',
      '.markdown-body > pre',
      '.markdown-body > table',
      '.markdown-body > blockquote',
      '.markdown-body > ul',
      '.markdown-body > ol'
    ].join(',');

    var targets = Array.prototype.slice.call(document.querySelectorAll(selector));
    if (!targets.length) return;

    var limit = window.innerHeight * 0.92;
    var pending = targets.filter(function (el) {
      return el.getBoundingClientRect().top > limit;
    });

    if (!pending.length) return;

    pending.forEach(function (el) { el.classList.add('wx-reveal'); });

    var observer = new IntersectionObserver(function (entries) {
      var shown = 0;
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        // Stagger the first few items of each batch, like a list animation.
        entry.target.style.transitionDelay = (Math.min(shown, 4) * 45) + 'ms';
        entry.target.classList.add('wx-in');
        shown++;
        observer.unobserve(entry.target);
      });
    }, { rootMargin: '0px 0px -6% 0px', threshold: 0.1 });

    pending.forEach(function (el) { observer.observe(el); });
  }

  function start() {
    trackHeader();
    revealContent();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start, { once: true });
  } else {
    start();
  }
})();
