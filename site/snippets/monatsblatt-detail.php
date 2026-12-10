<?php
/**
 * The slide-down detail panel for one Monatsblatt entry. Rendered collapsed
 * (grid-template-rows: 0fr) directly behind its own entry in the day column,
 * so it opens where the reader clicked; assets/js/program.js toggles .open.
 * Same entry-data array as monatsblatt-event.php.
 *
 * @var \Kirby\Cms\Page  $item
 * @var ?\Kirby\Cms\Page $film
 * @var bool  $isEvent   Event entry: link its standalone page ("Eventdetails")
 * @var string $detailId
 * @var string $detailDate
 * @var string $venueKey
 * @var string $timeH
 * @var string $timeM
 * @var string $series
 * @var ?string $seriesUrl  Bereichsseite of the Reihe (null: plain label)
 * @var string $title
 * @var string $credits
 * @var array  $marks
 * @var bool   $talk
 * @var string $noteHtml  Sonderinfo as rendered KirbyText (images, rules, bold)
 * @var ?\Kirby\Cms\File $still
 * @var string $synHtml   film synopsis / event text as rendered KirbyText
 * @var bool   $past      archive mode: no ticket/calendar CTAs (history only)
 */
$past      = $past ?? false;
$seriesUrl = $seriesUrl ?? null;
?>
<div class="event-detail" id="<?= $detailId ?>">
  <div class="clip">
    <div class="detail">
      <header class="d-head">
        <span class="d-date"><?= html($detailDate) ?></span>
        <span class="d-time"><?= $timeH ?><sup><?= $timeM ?></sup></span>
        <span class="vtag <?= $venueKey ?>"><?= html($venueLabel) ?></span>
        <button type="button" class="d-close" aria-label="<?= html(t('kinemathek.mb.close')) ?>">&times;</button>
      </header>
      <?php if ($series !== ''): ?>
        <p class="d-series"><?php if ($seriesUrl): ?><a href="<?= $seriesUrl ?>"><?= html($series) ?></a><?php else: ?><?= html($series) ?><?php endif ?></p>
      <?php endif ?>
      <h3 class="d-title"><?= html($title) ?></h3>
      <?php if ($credits !== ''): ?><p class="d-credits"><?= html($credits) ?></p><?php endif ?>
      <?php if ($marks !== [] || $talk): ?>
        <ul class="d-flags">
          <?php foreach ($marks as $mark): ?>
            <li><?= html($mark['label']) ?></li>
          <?php endforeach ?>
          <?php if ($talk): ?>
            <li><?= html(t('kinemathek.mb.legend.talk')) ?></li>
          <?php endif ?>
        </ul>
      <?php endif ?>
      <?php if ($noteHtml !== ''): ?><div class="d-note"><?= $noteHtml ?></div><?php endif ?>
      <?php if ($still): ?>
        <figure class="d-still">
          <?php /* data-src: fetched on first open (program.js), not on page load —
                   ~45 collapsed panels would otherwise pull every still */ ?>
          <img data-src="<?= $still->resize(900)->url() ?>"
               alt="<?= $still->alt()->or($title)->esc() ?>">
          <?php snippet('image-caption', ['file' => $still]) ?>
        </figure>
      <?php endif ?>
      <?php if ($synHtml !== ''): ?><div class="d-syn"><?= $synHtml ?></div><?php endif ?>
      <p class="d-actions">
        <?php /* past screenings are history: their ticket link is dead and a
                 calendar export is moot — only the film page stays useful */ ?>
        <?php if (!$past): ?>
          <?php if ($item->freeAdmission()->toBool()): ?>
            <span class="free"><?= html(t('kinemathek.free', 'Freier Eintritt')) ?></span>
          <?php elseif ($item->ticketUrl()->isNotEmpty()): ?>
            <a class="btn" href="<?= $item->ticketUrl()->esc() ?>" rel="noopener noreferrer"><?= html(t('kinemathek.tickets', 'Tickets')) ?></a>
          <?php endif ?>
          <?php snippet('add-to-calendar', ['page' => $item, 'class' => 'btn']) ?>
        <?php endif ?>
        <?php /* events get a link to their standalone page — shareable full
                 view of the event (also in archive mode: the page stays up) */ ?>
        <?php if ($isEvent ?? false): ?>
          <a class="btn" href="<?= $item->url() ?>"><?= html(t('kinemathek.mb.eventpage', 'Eventdetails')) ?></a>
        <?php endif ?>
        <?php if ($film): ?>
          <a class="btn" href="<?= $film->url() ?>"><?= html(t('kinemathek.mb.filmpage')) ?></a>
        <?php endif ?>
        <?php if ($seriesUrl): ?>
          <a class="btn" href="<?= $seriesUrl ?>"><?= html(t('kinemathek.mb.seriespage', 'Zur Reihe')) ?></a>
        <?php endif ?>
      </p>
    </div>
  </div>
</div>
