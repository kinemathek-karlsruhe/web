<?php

/**
 * Einmalige Inhaltspflege: Hinweise auf die Messung von Öffnungen/Klicks aus
 * Newsletter-Seite (samt Mailtext im Knopf) und Datenschutzerklärung nehmen —
 * die Messung ist in Loops ausgeschaltet. Ändert NUR diese Stellen; Panel-
 * Änderungen am übrigen Text bleiben. Idempotent, einmal pro Umgebung:
 *
 *     php scripts/update-newsletter-ohne-messung.php [--apply]
 */

declare(strict_types=1);

umask(0002); // der Webserver schreibt als Gruppe

$root = dirname(__DIR__);
require $root . '/kirby/bootstrap.php';

$kirby = new Kirby(['roots' => ['index' => $root]]);
$kirby->impersonate('kirby');

$q     = fn (string $s): string => '~' . preg_quote($s, '~') . '~u';
$apply = in_array('--apply', $argv, true);
$jobs  = [
    'ueber-uns/newsletter' => [
        'de' => [
            $q(rawurlencode('Ich bin damit einverstanden, dass gemessen wird, ob ich den Newsletter öffne und welche Links ich anklicke. ')) => '',
            $q('Wir messen, ob der Newsletter geöffnet wird und welche Links angeklickt werden. Mit der Anmeldung willigen Sie darin ein. Mehr dazu in unseren') => 'Mehr zum Umgang mit Ihren Daten steht in unseren',
        ],
        'en' => [
            $q(rawurlencode('I agree that it is measured whether I open the newsletter and which links I click. ')) => '',
            $q('We measure whether the newsletter is opened and which links are clicked. By subscribing, you consent to this. Read more in our') => 'Read more about how we handle your data in our',
        ],
    ],
    'datenschutz' => [
        'de' => [
            '~\*\*Messung von Öffnungen und Klicks:\*\*[^\r\n]*\R+~u' => '',
            $q(' Die Messung lässt sich nicht einzeln abschalten; sie endet mit der Abmeldung.') => '',
        ],
        'en' => [
            '~\*\*Measuring opens and clicks:\*\*[^\r\n]*\R+~u' => '',
            $q(' The measurement cannot be switched off separately; it ends when you unsubscribe.') => '',
        ],
    ],
];

foreach ($jobs as $id => $langs) {
    $page = $kirby->page($id) ?? exit("Seite {$id} fehlt.\n");
    if ($apply) {
        $backup = $root . '/scripts/.backup/ohne-messung-' . basename($id) . '-' . date('Ymd-His');
        mkdir($backup, 0775, true);
        foreach (glob($page->root() . '/*.txt') as $txt) {
            copy($txt, $backup . '/' . basename($txt));
        }
    }
    foreach ($langs as $lang => $rules) {
        $text = $page->content($lang)->get('text')->value();
        $hits = 0;
        foreach ($rules as $pattern => $replacement) {
            $text  = preg_replace($pattern, $replacement, $text, -1, $n);
            $hits += $n;
        }
        echo "{$id} [{$lang}]: {$hits} von " . count($rules) . " Stellen\n";
        if ($apply && $hits > 0) {
            $page = $page->update(['text' => $text], $lang);
        }
    }
}
echo $apply ? "Fertig.\n" : "Probelauf — nichts geschrieben.\n";
