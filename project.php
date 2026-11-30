<?php
// Страница проекта: project.php?slug=silk-road
// Данные из таблиц projects, project_photos, project_features, project_stages.
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';

$slug = (string) ($_GET['slug'] ?? '');
$project = false;
if (preg_match('/^[a-z0-9-]{1,80}$/', $slug)) {
    $stmt = db()->prepare(
        'SELECT p.*, c.name AS company_name, c.legal_form
         FROM projects p
         JOIN companies c ON c.id = p.company_id
         WHERE p.slug = ?'
    );
    $stmt->execute([$slug]);
    $project = $stmt->fetch();
}
if (!$project) {
    render_error_page(404, 'Проект не найден', 'Возможно, ссылка устарела. Все проекты компании — на главной странице.');
    exit;
}

$pid = (int) $project['id'];

$stmt = db()->prepare('SELECT file, caption FROM project_photos WHERE project_id = ? ORDER BY sort_order, id');
$stmt->execute([$pid]);
$photos = $stmt->fetchAll();
// Если отдельных фото нет — показываем обложку проекта.
if (!$photos && $project['cover_image']) {
    $photos = [['file' => $project['cover_image'], 'caption' => null]];
}
$mainPhoto = array_shift($photos);

$stmt = db()->prepare('SELECT title, description FROM project_features WHERE project_id = ? ORDER BY sort_order, id');
$stmt->execute([$pid]);
$features = $stmt->fetchAll();

$stmt = db()->prepare('SELECT date_label, title, description, is_planned FROM project_stages WHERE project_id = ? ORDER BY sort_order, id');
$stmt->execute([$pid]);
$stages = $stmt->fetchAll();

// Паспорт проекта: только те цифры, которые есть в базе
$stats = [];
if ($project['investment_kzt'] !== null) $stats[] = ['План инвестиций', format_kzt($project['investment_kzt']), false];
if ($project['area_ha'] !== null)        $stats[] = ['Площадь участка', format_area($project['area_ha']), false];
if ($project['period'])                  $stats[] = ['Период реализации', $project['period'], false];
foreach ($stages as $s) {
    if ($s['is_planned']) {
        $stats[] = [$s['title'], $s['date_label'], true];
        break;
    }
}

// Другие проекты (до двух)
$stmt = db()->prepare('SELECT slug, title, title_zh, location, area_ha, investment_kzt, cover_image FROM projects WHERE id <> ? ORDER BY is_featured DESC, id LIMIT 2');
$stmt->execute([$pid]);
$others = $stmt->fetchAll();

$kicker = mb_strtoupper(implode(' · ', array_filter([project_category_label($project['category']), city_of($project['location'])])));
$home = './';
$navCurrent = 'projects';
$isHome = false;
?>
<!doctype html>
<html lang="ru" translate="no">
<head>
<meta charset="utf-8">
<!-- У сайта свой переключатель языка, поэтому просим браузер не предлагать автоперевод -->
<meta name="google" content="notranslate">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($project['title']) ?> — Hunan Kurbon Kazakhstan</title>
<?php if ($project['description']): ?>
<meta name="description" content="<?= e(mb_substr($project['description'], 0, 200)) ?>">
<?php endif; ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Noto+Serif+SC:wght@500;700;900&amp;display=swap">
<link rel="stylesheet" href="assets/css/style.css?v=22">
</head>
<body>

<section class="hero project-hero dark">
  <img class="hero-media" src="<?= e($project['cover_image']) ?>" alt="<?= e($project['title']) ?>">
  <div class="hero-shade" aria-hidden="true" style="background: linear-gradient(to bottom, rgba(14,11,10,.6) 0%, rgba(14,11,10,.42) 40%, rgba(14,11,10,.6) 100%)"></div>

<?php include __DIR__ . '/partials/site-header.php'; ?>

  <div class="hero-content">
    <nav class="breadcrumbs" aria-label="Хлебные крошки">
      <a href="./">Главная</a><span aria-hidden="true">/</span>
      <a href="./#projects">Проекты</a><span aria-hidden="true">/</span>
      <span class="current"><?= e($project['short_title'] ?: $project['title']) ?></span>
    </nav>
    <div class="project-tags">
      <span class="pill pill-lg<?= $project['status'] === 'concept' ? ' pill-dark' : '' ?>"><?= e(project_status_label($project['status'])) ?></span>
      <span class="kicker"><?= e($kicker) ?></span>
    </div>
    <?php if ($project['title_zh']): ?><span class="zh-title" lang="zh"><?= e($project['title_zh']) ?></span><?php endif; ?>
    <h1><?= e($project['title']) ?></h1>
    <?php if ($project['description']): ?><p class="hero-lead"><?= e($project['description']) ?></p><?php endif; ?>
  </div>
