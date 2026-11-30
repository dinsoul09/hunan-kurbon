// Плавный скролл (Lenis) и анимации при прокрутке (GSAP + ScrollTrigger).
// Библиотеки подключаются с CDN в HTML перед этим файлом.
// Если они не загрузились или у пользователя включено «уменьшить движение»,
// сайт работает как обычно — просто без анимаций.

(function () {
  'use strict';

  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (reduce || !window.gsap || !window.ScrollTrigger) return;

  var gsap = window.gsap;
  var ScrollTrigger = window.ScrollTrigger;
  gsap.registerPlugin(ScrollTrigger);

  // ---------- Плавный скролл ----------
  var lenis = null;
  if (window.Lenis) {
    lenis = new window.Lenis({ duration: 1.15, smoothWheel: true });
    // Lenis и ScrollTrigger работают от одного таймера GSAP, чтобы не было рывков.
    lenis.on('scroll', ScrollTrigger.update);
    gsap.ticker.add(function (time) { lenis.raf(time * 1000); });
    gsap.ticker.lagSmoothing(0);

    // Ссылки вида #projects прокручиваем через Lenis.
    document.querySelectorAll('a[href^="#"]').forEach(function (link) {
      link.addEventListener('click', function (e) {
        var id = link.getAttribute('href');
        if (id.length < 2) return;
        var target = document.querySelector(id);
        if (!target) return;
        e.preventDefault();
        lenis.scrollTo(target, { duration: 1.4 });
        history.pushState(null, '', id);
      });
    });
  }

  // ---------- Первый экран ----------
  var intro = gsap.timeline({ defaults: { ease: 'power3.out' } });
  intro
    .from('.news-bar, .site-header', { y: -24, opacity: 0, duration: 0.8, stagger: 0.08 })
    .from('.hero-content > *', { y: 36, opacity: 0, duration: 0.9, stagger: 0.12 }, '-=0.5');

  // Видео/фото на первом экране слегка уезжает и увеличивается при прокрутке (параллакс),
  // а текст плавно гаснет.
  document.querySelectorAll('.hero').forEach(function (hero) {
    var media = hero.querySelectorAll('.hero-media');
    var content = hero.querySelector('.hero-content');
    var scrub = { trigger: hero, start: 'top top', end: 'bottom top', scrub: true };
    if (media.length) gsap.to(media, { yPercent: 12, scale: 1.08, ease: 'none', scrollTrigger: scrub });
    if (content) gsap.to(content, { yPercent: -18, opacity: 0.2, ease: 'none', scrollTrigger: scrub });
  });

  // ---------- Появление блоков при прокрутке ----------
  // Заголовки разделов
  gsap.utils.toArray('.section-head, .section-row, .head-row, .news-intro, .request-intro').forEach(function (el) {
    gsap.from(el, {
      y: 40, opacity: 0, duration: 0.9, ease: 'power3.out',
      scrollTrigger: { trigger: el, start: 'top 85%', once: true }
    });
  });

  // Названия компаний группы — по одному
  gsap.from('.group-strip .label, .group-strip .names span', {
    y: 14, opacity: 0, duration: 0.6, stagger: 0.06, ease: 'power2.out', delay: 0.6
  });

  // Карточки и элементы списков появляются «волной»
  var batchTargets = [
    '.project-card', '.news-item', '.stat', '.gallery-grid img',
    '.info-card', '.stage-card', '.request-form', '.segmented'
  ].join(', ');
  gsap.set(batchTargets, { y: 60, opacity: 0 });
  ScrollTrigger.batch(batchTargets, {
    start: 'top 88%',
    once: true,
    onEnter: function (items) {
      gsap.to(items, {
        y: 0, opacity: 1, duration: 1, stagger: 0.12, ease: 'power3.out',
        clearProps: 'transform' // чтобы снова работал hover-эффект карточек из CSS
      });
    }
  });

  // Картинки проектов «раскрываются» снизу вверх
  gsap.utils.toArray('.project-card').forEach(function (card) {
    gsap.from(card, {
      clipPath: 'inset(18% 0% 0% 0% round 28px)',
      duration: 1.2, ease: 'power3.out',
      scrollTrigger: { trigger: card, start: 'top 88%', once: true },
      clearProps: 'clipPath'
    });
  });

  // После загрузки картинок пересчитываем позиции триггеров.
  window.addEventListener('load', function () { ScrollTrigger.refresh(); });
})();
