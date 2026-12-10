<?php

/**
 * ICS representation of a single Showing — URL: /<showing>.ics
 * Auto-discovered content representation; first-party, no cookies (SPEC §6/§7).
 * The VEVENT data comes from Ics::occurrence(), shared with /programm.ics.
 *
 * @var \Kirby\Cms\App  $kirby
 * @var \Kirby\Cms\Page $page  the showing
 */

use Kinemathek\Ics;

$data = Ics::occurrence($page);
if ($data === null) {
    throw new \Kirby\Exception\NotFoundException('Diese Vorstellung hat kein Datum.');
}

echo Ics::respond($kirby, Ics::build($data), $page->icsFilename());
