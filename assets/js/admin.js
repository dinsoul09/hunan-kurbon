// CRM заявок.
// Заявки приходят с сервера в <script id="page-data"> (admin/requests.php),
// смена статуса уходит в api/request-status.php вместе с CSRF-токеном.

(function () {
  'use strict';

  var pageData = JSON.parse(document.getElementById('page-data').textContent);
  // Статусы совпадают со значениями ENUM в database/schema.sql.
  var requests = pageData.requests;

  var STATUS_LABEL = { new: 'Новая', in_progress: 'В работе', closed: 'Закрыта' };
  var NEXT_STATUS = { new: 'in_progress', in_progress: 'closed', closed: 'new' };
  var ACTION_LABEL = { new: 'Взять в работу', in_progress: 'Закрыть', closed: 'Открыть заново' };

  // Иконки способа связи — те же, что в форме заявки на сайте.
  var CHANNEL_ICON = {
    'Звонок': { cls: 'call', path: 'M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1z' },
    'WhatsApp': { cls: 'wa', path: 'M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm4.5 12.1c-.25-.12-1.47-.72-1.7-.8-.23-.09-.4-.13-.56.12-.17.25-.64.8-.79.97-.14.17-.29.19-.54.06a6.7 6.7 0 0 1-3.3-2.9c-.25-.43.25-.4.71-1.33.08-.16.04-.3-.02-.43-.06-.12-.56-1.35-.77-1.85-.2-.48-.41-.42-.56-.42h-.48a.92.92 0 0 0-.67.31 2.8 2.8 0 0 0-.87 2.08 4.9 4.9 0 0 0 1.02 2.58 11.1 11.1 0 0 0 4.27 3.77c1.59.69 2.21.75 3 .63.49-.07 1.47-.6 1.68-1.18.2-.58.2-1.08.15-1.18-.07-.1-.23-.17-.48-.29z' },
    'Telegram': { cls: 'tg', path: 'M21.4 4.3 18.3 19c-.23 1.03-.85 1.29-1.71.8l-4.73-3.49-2.28 2.2c-.25.25-.46.46-.95.46l.34-4.82 8.77-7.92c.38-.34-.08-.53-.59-.19L6.3 12.86 1.63 11.4c-1.01-.32-1.03-1.01.21-1.5L20.1 2.86c.84-.31 1.58.2 1.3 1.44z' }
  };
  var SVG_NS = 'http://www.w3.org/2000/svg';

  var state = { filter: 'all', query: '' };
  var tbody = document.getElementById('requests-body');
  var search = document.getElementById('adm-search');
  var filterButtons = document.querySelectorAll('#filters button');
  var listCount = document.getElementById('list-count');

  function cell(text, className) {
    var td = document.createElement('td');
    if (className) td.className = className;
    td.textContent = text;
    return td;
  }

  function twoLines(main, sub, strong) {
    var td = document.createElement('td');
    var a = document.createElement('div');
    a.className = strong ? 'main strong' : 'main';
    a.textContent = main;
    var b = document.createElement('div');
    b.className = 'soft';
    b.textContent = sub;
    td.appendChild(a);
    td.appendChild(b);
    return td;
  }

  // Клиент: имя и номер-ссылка (с телефона менеджера сразу звонит или открывает WhatsApp).
  function clientCell(r) {
    var td = document.createElement('td');
    var a = document.createElement('div');
    a.className = 'main strong';
    a.textContent = r.client;
    var b = document.createElement('div');
    b.className = 'soft';
    var link = document.createElement('a');
    link.textContent = r.phone;
    link.href = r.channel === 'WhatsApp' ? 'https://wa.me/' + r.digits : 'tel:+' + r.digits;
    if (r.channel === 'WhatsApp') { link.target = '_blank'; link.rel = 'noopener'; }
    b.appendChild(link);
    td.appendChild(a);
    td.appendChild(b);
    return td;
  }

  function channelCell(name) {
    var td = document.createElement('td');
    var wrap = document.createElement('span');
    wrap.className = 'channel-tag';
    var info = CHANNEL_ICON[name];
    if (info) {
      var icon = document.createElement('span');
      icon.className = 'ch-icon ch-' + info.cls;
      var svg = document.createElementNS(SVG_NS, 'svg');
      svg.setAttribute('viewBox', '0 0 24 24');
      svg.setAttribute('aria-hidden', 'true');
      var path = document.createElementNS(SVG_NS, 'path');
      path.setAttribute('d', info.path);
      svg.appendChild(path);
      icon.appendChild(svg);
      wrap.appendChild(icon);
    }
    wrap.appendChild(document.createTextNode(name));
    td.appendChild(wrap);
    return td;
  }

  function render() {
    var q = state.query.toLowerCase();
    var qDigits = q.replace(/\D/g, ''); // номер ищем по цифрам: «8707», «707 123» и т. п.
    if (qDigits.charAt(0) === '8') qDigits = '7' + qDigits.slice(1);
    var rows = requests.filter(function (r) {
      var byStatus = state.filter === 'all' || r.status === state.filter;
      var byQuery = !q || r.client.toLowerCase().indexOf(q) !== -1 || r.phone.indexOf(q) !== -1 ||
        (qDigits.length >= 3 && r.digits.indexOf(qDigits) !== -1);
      return byStatus && byQuery;
    });

    tbody.innerHTML = '';
    if (rows.length === 0) {
      var tr = document.createElement('tr');
      var td = cell('Заявок не найдено', 'empty');
      td.colSpan = 7;
      tr.appendChild(td);
      tbody.appendChild(tr);
    }

    rows.forEach(function (r) {
      var tr = document.createElement('tr');
      tr.appendChild(cell(String(r.id), 'mono'));
      var dateTd = twoLines(r.date, r.time, false);
      dateTd.className = 'mono';
      tr.appendChild(dateTd);
      tr.appendChild(clientCell(r));
      tr.appendChild(twoLines(r.service, r.object, false));
      tr.appendChild(channelCell(r.channel));

      var statusTd = document.createElement('td');
      var badge = document.createElement('span');
      badge.className = 'status status-' + r.status;
      badge.textContent = STATUS_LABEL[r.status];
      statusTd.appendChild(badge);
      // Под статусом — кто ведёт заявку, а у новых — если уведомление в Telegram не дошло.
      var note = '';
      if (r.status !== 'new' && r.employee) note = r.employee;
      else if (r.status === 'new' && pageData.telegramEnabled && !r.notified) note = 'Без уведомления в Telegram';
      if (note) {
        var noteEl = document.createElement('div');
        noteEl.className = 'soft';
        noteEl.style.marginTop = '4px';
        noteEl.style.fontSize = '12px';
        noteEl.textContent = note;
        statusTd.appendChild(noteEl);
      }
      tr.appendChild(statusTd);

      var actionTd = document.createElement('td');
      actionTd.className = 'action';
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'row-action row-action-' + r.status;
      btn.textContent = ACTION_LABEL[r.status];
      btn.addEventListener('click', function () { changeStatus(r, NEXT_STATUS[r.status], btn); });
      actionTd.appendChild(btn);
      tr.appendChild(actionTd);

      tbody.appendChild(tr);
    });

    // Счётчики считаются по всем заявкам, а не только по отфильтрованным.
    document.getElementById('kpi-total').textContent = requests.length;
    listCount.textContent = rows.length;
    ['new', 'in_progress', 'closed'].forEach(function (s) {
      document.getElementById('kpi-' + s).textContent = requests.filter(function (r) { return r.status === s; }).length;
    });
  }

  // Смена статуса на сервере. Таблица обновляется только после ответа сервера.
  function changeStatus(r, status, btn) {
    btn.disabled = true;
    btn.style.opacity = '0.6';
    fetch(pageData.statusUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': pageData.csrf },
      body: JSON.stringify({ id: r.id, status: status })
    })
      .then(function (res) {
        if (res.status === 401) { window.location.href = 'login.php'; return null; }
        return res.json().catch(function () { return { ok: false }; });
      })
      .then(function (data) {
        if (!data) return;
        if (data.ok) {
          r.status = data.request.status;
          r.employee = data.request.employee;
          render();
        } else {
          btn.disabled = false;
          btn.style.opacity = '';
          window.alert(data.error || 'Не удалось изменить статус. Обновите страницу.');
        }
      })
      .catch(function () {
        btn.disabled = false;
        btn.style.opacity = '';
        window.alert('Нет связи с сервером. Проверьте интернет.');
      });
  }

  filterButtons.forEach(function (b) {
    b.addEventListener('click', function () {
      state.filter = b.dataset.filter;
      filterButtons.forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
      render();
    });
  });

  search.addEventListener('input', function () {
    state.query = search.value.trim();
    render();
  });

  render();
})();
