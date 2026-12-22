<?php
/**
 * Newsletter-Hinweis unter dem Spielplan. Der Knopf öffnet das Mailprogramm
 * mit vorbereiteter Anmeldung; Texte stehen in site/languages/*.php. Die
 * Newsletter-Seite trägt denselben Knopf als Inhalt
 * (scripts/update-newsletter.php).
 */
$mailto = 'mailto:info@kinemathek-karlsruhe.de?subject='
    . rawurlencode(t('kinemathek.newsletter.subject', 'Newsletter abonnieren'))
    . '&body=' . rawurlencode(t('kinemathek.newsletter.body', ''));
?>
<aside class="newsletter-hint" aria-label="Newsletter">
  <span><?= html(t('kinemathek.newsletter.hint', 'Das Programm per E-Mail?')) ?></span>
  <a class="btn" href="<?= esc($mailto, 'attr') ?>"><?= html(t('kinemathek.newsletter.button', 'Newsletter abonnieren')) ?></a>
</aside>
