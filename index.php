<?php
// Главная страница. Проекты и новости берутся из базы (таблицы projects и news).
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';

// Проекты: сначала главный (is_featured), потом остальные
$projects = db()->query(
    'SELECT slug, title, title_zh, status, location, area_ha, investment_kzt, period, summary, cover_image, is_featured
     FROM projects
     ORDER BY is_featured DESC, id'
)->fetchAll();
$featured = ($projects && $projects[0]['is_featured']) ? array_shift($projects) : null;

// Три последние новости
$news = db()->query(
    'SELECT n.published_at, n.title, n.summary, p.slug
     FROM news n
     LEFT JOIN projects p ON p.id = n.project_id
     ORDER BY n.published_at DESC, n.id DESC
     LIMIT 3'
)->fetchAll();

$home = '';
$isHome = true;
?>
<!doctype html>
<html lang="ru" translate="no">
<head>
<meta charset="utf-8">
<!-- У сайта свой переключатель языка, поэтому просим браузер не предлагать автоперевод -->
<meta name="google" content="notranslate">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Hunan Kurbon Kazakhstan — китайская строительная группа в Казахстане</title>
<meta name="description" content="Проектирование, производство фасадов и строительство промышленных и жилых объектов в Казахстане.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Noto+Serif+SC:wght@500;700;900&amp;display=swap">
<link rel="stylesheet" href="assets/css/style.css?v=22">
</head>
<body>

<!-- ===== Первый экран: видео, новость, шапка ===== -->
<section class="hero dark">
  <img class="hero-media" src="assets/video/hero-poster.jpg" alt="">
  <video class="hero-media" id="hero-video" src="assets/video/hero.mp4" poster="assets/video/hero-poster.jpg"
         autoplay muted loop playsinline preload="auto"
         aria-label="Таймлапс строительства жилого комплекса в Астане"></video>
  <div class="hero-shade" aria-hidden="true"></div>

  <a class="news-bar" href="<?= e(project_url('silk-road')) ?>">
    <span class="pill">Новость</span>
    <span>Проект «Шелковый путь» представлен в индустриальной зоне AQMOLA</span>
    <span class="more">Подробнее</span>
  </a>

<?php include __DIR__ . '/partials/site-header.php'; ?>

  <div class="hero-content">
    <span class="hero-badge">
      <span class="zh" lang="zh">中哈合作</span>
      <span>Китайская строительная группа в Казахстане</span>
    </span>
    <h1>Строим города будущего в Казахстане</h1>
    <p class="hero-lead">Проектируем, производим фасады и возводим промышленные и жилые объекты: от первого чертежа до сдачи.</p>
    <div class="hero-actions">
      <a class="btn btn-primary" href="#request">Обсудить проект</a>
      <a class="btn btn-glass" href="#projects">Смотреть проекты</a>
    </div>
  </div>
</section>

<!-- ===== Компании группы ===== -->
<section class="group-strip" aria-label="Компании группы">
  <span class="label">Учредитель — Hunan Kurbon Curtain Wall Decoration Co., Ltd. В группу входят</span>
  <div class="names">
    <span>Central Asia Development Holding</span>
    <span>Kurbon System</span>
    <span>СТРОЙ МЕНЕДЖМЕНТ ГРУПП</span>
    <span>Melissa-Ya</span>
    <span>Wealth</span>
  </div>
</section>

<!-- ===== Цикл строительства (вкладки) ===== -->
<section id="cycle" class="section">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow-zh" lang="zh">从图纸到幕墙</span>
      <h2 class="section-title">Весь цикл строительства в одной группе</h2>
    </div>

    <div class="segmented" role="group" aria-label="Этапы строительства" id="stage-tabs">
      <button type="button" data-stage="0" aria-pressed="true">Проектирование</button>
      <button type="button" data-stage="1" aria-pressed="false">Производство</button>
      <button type="button" data-stage="2" aria-pressed="false">Строительство</button>
      <button type="button" data-stage="3" aria-pressed="false">Сдача объекта</button>
    </div>

    <div class="stage-card">
      <div class="stage-text" aria-live="polite">
        <div class="stage-top">
          <span class="stage-zh" lang="zh" id="stage-zh">设计</span>
          <span class="stage-count" id="stage-count">ЭТАП 01 / 04</span>
        </div>
        <h3 class="stage-title" id="stage-title">Проектирование</h3>
        <p class="stage-desc" id="stage-desc">Изучаем участок и готовим документацию, по которой объект можно строить.</p>
        <ul class="stage-points" id="stage-points">
          <li>Топографические и инженерно-геологические изыскания</li>
          <li>Концепция и планировочные решения</li>
          <li>Рабочая проектная документация</li>
        </ul>
      </div>
      <div class="stage-media" id="stage-media">
        <img class="is-active" src="assets/img/plan-light.jpg" alt="Планировочная схема жилого комплекса">
        <img src="assets/img/factory.jpg" alt="Производство оконных конструкций">
        <img src="assets/img/warehouse.jpg" alt="Эскиз производственного корпуса в разрезе">
        <img src="assets/img/street.jpg" alt="Архитектурный образ жилого комплекса">
        <span class="glass-caption" id="stage-caption">Планировочная схема жилого комплекса, фрагмент</span>
      </div>
    </div>
  </div>
