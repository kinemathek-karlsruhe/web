<?php

/**
 * German — the DEFAULT content language (SPEC: the Kinemathek's house language).
 *
 * url '/' keeps German at the bare root (no /de prefix), so all existing URLs
 * stay stable; English lives under /en (see en.php). Content files carry the
 * language code: film.de.txt / film.en.txt (scripts/migrate-content-multilang.php
 * renames a pre-multilang content tree).
 *
 * The 'translations' block feeds the frontend t() helper. BOTH language files
 * must define the SAME keys — t() has no automatic cross-language fallback for
 * site translations, a missing key renders as an empty string.
 *
 * date.* keys are ICU datetime patterns for Kinemathek::localDate()
 * (IntlDateFormatter — quoted literals like 'Uhr' are ICU syntax, NOT PHP
 * date() format characters).
 */

return [
    'code'      => 'de',
    'name'      => 'Deutsch',
    'default'   => true,
    'direction' => 'ltr',
    'locale'    => [LC_ALL => 'de_DE.UTF-8'],
    'url'       => '/',

    'translations' => [
        // ICU date patterns (Kinemathek::localDate / the localDate field method)
        'kinemathek.date.datetime' => "EE dd.MM.yyyy · HH:mm 'Uhr'",
        'kinemathek.date.long'     => "EEEE, dd.MM.yyyy · HH:mm 'Uhr'",
        'kinemathek.date.short'    => "dd.MM.yyyy HH:mm 'Uhr'",
        'kinemathek.date.date'     => 'dd.MM.yyyy',
        'kinemathek.date.dow'      => 'EE',          // Monatsblatt day bar ("Mo")
        'kinemathek.date.month'    => 'LLLL',        // Monatsblatt month marker
        'kinemathek.date.detail'   => 'EE d. LLLL',  // Monatsblatt detail panel
        'kinemathek.date.feed'     => 'EE dd.MM., HH:mm', // RSS item title ("Do. 10.12., 19:00")

        // Content-type fallback names (displayTitle when nothing is set)
        'kinemathek.showing' => 'Vorstellung',
        'kinemathek.event'   => 'Veranstaltung',

        // Shared UI
        'kinemathek.tickets'      => 'Tickets',
        'kinemathek.feed.program'     => 'Programm',
        'kinemathek.feed.description' => 'Das aktuelle Programm der Kinemathek Karlsruhe',
        'kinemathek.tickets.mars' => 'Tickets (Mars EDV)',
        'kinemathek.free'         => 'Freier Eintritt',
        'kinemathek.photo'        => 'Foto',
        'kinemathek.calendar'     => 'In Kalender (.ics)',
        'kinemathek.venue'        => 'Ort',
        'kinemathek.past'         => '(vergangen)',

        // Homepage
        'kinemathek.home.next'        => 'Als Nächstes',
        'kinemathek.home.featured'    => 'Festivals & Besonderes',
        'kinemathek.home.fullProgram' => 'Ganzen Spielplan ansehen →',

        // Program / Spielplan
        'kinemathek.program'           => 'Spielplan',
        'kinemathek.program.list'      => 'Programm',
        'kinemathek.program.none'      => 'Derzeit keine Termine.',
        'kinemathek.program.noMatches' => 'Keine passenden Termine.',
        'kinemathek.program.nonePast'  => 'Noch keine vergangenen Termine.',

        // Faceted filtering
        'kinemathek.filters.active'     => 'Aktive Filter',
        'kinemathek.filters.none'       => 'keine',
        'kinemathek.filters.reset'      => 'Filter zurücksetzen',
        'kinemathek.filters.by'         => 'Filtern nach',
        'kinemathek.filters.discussion' => 'nur mit Filmgespräch',
        'kinemathek.filters.subtitled'  => 'nur mit Untertiteln',

        // Film archive + single film
        'kinemathek.archive'            => 'Filmarchiv',
        'kinemathek.films'              => 'Filme',
        'kinemathek.film.upcomingFlag'  => 'kommende Termine',
        'kinemathek.film.originalTitle' => 'Originaltitel',
        'kinemathek.film.year'          => 'Jahr',
        'kinemathek.film.country'       => 'Land',
        'kinemathek.film.language'      => 'Sprache',
        'kinemathek.film.runtime'       => 'Laufzeit',
        'kinemathek.film.genre'         => 'Genre',
        'kinemathek.film.directors'     => 'Regie',
        'kinemathek.film.synopsis'      => 'Inhalt',
        'kinemathek.film.stills'        => 'Szenenbilder',
        'kinemathek.film.trailer'       => 'Trailer',
        'kinemathek.film.upcoming'      => 'Kommende Vorstellungen',
        'kinemathek.film.past'          => 'Frühere Vorstellungen',
        'kinemathek.film.events'        => 'Veranstaltungen mit diesem Film',
        'kinemathek.film.partOfSeries'  => 'Teil der Reihe',
        'kinemathek.film.partOfFestival' => 'Teil von',

        // Single showing / event
        'kinemathek.showing.version'    => 'Fassung',
        'kinemathek.showing.discussion' => 'Mit Filmgespräch.',
        'kinemathek.showing.film'       => 'Film',
        'kinemathek.showing.others'     => 'Weitere Termine dieses Films',
        'kinemathek.event.discussion'   => 'Mit Gespräch.',

        // Meta-description fallback (search/share snippets) — deliberately its
        // own key: the visible eyebrow line can change without silently
        // rewriting the site's SEO description (and vice versa)
        'kinemathek.meta.description'    => 'Kino in der Kaiserpassage',

        // Monatsblatt (the designed Spielplan view)
        'kinemathek.mb.eyebrow'          => 'Barrierearm, klimatisiert und stillfreundlich',
        'kinemathek.mb.inCinema'         => 'im Kino',
        'kinemathek.mb.today'            => 'Heute',
        'kinemathek.mb.soon'             => 'Demnächst',
        'kinemathek.mb.archive'          => 'Archiv',
        'kinemathek.mb.filter'           => 'Filter',
        'kinemathek.mb.all'              => 'Alle',
        'kinemathek.mb.show'             => 'Vorstellung',
        'kinemathek.mb.film'             => 'Film',
        'kinemathek.mb.allFilms'         => 'Alle Filme',
        'kinemathek.mb.shows'            => 'Vorstellungen',
        'kinemathek.mb.series'           => 'Reihe',
        'kinemathek.mb.allSeries'        => 'Alle Reihen',
        'kinemathek.mb.close'            => 'Schließen',
        'kinemathek.mb.nav'              => 'Bereiche',
        'kinemathek.mb.nav.all'          => 'Alle Bereiche',
        'kinemathek.mb.nav.program'      => 'Programm',
        'kinemathek.mb.nav.films'        => 'Filme',
        'kinemathek.mb.nav.events'       => 'Sonderveranstaltungen',
        'kinemathek.mb.talk'             => 'Filmgespräch',
        'kinemathek.mb.filmpage'         => 'Zur Filmseite',
        'kinemathek.mb.eventpage'        => 'Eventdetails',
        'kinemathek.mb.seriespage'       => 'Zur Reihe',
        'kinemathek.mb.legend.omuVariants' => '(e) engl. UT',
        'kinemathek.mb.legend.talk'      => 'Vorstellung mit Einführung/Filmgespräch',
        'kinemathek.mb.legend.saal'      => 'Veranstaltung im Saal',
        'kinemathek.mb.legend.box'       => 'Veranstaltung in der Box',
        'kinemathek.mb.legend.foyer'     => 'Veranstaltung im Foyer',
        'kinemathek.mb.legend.unterwegs' => 'Open Air & andere Orte',
        'kinemathek.mb.collection.none'  => 'Zurzeit nichts im Spielplan — sobald hier etwas ansteht, erscheint das Programm automatisch an dieser Stelle.',
        'kinemathek.mb.subpages.idle'    => 'Aktuell keine Termine',
        'kinemathek.mb.reihen'           => 'Aktuelle Reihen',
        'kinemathek.mb.showProgram'      => 'Spielplan anzeigen',
        'kinemathek.venue.unterwegs'     => 'Unterwegs',
        'kinemathek.mb.boxoffice'        => 'Kasse',
        'kinemathek.mb.office'           => 'Büro',
        'kinemathek.mb.support'          => 'Mit freundlicher Unterstützung von Filmförderung Baden-Württemberg und Stadt Karlsruhe',

        // Newsletter: Hinweis unter dem Spielplan + vorbereitete E-Mail
        'kinemathek.newsletter.hint'    => 'Das Programm per E-Mail?',
        'kinemathek.newsletter.button'  => 'Newsletter abonnieren',
        'kinemathek.newsletter.subject' => 'Newsletter abonnieren',
        'kinemathek.newsletter.body'    => "Guten Tag,\r\n\r\nich möchte den Newsletter der Kinemathek Karlsruhe abonnieren. Bitte nehmen Sie diese E-Mail-Adresse in den Verteiler auf.\r\n\r\nIch bin damit einverstanden, dass gemessen wird, ob ich den Newsletter öffne und welche Links ich anklicke. Meine Einwilligung kann ich jederzeit widerrufen. Datenschutzhinweise: https://kinemathek-karlsruhe.de/datenschutz\r\n\r\nName (freiwillig): \r\n\r\nViele Grüße",

        // Fassungen (spelled-out subtitle markers in the detail panel)
        'kinemathek.version.omu'  => 'Originalfassung mit deutschen Untertiteln',
        'kinemathek.version.omeu' => 'Originalfassung mit englischen Untertiteln',
        'kinemathek.version.of'   => 'Originalfassung',
        'kinemathek.version.dtf'  => 'Deutsche Fassung',

        // TMDB attribution (required wording, SPEC §4)
        'kinemathek.tmdb.attribution' =>
            'Dieses Produkt nutzt die TMDB-API, ist aber nicht von TMDB '
            . 'unterstützt oder zertifiziert.',
    ],
];
