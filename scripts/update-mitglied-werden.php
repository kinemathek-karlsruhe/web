<?php

/**
 * Einmalige Inhaltspflege: Seite ueber-uns/mitglied-werden neu aufbauen
 * (Vorteile, Wofür, Beitragstabelle, Mail-Knopf, zwei Bilder; DE + EN).
 *
 * content/ ist gitignored, deshalb EINMAL PRO UMGEBUNG laufen lassen:
 *
 *     php scripts/update-mitglied-werden.php          # Probelauf
 *     php scripts/update-mitglied-werden.php --apply  # wirklich schreiben
 *
 * Idempotent, ÜBERSCHREIBT aber intro/text/mainimage der Seite — nach dem
 * ersten Lauf also nur noch im Panel weiterpflegen. Vor dem Schreiben landet
 * eine Kopie der Inhaltsdateien in scripts/.backup/. Die Bilder werden von
 * vorhandenen Seiten (PhonoLuxMaschine, KinoBar) kopiert.
 */

declare(strict_types=1);

umask(0002); // der Webserver schreibt als Gruppe

$root = dirname(__DIR__);
require $root . '/kirby/bootstrap.php';

$apply = in_array('--apply', $argv, true);

$kirby = new Kirby(['roots' => ['index' => $root]]);
$kirby->impersonate('kirby');

$page = $kirby->page('ueber-uns/mitglied-werden');
if ($page === null) {
    fwrite(STDERR, "Keine Seite 'ueber-uns/mitglied-werden' gefunden — nichts zu tun.\n");
    exit(1);
}

$images = [
    'mitglied-foyer.jpg' => [
        'from' => 'foyer/phonoluxmaschine/lichtfragment/lichtfragment-phonolux.jpg',
        'de'   => 'Das Foyer der Kinemathek mit der PhonoLuxMaschine („Lichtfragment“ von Holger Förterer)',
        'en'   => 'The Kinemathek foyer with the PhonoLuxMaschine (“Lichtfragment” by Holger Förterer)',
    ],
    'mitglied-kinobar.jpg' => [
        'from' => 'foyer/kinobar/495388044_1246615370805097_4626589089769785584_n.jpg',
        'de'   => 'Die KinoBar in der Kinemathek',
        'en'   => 'The KinoBar at the Kinemathek',
    ],
];

$mailto = function (string $subject, array $lines): string {
    return 'mailto:mitgliedwerden@kinemathek-karlsruhe.de?subject=' . rawurlencode($subject)
        . '&body=' . rawurlencode(implode("\r\n", $lines));
};

$mailDe = $mailto('Mitglied werden', [
    'Guten Tag,', '', 'ich möchte Mitglied der Kinemathek Karlsruhe e.V. werden.', '',
    'Mitgliedschaft (regulär / ermäßigt / Fördermitglied): ',
    'Vor- und Nachname: ', 'Anschrift: ', 'Telefon (freiwillig): ', '',
    'Viele Grüße',
]);
$mailEn = $mailto('Membership', [
    'Hello,', '', 'I would like to become a member of Kinemathek Karlsruhe e.V.', '',
    'Membership (regular / reduced / supporting member): ',
    'First and last name: ', 'Postal address: ', 'Phone (optional): ', '',
    'Kind regards',
]);

$introDe = 'Kino lieben. Kinemathek stärken. Als Mitglied der Kinemathek Karlsruhe e.V. tragen Sie ein Kino mit, '
    . 'das Filme zeigt, die sonst kaum auf die Leinwand kommen – von Filmklassikern bis zu Entdeckungen aus aller Welt.';

$textDe = <<<KT
Die Kinemathek ist ein gemeinnütziger Verein: 1974 von Filmbegeisterten gegründet, bis heute getragen von Menschen, die Kino als gemeinsamen Ort verstehen. Wir laden Sie herzlich ein, dazuzugehören.

## Ihre Vorteile auf einen Blick

- Ermäßigter Eintritt zu allen Vorführungen: 7 € statt 9 €
- Rechtzeitige Informationen über Filmwochen, Filmreihen, Vorträge und Diskussionen
- Einladung zur Mitgliederversammlung des Vereins

(image: mitglied-kinobar.jpg caption: Die KinoBar in der Kinemathek)

## Ihre Mitgliedschaft unterstützt

- ein unabhängiges Programm abseits des kommerziellen Kinos
- die Pflege des Filmerbes und Filme in Originalfassung
- Filmgespräche mit Gästen
- Filmbildung für Kinder, Jugendliche und Schulen
- Festivals und Kooperationen in Karlsruhe
- Medienkunst auf der PhonoLuxMaschine und Ausstellungen im Foyer

