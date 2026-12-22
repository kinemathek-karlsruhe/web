<?php

/**
 * Einmalige Inhaltspflege: Seite ueber-uns/newsletter mit Anmelde-Knopf
 * (vorbereitete E-Mail; DE + EN). Mailtext aus site/languages/*.php.
 *
 * content/ ist gitignored, deshalb EINMAL PRO UMGEBUNG laufen lassen:
 *
 *     php scripts/update-newsletter.php          # Probelauf
 *     php scripts/update-newsletter.php --apply  # wirklich schreiben
 *
 * ÜBERSCHREIBT intro/text der Seite — nach dem ersten Lauf also nur noch im
 * Panel weiterpflegen. Kopie der alten Inhalte: scripts/.backup/.
 */

declare(strict_types=1);

umask(0002); // der Webserver schreibt als Gruppe

$root = dirname(__DIR__);
require $root . '/kirby/bootstrap.php';

$kirby = new Kirby(['roots' => ['index' => $root]]);
$kirby->impersonate('kirby');

$page = $kirby->page('ueber-uns/newsletter');
if ($page === null) {
    fwrite(STDERR, "Keine Seite 'ueber-uns/newsletter' gefunden — nichts zu tun.\n");
    exit(1);
}

$button = function (string $lang) use ($root): string {
    $t = (require $root . "/site/languages/{$lang}.php")['translations'];
    return '(link: mailto:info@kinemathek-karlsruhe.de?subject='
        . rawurlencode($t['kinemathek.newsletter.subject'])
        . '&body=' . rawurlencode($t['kinemathek.newsletter.body'])
        . ' text: ' . $t['kinemathek.newsletter.button'] . ' class: btn)';
};

$values = [
    'de' => [
        'intro' => 'Kein Film mehr verpassen: Mit unserem Newsletter kommt das Programm der Kinemathek direkt in Ihr Postfach.',
        'text'  => <<<KT
        ## Das bekommen Sie

        - das Programm als PDF-Datei
        - Hinweise auf aktuelle und kommende Veranstaltungen
        - Neuigkeiten aus unseren Projekten

        ## Jetzt anmelden

        {$button('de')}

        Der Knopf öffnet eine vorbereitete E-Mail an (link: mailto:info@kinemathek-karlsruhe.de?subject=Newsletter%20abonnieren text: info@kinemathek-karlsruhe.de) – einfach abschicken.

        Wir messen, ob der Newsletter geöffnet wird und welche Links angeklickt werden. Mit der Anmeldung willigen Sie darin ein. Mehr dazu in unseren (link: datenschutz text: Datenschutzhinweisen).

        Abmelden können Sie sich jederzeit mit einer kurzen E-Mail an dieselbe Adresse.
        KT,
    ],
    'en' => [
        'intro' => 'Never miss a film: our newsletter brings the Kinemathek programme straight to your inbox.',
        'text'  => <<<KT
        ## What you will receive

        - the programme as a PDF
        - information about current and upcoming events
        - news from our projects

        ## Sign up now

        {$button('en')}

        The button opens a prepared e-mail to (link: mailto:info@kinemathek-karlsruhe.de?subject=Subscribe%20to%20the%20newsletter text: info@kinemathek-karlsruhe.de) – just send it.

        We measure whether the newsletter is opened and which links are clicked. By subscribing, you consent to this. Read more in our (link: datenschutz lang: en text: privacy notice).

        You can unsubscribe at any time by sending a short e-mail to the same address.
        KT,
    ],
];

if (!in_array('--apply', $argv, true)) {
    foreach ($values as $lang => $v) {
        echo "--- {$lang}\n{$v['intro']}\n\n{$v['text']}\n\n";
    }
    echo "Probelauf — nichts geschrieben. Mit --apply ausführen.\n";
    exit(0);
}

$backup = $root . '/scripts/.backup/newsletter-' . date('Ymd-His');
mkdir($backup, 0775, true);
foreach (glob($page->root() . '/*.txt') as $txt) {
    copy($txt, $backup . '/' . basename($txt));
}
echo "Sicherung  {$backup}\n";

foreach ($values as $lang => $v) {
    $page = $page->update($v, $lang);
}
echo "Fertig.\n";