</section>

<?php if ($stats): ?>
<section class="container stats" aria-label="Паспорт проекта">
  <?php foreach ($stats as [$label, $value, $accent]): ?>
  <div class="stat"><span class="label"><?= e($label) ?></span><span class="value<?= $accent ? ' accent' : '' ?>"><?= e($value) ?></span></div>
  <?php endforeach; ?>
</section>
<?php endif; ?>

<?php if ($mainPhoto): ?>
<section class="container section" style="padding-bottom: 0">
  <div class="section-row">
    <span class="eyebrow-zh" lang="zh">图片</span>
    <h2>Галерея</h2>
  </div>
  <figure class="gallery-main">
    <img src="<?= e($mainPhoto['file']) ?>" alt="<?= e($mainPhoto['caption'] ?: $project['title']) ?>">
    <?php if ($mainPhoto['caption']): ?><figcaption><?= e($mainPhoto['caption']) ?></figcaption><?php endif; ?>
  </figure>
  <?php if ($photos): ?>
  <div class="gallery-grid">
    <?php foreach ($photos as $ph): ?>
    <figure>
      <img src="<?= e($ph['file']) ?>" alt="<?= e($ph['caption'] ?: $project['title']) ?>" loading="lazy">
      <?php if ($ph['caption']): ?><figcaption><?= e($ph['caption']) ?></figcaption><?php endif; ?>
    </figure>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>
<?php endif; ?>

<?php if ($features || $stages): ?>
<section class="container section" style="padding-bottom: 0">
  <div class="two-cards">
    <?php if ($features): ?>
    <div class="info-card">
      <div class="section-row">
        <span class="eyebrow-zh" lang="zh">产业</span>
        <h2>Состав проекта</h2>
      </div>
      <ul class="info-list">
        <?php foreach ($features as $f): ?>
        <li><div class="body"><h3><?= e($f['title']) ?></h3><?php if ($f['description']): ?><p><?= e($f['description']) ?></p><?php endif; ?></div></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>

    <?php if ($stages): ?>
    <div class="info-card">
      <div class="section-row">
        <span class="eyebrow-zh" lang="zh">进度</span>
        <h2>Этапы</h2>
      </div>
      <ol class="info-list">
        <?php foreach ($stages as $s): ?>
        <li><span class="date<?= $s['is_planned'] ? ' plan' : '' ?>"><?= e($s['date_label']) ?></span><div class="body"><strong><?= e($s['title']) ?></strong><?php if ($s['description']): ?><span class="desc"><?= e($s['description']) ?></span><?php endif; ?></div></li>
        <?php endforeach; ?>
      </ol>
    </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<section class="container section" style="padding-bottom: 88px">
  <div class="head-row">
    <h2>Другие проекты</h2>
    <a class="btn btn-primary" href="./#request">Обсудить похожий проект</a>
  </div>
  <div class="grid-2">
    <?php foreach ($others as $o): ?>
    <a class="project-card" href="<?= e(project_url($o['slug'])) ?>" style="min-height: 360px">
      <img src="<?= e($o['cover_image']) ?>" alt="<?= e($o['title']) ?>" loading="lazy">
      <div class="project-panel">
        <?php if ($o['title_zh']): ?><span class="zh" lang="zh" style="font-weight: 700; color: var(--accent)"><?= e($o['title_zh']) ?></span><?php endif; ?>
        <h3><?= e($o['title']) ?></h3>
        <div class="project-meta">
          <?php foreach (array_filter([city_of($o['location']), format_area($o['area_ha']), format_kzt($o['investment_kzt'])]) as $meta): ?>
          <span><?= e($meta) ?></span>
          <?php endforeach; ?>
        </div>
      </div>
    </a>
    <?php endforeach; ?>
  </div>
</section>

<?php include __DIR__ . '/partials/site-footer.php'; ?>

<!-- Анимации: GSAP + ScrollTrigger (greensock.com), плавный скролл: Lenis (github.com/darkroomengineering/lenis) -->
<script src="assets/js/i18n.js?v=7"></script>
<script src="assets/js/main.js?v=9"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
<script src="https://unpkg.com/lenis@1.1.13/dist/lenis.min.js"></script>
<script src="assets/js/motion.js?v=2"></script>
</body>
</html>