</section>

<!-- ===== Проекты ===== -->
<section id="projects" class="section">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow-zh" lang="zh">项目</span>
      <h2 class="section-title">Что мы строим сейчас</h2>
    </div>

    <?php if ($featured): ?>
    <a class="project-card featured" href="<?= e(project_url($featured['slug'])) ?>">
      <img src="<?= e($featured['cover_image']) ?>" alt="<?= e($featured['title']) ?>">
      <div class="project-panel">
        <div class="project-tags">
          <span class="pill pill-lg<?= $featured['status'] === 'concept' ? ' pill-dark' : '' ?>"><?= e(project_status_label($featured['status'])) ?></span>
          <?php if ($featured['title_zh']): ?><span class="zh" lang="zh"><?= e($featured['title_zh']) ?></span><?php endif; ?>
        </div>
        <h3><?= e($featured['title']) ?></h3>
        <?php if ($featured['summary']): ?><p><?= e($featured['summary']) ?></p><?php endif; ?>
        <div class="project-meta">
          <?php foreach (array_filter([format_area($featured['area_ha']), format_kzt($featured['investment_kzt']), $featured['period']]) as $meta): ?>
          <span><?= e($meta) ?></span>
          <?php endforeach; ?>
        </div>
      </div>
    </a>
    <?php endif; ?>

    <?php if ($projects): ?>
    <div class="grid-2">
      <?php foreach ($projects as $p): ?>
      <a class="project-card" href="<?= e(project_url($p['slug'])) ?>">
        <img src="<?= e($p['cover_image']) ?>" alt="<?= e($p['title']) ?>">
        <div class="project-panel">
          <div class="project-tags">
            <span class="pill pill-lg<?= $p['status'] === 'concept' ? ' pill-dark' : '' ?>"><?= e(project_status_label($p['status'])) ?></span>
            <?php if ($p['title_zh']): ?><span class="zh" lang="zh"><?= e($p['title_zh']) ?></span><?php endif; ?>
          </div>
          <h3><?= e($p['title']) ?></h3>
          <div class="project-meta">
            <?php foreach (array_filter([city_of($p['location']), format_area($p['area_ha']), format_kzt($p['investment_kzt'])]) as $meta): ?>
            <span><?= e($meta) ?></span>
            <?php endforeach; ?>
          </div>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>

<!-- ===== Новости ===== -->
<section id="news" class="container news">
  <div class="news-intro">
    <span class="eyebrow-zh" lang="zh">新闻</span>
    <h2 class="section-title">Как продвигаются проекты</h2>
    <p>Ключевые события индустриального города «Шелковый путь» в 2026 году.</p>
  </div>
  <div class="news-list">
    <?php foreach ($news as $i => $n): ?>
    <a class="news-item" href="<?= $n['slug'] ? e(project_url($n['slug'])) : '#news' ?>">
      <span class="news-date"><?= e(format_date($n['published_at'])) ?></span>
      <span class="news-body">
        <span class="news-title"><?= e($n['title']) ?></span>
        <?php if ($n['summary']): ?><span class="news-summary"><?= e($n['summary']) ?></span><?php endif; ?>
      </span>
      <?php if ($i === 0): ?><span class="pill">Новое</span><?php endif; ?>
    </a>
    <?php endforeach; ?>
  </div>
</section>