## Jetzt Mitglied werden!

| Mitgliedschaft | Jahresbeitrag |
| --- | ---: |
| Regulär | 30 € |
| Ermäßigt\* | 20 € |
| Fördermitglied | 90 € |

\*Schüler\*innen, Studierende, Arbeitslose, Rentner\*innen, Schwerbehinderte

(link: {$mailDe} text: Mitgliedschaft beantragen class: btn)

Der Knopf öffnet eine vorbereitete E-Mail an (link: mailto:mitgliedwerden@kinemathek-karlsruhe.de?subject=Mitglied%20werden text: mitgliedwerden@kinemathek-karlsruhe.de). Bitte schicken Sie uns darin noch keine Bankdaten.

## Gut zu wissen

Die Bezahlung läuft über eine jederzeit widerrufbare Einzugsermächtigung – das erspart uns viel Verwaltungs- und Schreibaufwand. Der Mitgliedsbeitrag wird jährlich zum 1. März abgebucht. Im ersten Jahr wird der Betrag anteilig bis zum nächsten 1. März berechnet.

Eine Beendigung der Mitgliedschaft muss bis zum 31.12. erfolgen. Bereits gezahlte Mitgliedsbeiträge werden nicht erstattet.
KT;

$introEn = 'Love cinema. Support the Kinemathek. As a member of Kinemathek Karlsruhe e.V. you help sustain a cinema '
    . 'that shows films rarely seen on the big screen – from film classics to discoveries from around the world.';

$textEn = <<<KT
The Kinemathek is a non-profit association: founded in 1974 by film enthusiasts and still carried by people who see cinema as a shared place. We warmly invite you to be part of it.

## Your benefits at a glance

- Reduced admission to all screenings: €7 instead of €9
- Timely information about film weeks, film series, talks and discussions
- Invitation to the association’s general meeting

(image: mitglied-kinobar.jpg caption: The KinoBar at the Kinemathek)

## Your membership supports

- an independent programme beyond commercial cinema
- the care of film heritage and films in their original versions
- film talks with guests
- film education for children, young people and schools
- festivals and cooperations in Karlsruhe
- media art on the PhonoLuxMaschine and exhibitions in the foyer

## Become a member now!

| Membership | Annual fee |
| --- | ---: |
| Regular | €30 |
| Reduced\* | €20 |
| Supporting member | €90 |

\*School students, university students, unemployed people, pensioners, people with severe disabilities

(link: {$mailEn} text: Apply for membership class: btn)

The button opens a prepared e-mail to (link: mailto:mitgliedwerden@kinemathek-karlsruhe.de?subject=Membership text: mitgliedwerden@kinemathek-karlsruhe.de). Please do not include any bank details yet.

## Good to know

Payment is made by direct debit authorisation, revocable at any time – this saves us a great deal of administrative work. The membership fee is debited annually on 1 March. In the first year it is calculated pro rata up to the following 1 March.

Membership must be cancelled by 31 December. Fees already paid are not refunded.
KT;

// Quellen prüfen, bevor irgendetwas geschrieben wird
foreach ($images as $name => &$img) {
    $img['file'] = $kirby->file($img['from']);
    if ($img['file'] === null) {
        fwrite(STDERR, "Bildquelle fehlt: {$img['from']}\n");
        exit(1);
    }
    echo ($page->file($name) ? 'vorhanden' : 'kopieren ') . "  {$name}  <-  {$img['from']}\n";
}
unset($img);
echo "ersetzen   intro + text (DE, EN), mainimage\n";

if (!$apply) {
    echo "\nProbelauf — nichts geschrieben. Mit --apply ausführen.\n";
    exit(0);
}

$backup = $root . '/scripts/.backup/mitglied-werden-' . date('Ymd-His');
mkdir($backup, 0775, true);
foreach (glob($page->root() . '/*.txt') as $txt) {
    copy($txt, $backup . '/' . basename($txt));
}
echo "Sicherung  {$backup}\n";

foreach ($images as $name => $img) {
    $file = $page->file($name) ?? $page->createFile([
        'source'   => $img['file']->root(),
        'filename' => $name,
        'template' => 'bild',
    ]);
    $file = $file->update(['alt' => $img['de'], 'groesse' => 'gross'], 'de');
    $file = $file->update(['alt' => $img['en']], 'en');
    if ($name === 'mitglied-foyer.jpg') {
        $hero = $file;
    }
}

$page = $page->update([
    'intro'     => $introDe,
    'text'      => $textDe,
    'mainimage' => [$hero->uuid()->toString()],
], 'de');
$page = $page->update(['intro' => $introEn, 'text' => $textEn], 'en');

echo "Fertig.\n";
