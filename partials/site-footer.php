<?php
// Подвал публичных страниц.
// $home — префикс ссылок на разделы главной ('' на главной, './' на остальных).
// $isHome — на главной показываем подпись о видео и ссылку «Как мы строим».
$home = $home ?? '';
$isHome = $isHome ?? false;
?>
<footer id="contacts" class="site-footer dark">
  <div class="fret" aria-hidden="true"></div>
  <div class="container footer-grid">
    <div class="footer-col">
      <span class="brand">HUNAN KURBON</span>
      <span class="soft">Частная компания Hunan Kurbon Kazakhstan Co.</span>
      <span class="soft mono">БИН 250540900769 · МФЦА</span>
    </div>
    <div class="footer-col">
      <span class="head"><span lang="zh">联系我们</span> · ОФИС</span>
      <span>010000, Астана, улица Митченко, 46</span>
      <?php $phone = (string) config('company.phone', '[ТЕЛЕФОН ОФИСА]'); ?>
      <?php if (strpos($phone, '[') === 0): ?>
      <span><?= e($phone) ?></span>
      <?php else: ?>
      <?php $tel = normalize_phone($phone); ?>
      <a href="tel:+<?= e($tel ? $tel['digits'] : phone_digits($phone)) ?>"><?= e($phone) ?></a>
      <?php endif; ?>
      <?php $email = (string) config('company.email', '[E-MAIL]'); ?>
      <?php if (filter_var($email, FILTER_VALIDATE_EMAIL)): ?>
      <a href="mailto:<?= e($email) ?>"><?= e($email) ?></a>
      <?php else: ?>
      <span><?= e($email) ?></span>
      <?php endif; ?>
    </div>
    <div class="footer-col">
      <span class="head">РАЗДЕЛЫ</span>
      <?php if ($isHome): ?>
      <a href="#cycle">Как мы строим</a>
      <?php else: ?>
      <a href="./">Главная</a>
      <?php endif; ?>
      <a href="<?= $home ?>#projects">Проекты</a>
      <a href="<?= $home ?>#news">Новости</a>
      <a href="admin/login.php">Вход для сотрудников</a>
    </div>
    <div class="footer-col">
      <span class="head">ЯЗЫК</span>
      <a href="#" data-lang="ru">Русский</a>
      <a href="#" data-lang="zh" lang="zh">中文</a>
      <!-- TODO: казахский язык пока не переведён -->
      <a href="#">Қазақша</a>
    </div>
  </div>
  <?php if ($isHome): ?>
  <p class="container footer-note">Видео на первом экране создано нейросетью и показывает условный жилой комплекс, а не конкретный объект компании.</p>
  <?php endif; ?>
</footer>
