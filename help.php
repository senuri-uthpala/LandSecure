<?php
require 'includes/bootstrap.php';
$user = current_public();
$offices = all('SELECT branch_name FROM regional_branches ORDER BY branch_name');
page_top(t('nav_help'), '', ($user ? '<a href="division.php?id=' . (int)($_SESSION['ds_id'] ?? 0) . '">' . ico('home', 18) . e(t('nav_mydiv')) . '</a>' : '<a href="index.php">' . ico('home', 18) . e(t('nav_home')) . '</a>') . '<a class="on" href="help.php">' . ico('help', 18) . e(t('nav_help')) . '</a>');
?>
<section class="trk-hero">
  <span class="trk-ico"><?= ico('help', 30) ?></span>
  <div><h1><?= e(t('nav_help')) ?></h1><p><?= e(t('help_sub')) ?></p></div>
</section>
<div class="trk-search"><?= ico('search', 22) ?><input id="faqSearch" type="search" autocomplete="off" aria-label="<?= e(t('help_search')) ?>" placeholder="<?= e(t('help_search')) ?>"></div>
<div class="help-grid">
  <div>
    <div class="faq" id="faq">
      <?php for ($i = 1; $i <= 7; $i++): ?>
      <details<?= $i === 1 ? ' open' : '' ?>><summary><span class="qn"><?= $i ?></span><b><?= e(t('h_q' . $i)) ?></b><?= ico('chev', 18) ?></summary><p><?= e(in_array($i, [2, 3, 5], true) ? t('h_a' . $i, OBJECTION_DAYS) : t('h_a' . $i)) ?></p></details>
      <?php endfor ?>
      <p class="empty" id="faqNone" hidden><?= e(t('help_none')) ?></p>
    </div>
  </div>
  <aside class="help-side">
    <div class="card"><h3><?= ico('building', 20) ?> <?= e(t('help_offices')) ?></h3>
      <ul class="offices"><?php foreach ($offices as $o): ?><li><?= ico('pin', 16) ?> <?= e($o['branch_name']) ?></li><?php endforeach ?></ul>
      <p class="muted"><?= e(t('help_contact')) ?></p></div>
    <div class="card quick"><a href="<?= $user ? 'division.php?id=' . (int)($_SESSION['ds_id'] ?? 0) : 'index.php' ?>"><?= ico('home', 20) ?><span><?= e(t($user ? 'nav_mydiv' : 'nav_home')) ?></span><?= ico('chev', 16) ?></a></div>
  </aside>
</div>
<?php page_end();
