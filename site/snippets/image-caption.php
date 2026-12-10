<?php
/**
 * <figcaption> eines Bildes: Bildunterschrift + „Foto: Name“ (Felder
 * `caption`/`credit`, file blueprints `bild`/`event-image`/`default`).
 * Gibt nichts aus, wenn beides leer ist.
 *
 * @var \Kirby\Cms\File $file
 * @var bool|null $altFallback  Alt-Text einspringen lassen (Text-/Bereichsseiten)
 */
$caption = $file->captionText($altFallback ?? false);
$credit  = $file->creditText();
if ($caption === '' && $credit === '') {
    return;
}
?>
<figcaption><?= html($caption) ?><?php if ($credit !== ''): ?><?= $caption !== '' ? ' ' : '' ?><span class="credit"><?= html($credit) ?></span><?php endif ?></figcaption>