<!-- ===== Заявка ===== -->
<section id="request" class="request">
  <div class="inner">
    <div class="request-intro">
      <span class="eyebrow-zh" lang="zh">咨询</span>
      <h2 class="section-title">Начните свой проект</h2>
      <p>Три коротких шага: выберите услугу и тип объекта, оставьте номер. Менеджер свяжется удобным вам способом.</p>
    </div>

    <!-- Форма отправляется в api/request.php (через fetch в main.js): заявка пишется в таблицы clients и requests -->
    <form class="request-form" id="request-form" method="post" action="api/request.php" novalidate>
      <!-- Ловушка для спам-ботов: человек это поле не видит и не заполняет -->
      <div class="hp-field" aria-hidden="true">
        <label for="rq-website">Сайт</label>
        <input id="rq-website" name="website" type="text" tabindex="-1" autocomplete="off">
      </div>
      <input type="hidden" name="service" id="f-service" value="">
      <input type="hidden" name="object_type" id="f-object" value="">
      <input type="hidden" name="contact_channel" id="f-channel" value="Звонок">

      <!-- Пошаговая форма: на экране один вопрос, после ответа открывается следующий.
           Все поля остаются в одной форме и отправляются вместе. -->
      <div class="form-progress" aria-hidden="true"><span id="form-progress-bar"></span></div>

      <fieldset class="form-step" data-step="1">
        <legend><span class="step-no">1 / 3</span>Что нужно сделать?</legend>
        <div class="chips accent" data-target="f-service">
          <button type="button" class="chip" data-value="Проектирование" aria-pressed="false">Проектирование</button>
          <button type="button" class="chip" data-value="Строительно-монтажные работы" aria-pressed="false">Строительно-монтажные работы</button>
          <button type="button" class="chip" data-value="Фасады, окна и двери" aria-pressed="false">Фасады, окна и двери</button>
          <button type="button" class="chip" data-value="Инженерные сети" aria-pressed="false">Инженерные сети</button>
        </div>
      </fieldset>

      <fieldset class="form-step is-hidden" data-step="2">
        <legend><span class="step-no">2 / 3</span><span class="legend-text">Какой объект?</span><button type="button" class="step-back" data-back>← Назад</button></legend>
        <div class="chips accent" data-target="f-object">
          <button type="button" class="chip" data-value="Промышленный" aria-pressed="false">Промышленный</button>
          <button type="button" class="chip" data-value="Склад" aria-pressed="false">Склад</button>
          <button type="button" class="chip" data-value="Жилой дом" aria-pressed="false">Жилой дом</button>
          <button type="button" class="chip" data-value="Другое" aria-pressed="false">Другое</button>
        </div>
      </fieldset>

      <fieldset class="form-step is-hidden" data-step="3">
        <legend><span class="step-no">3 / 3</span><span class="legend-text">Как с вами связаться?</span><button type="button" class="step-back" data-back>← Назад</button></legend>
        <div class="fields">
          <div class="field">
            <label for="rq-name">Имя</label>
            <input id="rq-name" name="name" type="text" autocomplete="name" placeholder="Как к вам обращаться" required>
          </div>
          <div class="field">
            <label for="rq-phone">Телефон</label>
            <input id="rq-phone" name="phone" type="tel" autocomplete="tel" inputmode="tel" placeholder="+7 ___ ___ __ __" required>
          </div>
        </div>
        <div class="channels-row">
          <span class="channels-label">Куда написать?</span>
          <div class="chips channels" role="group" aria-label="Способ связи" data-target="f-channel">
            <button type="button" class="chip channel channel-call" data-value="Звонок" aria-pressed="true" aria-label="Звонок" title="Звонок">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1z"/></svg>
            </button>
            <button type="button" class="chip channel channel-wa" data-value="WhatsApp" aria-pressed="false" aria-label="WhatsApp" title="WhatsApp">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.25-.12-1.47-.72-1.7-.8-.23-.09-.4-.13-.56.12-.17.25-.64.8-.79.97-.14.17-.29.19-.54.06a6.7 6.7 0 0 1-3.3-2.9c-.25-.43.25-.4.71-1.33.08-.16.04-.3-.02-.43-.06-.12-.56-1.35-.77-1.85-.2-.48-.41-.42-.56-.42h-.48a.92.92 0 0 0-.67.31 2.8 2.8 0 0 0-.87 2.08 4.9 4.9 0 0 0 1.02 2.58 11.1 11.1 0 0 0 4.27 3.77c1.59.69 2.21.75 3 .63.49-.07 1.47-.6 1.68-1.18.2-.58.2-1.08.15-1.18-.07-.1-.23-.17-.48-.29z"/></svg>
            </button>
            <button type="button" class="chip channel channel-tg" data-value="Telegram" aria-pressed="false" aria-label="Telegram" title="Telegram">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M21.4 4.3 18.3 19c-.23 1.03-.85 1.29-1.71.8l-4.73-3.49-2.28 2.2c-.25.25-.46.46-.95.46l.34-4.82 8.77-7.92c.38-.34-.08-.53-.59-.19L6.3 12.86 1.63 11.4c-1.01-.32-1.03-1.01.21-1.5L20.1 2.86c.84-.31 1.58.2 1.3 1.44z"/></svg>
            </button>
          </div>
          <span class="channel-name" id="channel-name">Звонок</span>
        </div>
      </fieldset>

      <div class="form-footer form-step is-hidden" data-step="3">
        <button type="submit" class="btn btn-primary btn-submit">
          <span>Отправить заявку</span>
          <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </button>
        <p class="form-status" id="form-status" role="status"></p>
        <p class="form-note">Нажимая кнопку, вы соглашаетесь на обработку контактных данных.</p>
      </div>
    </form>
  </div>
</section>

<!-- ===== Подвал ===== -->
<?php include __DIR__ . '/partials/site-footer.php'; ?>

<script src="assets/js/i18n.js?v=7"></script>
<script src="assets/js/main.js?v=9"></script>
<!-- Анимации: GSAP + ScrollTrigger (greensock.com), плавный скролл: Lenis (github.com/darkroomengineering/lenis) -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
<script src="https://unpkg.com/lenis@1.1.13/dist/lenis.min.js"></script>
<script src="assets/js/motion.js?v=2"></script>
</body>
</html>
