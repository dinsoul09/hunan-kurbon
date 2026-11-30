<?php
// Плавающая шапка публичных страниц.
// $home — префикс ссылок на разделы главной: '' на самой главной, './' на остальных страницах.
// $navCurrent — какой пункт меню подсветить ('projects' или null).
$home = $home ?? '';
$navCurrent = $navCurrent ?? null;
?>
  <header class="site-header">
    <div class="inner">
      <a class="logo" href="./">
        <span class="logo-seal" aria-hidden="true">湖<br>南</span>
        <span class="logo-text">
          <span class="logo-name">HUNAN KURBON</span>
          <span class="logo-sub">KAZAKHSTAN CO.</span>
        </span>
      </a>
      <nav class="main-nav" aria-label="Основное меню">
        <a href="<?= $home ?>#cycle">Как мы строим</a>
        <a href="<?= $home ?>#projects"<?= $navCurrent === 'projects' ? ' aria-current="page"' : '' ?>>Проекты</a>
        <a href="<?= $home ?>#news">Новости</a>
        <a href="<?= $home ?>#contacts">Контакты</a>
      </nav>
      <div class="header-right">
        <!-- Переключатель языка, работает через assets/js/i18n.js -->
        <div class="lang-menu">
          <button type="button" class="lang-toggle" aria-label="Язык сайта" aria-haspopup="true" aria-expanded="false">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.6 3.8 5.6 3.8 9s-1.3 6.4-3.8 9c-2.5-2.6-3.8-5.6-3.8-9S9.5 5.6 12 3z"/></svg>
          </button>
          <div class="lang-list">
            <button type="button" data-lang="ru" aria-pressed="true">Русский</button>
            <button type="button" data-lang="zh" aria-pressed="false" lang="zh">中文</button>
          </div>
        </div>
        <a class="btn btn-light header-cta" href="<?= $home ?>#request">Оставить заявку</a>
      </div>
    </div>
  </header>
