<?php

/**
 * Einmalige Inhaltspflege: Abschnitt „Newsletter“ in die Datenschutzerklärung
 * einfügen (DE + EN), vor „Kartenkauf“ / „Ticket purchases“. Der übrige Text
 * bleibt, bis auf die Klarstellung, dass „kein Tracking“ die Website meint.
 *
 * EINMAL PRO UMGEBUNG, idempotent:
 *
 *     php scripts/update-datenschutz-newsletter.php          # Probelauf
 *     php scripts/update-datenschutz-newsletter.php --apply  # wirklich schreiben
 *
 * Kopie der alten Inhalte: scripts/.backup/.
 */

declare(strict_types=1);

umask(0002); // der Webserver schreibt als Gruppe

$root = dirname(__DIR__);
require $root . '/kirby/bootstrap.php';

$kirby = new Kirby(['roots' => ['index' => $root]]);
$kirby->impersonate('kirby');

$page = $kirby->page('datenschutz');
if ($page === null) {
    fwrite(STDERR, "Keine Seite 'datenschutz' gefunden — nichts zu tun.\n");
    exit(1);
}

$jobs = [
    'de' => [
        'before'  => '## Kartenkauf',
        'replace' => ['Wir setzen keine Analyse-, Tracking- oder Werbedienste ein', 'Auf dieser Website setzen wir keine Analyse-, Tracking- oder Werbedienste ein'],
        'section' => <<<'KT'
        ## Newsletter

        Wenn Sie unseren Newsletter abonnieren, verarbeiten wir Ihre E-Mail-Adresse und, falls Sie ihn angeben, Ihren Namen, um Ihnen unser Programm sowie Hinweise auf Veranstaltungen und Projekte zu senden. Rechtsgrundlage ist Ihre Einwilligung (Art. 6 Abs. 1 lit. a DSGVO).

        Die Anmeldung erfolgt per E-Mail an uns. Diese E-Mail bewahren wir auf, um Ihre Einwilligung nachweisen zu können (Art. 7 Abs. 1 DSGVO).

        Für den Versand nutzen wir den Dienst Loops der Astrodon Corporation, USA. Dort werden Ihre E-Mail-Adresse und gegebenenfalls Ihr Name gespeichert. Der Anbieter ist für uns als Auftragsverarbeiter nach Art. 28 DSGVO tätig. Dabei werden Daten in die USA übermittelt. Grundlage ist der Angemessenheitsbeschluss der EU-Kommission zum EU-U.S. Data Privacy Framework (Art. 45 DSGVO), nach dem der Anbieter zertifiziert ist. Weitere Informationen: (link: https://loops.so/privacy text: Datenschutzhinweise von Loops rel: noopener noreferrer)

        **Messung von Öffnungen und Klicks:** Wir messen, ob und wann Sie den Newsletter öffnen und welche Links Sie anklicken. Dazu enthält der Newsletter ein kleines Bild, das beim Öffnen geladen wird, und Links, die den Klick erfassen. So sehen wir, welche Themen interessieren. Rechtsgrundlage ist Ihre Einwilligung, die Sie mit der Anmeldung erteilen (Art. 6 Abs. 1 lit. a DSGVO, § 25 Abs. 1 TDDDG).

        Sie können Ihre Einwilligung jederzeit mit Wirkung für die Zukunft widerrufen und den Newsletter abbestellen. Eine kurze E-Mail an info@kinemathek-karlsruhe.de genügt. Die Messung lässt sich nicht einzeln abschalten; sie endet mit der Abmeldung. Wir löschen Ihre Adresse dann aus dem Verteiler. Den Nachweis Ihrer Einwilligung bewahren wir bis zu drei Jahre auf, um uns gegen mögliche Ansprüche verteidigen zu können (Art. 6 Abs. 1 lit. f DSGVO).
        KT,
    ],
    'en' => [
        'before'  => '## Ticket purchases',
        'replace' => ['We do not use any analytics, tracking or advertising services', 'On this website, we do not use any analytics, tracking or advertising services'],
        'section' => <<<'KT'
        ## Newsletter

        If you subscribe to our newsletter, we process your email address and, if you provide it, your name in order to send you our programme and information about events and projects. The legal basis is your consent (Article 6(1)(a) of the GDPR).

        You subscribe by sending us an email. We keep this email as proof of your consent (Article 7(1) of the GDPR).

        We use the service Loops, provided by Astrodon Corporation, USA, to send the newsletter. Your email address and, where provided, your name are stored there. The provider acts on our behalf as a data processor in accordance with Article 28 of the GDPR. This involves transferring data to the USA. The transfer is based on the European Commission’s adequacy decision for the EU-U.S. Data Privacy Framework (Article 45 of the GDPR), under which the provider is certified. Further information: (link: https://loops.so/privacy text: Loops privacy policy rel: noopener noreferrer)

        **Measuring opens and clicks:** We measure whether and when you open the newsletter and which links you click. For this purpose, the newsletter contains a small image that is loaded when you open it, and links that record the click. This shows us which topics are of interest. The legal basis is your consent, which you give when subscribing (Article 6(1)(a) of the GDPR, Section 25(1) of the TDDDG).

        You may withdraw your consent and unsubscribe at any time with effect for the future by sending a short email to info@kinemathek-karlsruhe.de. The measurement cannot be switched off separately; it ends when you unsubscribe. We will then delete your address from the mailing list. We keep proof of your consent for up to three years in order to defend ourselves against possible claims (Article 6(1)(f) of the GDPR).
        KT,
    ],
];

$new = [];
foreach ($jobs as $lang => $job) {
    $text = $page->content($lang)->get('text')->value();
    if (str_contains($text, "## Newsletter")) {
        echo "{$lang}: Abschnitt schon vorhanden — übersprungen.\n";
        continue;
    }
    if (substr_count($text, $job['before']) !== 1 || substr_count($text, $job['replace'][0]) !== 1) {
        fwrite(STDERR, "{$lang}: Textstelle nicht eindeutig gefunden — Abbruch, nichts geschrieben.\n");
        exit(1);
    }
    $text = str_replace($job['replace'][0], $job['replace'][1], $text);
    $new[$lang] = str_replace($job['before'], $job['section'] . "\n\n" . $job['before'], $text);
    echo "{$lang}: Abschnitt wird vor „{$job['before']}“ eingefügt.\n";
}

if ($new === [] || !in_array('--apply', $argv, true)) {
    echo $new === [] ? "Nichts zu tun.\n" : "Probelauf — nichts geschrieben. Mit --apply ausführen.\n";
    exit(0);
}

$backup = $root . '/scripts/.backup/datenschutz-' . date('Ymd-His');
mkdir($backup, 0775, true);
foreach (glob($page->root() . '/*.txt') as $txt) {
    copy($txt, $backup . '/' . basename($txt));
}
echo "Sicherung  {$backup}\n";

foreach ($new as $lang => $text) {
    $page = $page->update(['text' => $text], $lang);
}
echo "Fertig.\n";
