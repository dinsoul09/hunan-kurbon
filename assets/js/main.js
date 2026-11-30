// Hunan Kurbon Kazakhstan — скрипты публичных страниц

(function () {
  'use strict';

  // ---------- Плавающая шапка ----------
  // Шапка закреплена сверху. Пока видна полоса новости, шапка стоит под ней,
  // а когда шапка уходит с тёмного фото на светлую часть страницы — светлеет.
  var header = document.querySelector('.site-header');
  if (header) {
    var newsBar = document.querySelector('.news-bar');
    var heroBox = header.closest('.hero');
    var updateHeader = function () {
      var top = 12;
      if (newsBar) top = Math.max(12, newsBar.getBoundingClientRect().bottom + 10);
      header.style.setProperty('--header-top', top + 'px');
      if (heroBox) {
        var middle = top + header.offsetHeight / 2;
        header.classList.toggle('is-light', heroBox.getBoundingClientRect().bottom < middle);
      }
    };
    updateHeader();
    window.addEventListener('scroll', updateHeader, { passive: true });
    window.addEventListener('resize', updateHeader);
  }

  // ---------- Видео на первом экране ----------
  // Браузеры разрешают автозапуск только без звука, поэтому muted ставим и в JS.
  var video = document.getElementById('hero-video');
  if (video) {
    video.muted = true;
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduce) {
      video.pause();
    } else {
      var p = video.play();
      if (p && p.catch) p.catch(function () { /* остаётся постер */ });
    }
  }

  // ---------- «Перекатывающаяся» подложка у вкладок-таблеток ----------
  // Под кнопками одна тёмная плашка; она плавно едет к нажатой кнопке.
  document.querySelectorAll('.segmented').forEach(function (group) {
    var indicator = document.createElement('span');
    indicator.className = 'seg-indicator';
    indicator.setAttribute('aria-hidden', 'true');
    group.insertBefore(indicator, group.firstChild);
    group.classList.add('has-indicator', 'no-anim');

    var move = function () {
      var active = group.querySelector('button[aria-pressed="true"]');
      if (!active) { indicator.style.opacity = '0'; return; }
      indicator.style.opacity = '1';
      indicator.style.width = active.offsetWidth + 'px';
      indicator.style.height = active.offsetHeight + 'px';
      indicator.style.transform = 'translate(' + active.offsetLeft + 'px, ' + active.offsetTop + 'px)';
    };

    move();
    // Первую позицию ставим без анимации, дальше — плавно.
    requestAnimationFrame(function () { requestAnimationFrame(function () { group.classList.remove('no-anim'); }); });

    // Плашка следует за aria-pressed, кто бы его ни поменял.
    new MutationObserver(move).observe(group, { attributes: true, subtree: true, attributeFilter: ['aria-pressed'] });
    // Если кнопки изменили размер (например, сайт перевели на другой язык и надписи
    // стали короче), подложку нужно поставить заново — сразу, без анимации.
    if (window.ResizeObserver) {
      var resizeWatcher = new ResizeObserver(function () {
        group.classList.add('no-anim');
        move();
        requestAnimationFrame(function () {
          requestAnimationFrame(function () { group.classList.remove('no-anim'); });
        });
      });
      group.querySelectorAll('button').forEach(function (b) { resizeWatcher.observe(b); });
    }
    window.addEventListener('resize', move);
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(move);
  });

  // ---------- Вкладки «Весь цикл строительства» ----------
  var STAGES = [
    {
      zh: '设计',
      title: 'Проектирование',
      desc: 'Изучаем участок и готовим документацию, по которой объект можно строить.',
      points: ['Топографические и инженерно-геологические изыскания', 'Концепция и планировочные решения', 'Рабочая проектная документация'],
      caption: 'Планировочная схема жилого комплекса, фрагмент'
    },
    {
      zh: '生产',
      title: 'Производство',
      desc: 'Изготавливаем конструкции для будущего здания на собственной базе.',
      points: ['Металлические окна и двери', 'Фасадные конструкции и витражи', 'Профили и остекление'],
      caption: 'Производство оконных конструкций, иллюстрация'
    },
    {
      zh: '建设',
      title: 'Строительство',
      desc: 'Возводим корпуса и жилые дома и подключаем их к инженерным сетям.',
      points: ['Жилые здания и производственные корпуса', 'Автодороги и инженерные сети', 'Монтаж навесного фасада'],
      caption: 'Эскиз производственного корпуса, иллюстрация'
    },
    {
      zh: '交付',
      title: 'Сдача объекта',
      desc: 'Завершаем работы и передаём готовый объект заказчику.',
      points: ['Благоустройство территории', 'Исполнительная документация', 'Передача объекта заказчику'],
      caption: 'Архитектурный образ жилого комплекса, концепция'
    }
  ];

  var tabs = document.getElementById('stage-tabs');
  if (tabs) {
    var buttons = tabs.querySelectorAll('button');
    var images = document.querySelectorAll('#stage-media img');
    var el = function (id) { return document.getElementById(id); };
    var card = tabs.parentNode.querySelector('.stage-card');
    var current = 0;
    var timer = null;
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Картинки «перелистываются»: прошлые этапы уезжают влево, следующие ждут справа.
    var showStage = function (i) {
      if (i === current) return;
      current = i;
      buttons.forEach(function (b, idx) { b.setAttribute('aria-pressed', idx === i ? 'true' : 'false'); });
      images.forEach(function (img, idx) {
        img.classList.toggle('is-active', idx === i);
        img.classList.toggle('is-before', idx < i);
      });
      // Текст сначала гаснет, потом меняется и снова появляется.
      if (reduceMotion || !card) { fillText(i); return; }
      card.classList.add('is-switching');
      clearTimeout(timer);
      timer = setTimeout(function () {
        fillText(current);
        card.classList.remove('is-switching');
      }, 250);
    };

    var fillText = function (i) {
      var s = STAGES[i];
      el('stage-zh').textContent = s.zh;
      el('stage-count').textContent = 'ЭТАП 0' + (i + 1) + ' / 04';
      el('stage-title').textContent = s.title;
      el('stage-desc').textContent = s.desc;
      el('stage-caption').textContent = s.caption;
      var list = el('stage-points');
      list.innerHTML = '';
      s.points.forEach(function (text) {
        var li = document.createElement('li');
        li.textContent = text;
        list.appendChild(li);
      });
    };

    buttons.forEach(function (b) {
      b.addEventListener('click', function () { showStage(Number(b.dataset.stage)); });
    });
  }

  // ---------- Форма заявки: выбор кнопками ----------
  var form = document.getElementById('request-form');
  if (form) {
    var channelName = document.getElementById('channel-name');

    // ---- Пошаговая форма: на экране всегда один шаг ----
    var TOTAL_STEPS = 3;
    var currentStep = 1;
    var progressBar = document.getElementById('form-progress-bar');
    var advanceTimer = null;

    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var LEAVE_MS = 180;   // старый вопрос уезжает
    var RESIZE_MS = 420;  // карточка меняет высоту
    var busy = false;

    var stepEls = function (n) { return form.querySelectorAll('.form-step[data-step="' + n + '"]'); };

    var showStep = function (step, forward) {
      form.querySelectorAll('.form-step').forEach(function (el) {
        var isCurrent = Number(el.dataset.step) === step;
        el.classList.toggle('is-hidden', !isCurrent);
        el.classList.remove('enter-next', 'enter-prev', 'leave-next', 'leave-prev');
        if (isCurrent && forward !== null) {
          void el.offsetWidth; // перезапуск CSS-анимации
          el.classList.add(forward ? 'enter-next' : 'enter-prev');
        }
      });
    };

    var goToStep = function (step, instant) {
      if (busy || step === currentStep && !instant) return;
      var forward = step > currentStep;
      var from = currentStep;
      currentStep = step;
      clearTimeout(advanceTimer);
      if (progressBar) progressBar.style.width = (step / TOTAL_STEPS * 100) + '%';

      if (instant || reduceMotion) {
        showStep(step, null);
        afterChange(step);
        return;
      }

      busy = true;
      // 1) старый вопрос плавно уезжает
      stepEls(from).forEach(function (el) { el.classList.add(forward ? 'leave-next' : 'leave-prev'); });

      setTimeout(function () {
        // 2) запоминаем высоту, меняем вопрос и плавно подгоняем высоту карточки
        var oldH = form.offsetHeight;
        showStep(step, forward);
        var newH = form.offsetHeight;
        if (form.animate && oldH !== newH) {
          form.style.overflow = 'hidden';
          var anim = form.animate([{ height: oldH + 'px' }, { height: newH + 'px' }],
            { duration: RESIZE_MS, easing: 'cubic-bezier(0.22, 0.61, 0.36, 1)' });
          anim.onfinish = function () { form.style.overflow = ''; };
        }
        busy = false;
        afterChange(step);
      }, LEAVE_MS);
    };

    var afterChange = function (step) {
      // Высота формы изменилась — сообщаем анимациям прокрутки.
      if (window.ScrollTrigger) setTimeout(function () { window.ScrollTrigger.refresh(); }, RESIZE_MS);
      // На последнем шаге сразу ставим курсор в поле «Имя»
      if (step === TOTAL_STEPS) {
        var nameInput = form.elements.name;
        if (nameInput && !nameInput.value) setTimeout(function () { nameInput.focus({ preventScroll: true }); }, 350);
      }
    };

    form.querySelectorAll('[data-back]').forEach(function (btn) {
      btn.addEventListener('click', function () { goToStep(Math.max(1, currentStep - 1)); });
    });
    goToStep(1, true);

    form.querySelectorAll('.chips[data-target]').forEach(function (group) {
      var input = document.getElementById(group.dataset.target);
      group.querySelectorAll('.chip').forEach(function (chip) {
        chip.addEventListener('click', function () {
          group.querySelectorAll('.chip').forEach(function (c) { c.setAttribute('aria-pressed', 'false'); });
          chip.setAttribute('aria-pressed', 'true');
          // У иконок способа связи текста нет, значение берём из data-value.
          input.value = chip.dataset.value || chip.textContent.trim();
          if (group.classList.contains('channels') && channelName) channelName.textContent = input.value;
          // Ответ на шаг 1 или 2 через мгновение переключает на следующий вопрос
          var step = Number(group.closest('.form-step').dataset.step);
          if (step < TOTAL_STEPS) {
            clearTimeout(advanceTimer);
            // совсем короткая пауза — только чтобы успела подсветиться выбранная кнопка
            advanceTimer = setTimeout(function () { goToStep(step + 1); }, 120);
          }
        });
      });
    });

    // Отправка заявки на сервер (api/request.php). Сервер сам проверяет все поля,
    // сохраняет заявку в базу и присылает уведомление менеджерам в Telegram.
    var sending = false;
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (sending) return;
      var status = document.getElementById('form-status');
      var submitBtn = form.querySelector('.btn-submit');
      var name = form.elements.name.value.trim();
      var phone = form.elements.phone.value.trim();
      if (!name || !phone) {
        status.textContent = 'Укажите имя и телефон, чтобы мы могли связаться с вами.';
        (name ? form.elements.phone : form.elements.name).focus();
        return;
      }
      if (phone.replace(/\D/g, '').length < 8) {
        status.textContent = 'Проверьте номер телефона, например +7 707 123 45 67. Иностранный номер пишите с кодом страны через «+».';
        form.elements.phone.focus();
        return;
      }

      sending = true;
      submitBtn.disabled = true;
      submitBtn.style.opacity = '0.6';
      status.textContent = 'Отправляем…';

      var done = function () {
        sending = false;
        submitBtn.disabled = false;
        submitBtn.style.opacity = '';
      };

      fetch(form.getAttribute('action'), {
        method: 'POST',
        body: new FormData(form),
        headers: { 'Accept': 'application/json' }
      })
        .then(function (res) {
          return res.json().catch(function () { return { ok: false }; });
        })
        .then(function (data) {
          done();
          if (data && data.ok) {
            status.textContent = data.message;
            form.elements.name.value = '';
            form.elements.phone.value = '';
            return;
          }
          status.textContent = (data && data.error) || 'Не удалось отправить заявку. Попробуйте ещё раз или позвоните нам.';
          // Если сервер не принял услугу или тип объекта — возвращаем на нужный шаг.
          if (data && data.field === 'service') goToStep(1);
          else if (data && data.field === 'object_type') goToStep(2);
          else if (data && data.field && form.elements[data.field]) form.elements[data.field].focus();
        })
        .catch(function () {
          done();
          status.textContent = 'Нет связи с сервером. Проверьте интернет и попробуйте ещё раз.';
        });
    });
  }
})();
