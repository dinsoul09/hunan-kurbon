// Страница входа сотрудников.
// Логин и пароль проверяет сервер (admin/login.php: таблица employees, password_verify,
// сессия PHP). Здесь только кнопка «показать пароль» и подсказки о пустых полях.

(function () {
  'use strict';

  var form = document.getElementById('login-form');
  if (!form) return;

  var login = document.getElementById('l-login');
  var password = document.getElementById('l-password');
  var status = document.getElementById('login-status');
  var toggle = document.getElementById('pass-toggle');

  // Кнопка-глаз: показать или скрыть пароль
  toggle.addEventListener('click', function () {
    var show = password.type === 'password';
    password.type = show ? 'text' : 'password';
    toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
    toggle.setAttribute('aria-label', show ? 'Скрыть пароль' : 'Показать пароль');
  });

  function markError(input, hasError) {
    input.parentNode.classList.toggle('has-error', hasError);
    input.setAttribute('aria-invalid', hasError ? 'true' : 'false');
  }

  // Как только пользователь начал исправлять поле, убираем красную рамку
  [login, password].forEach(function (input) {
    input.addEventListener('input', function () {
      markError(input, false);
      status.textContent = '';
    });
  });

  form.addEventListener('submit', function (e) {
    var noLogin = login.value.trim() === '';
    var noPassword = password.value === '';
    markError(login, noLogin);
    markError(password, noPassword);

    if (noLogin || noPassword) {
      e.preventDefault();
      status.textContent = noLogin && noPassword ? 'Введите логин и пароль'
        : noLogin ? 'Введите логин' : 'Введите пароль';
      (noLogin ? login : password).focus();
      // Небольшое «покачивание» карточки, чтобы ошибка была заметна
      form.classList.remove('shake');
      void form.offsetWidth;
      form.classList.add('shake');
      return;
    }

    // Поля заполнены — форма уходит на сервер обычной отправкой (POST).
    form.classList.add('is-loading');
  });
})();
