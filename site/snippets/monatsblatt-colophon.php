<?php
/**
 * Monatsblatt colophon — the print sheet's footer line: address, phones,
 * funding credits. Shared by all designed templates. Optional extra content
 * (e.g. the TMDB attribution on film pages) via the 'extra' parameter.
 *
 * @var ?string $extra  pre-rendered HTML, appended as its own line
 */
?>
<footer class="colophon">
  <p>
    <strong>Kinemathek Karlsruhe</strong>, Kaiserpassage 6, 76133 Karlsruhe<span class="sep">|</span>
    <?= html(t('kinemathek.mb.boxoffice', 'Kasse')) ?>: <a href="tel:+4972183189585">Tel. 0721&#8201;-&#8201;83189585</a>,
    <?= html(t('kinemathek.mb.office', 'Büro')) ?>: <a href="tel:+4972183189580">0721&#8201;-&#8201;83189580</a>
  </p>
  <p class="support">
    <?= html(t('kinemathek.mb.support')) ?>
    <?php if ($membership = $site->find('ueber-uns/mitglied-werden')): ?>
      <span class="sep">|</span><a href="<?= $membership->url() ?>"><?= html($membership->title()) ?></a>
    <?php endif ?>
    <?php if ($newsletter = $site->find('ueber-uns/newsletter')): ?>
      <span class="sep">|</span><a href="<?= $newsletter->url() ?>"><?= html($newsletter->title()) ?></a>
    <?php endif ?>
    <?php if ($vouchers = $site->find('kontakt/gutscheine')): ?>
      <span class="sep">|</span><a href="<?= $vouchers->url() ?>"><?= html($vouchers->title()) ?></a>
    <?php endif ?>
    <?php if ($legal = $site->find('datenschutz')): ?>
      <span class="sep">|</span><a href="<?= $legal->url() ?>"><?= html($legal->title()) ?></a>
    <?php endif ?>
  </p>
  <?php if (($extra ?? '') !== ''): ?>
    <p class="support"><?= $extra ?></p>
  <?php endif ?>
</footer>
