<?php

/**
 * English — secondary content language, served under /en.
 *
 * Untranslated content falls back to German automatically (Kirby merges the
 * default language's fields under every translation), so an EN page never
 * renders empty. Keep the translation KEYS in sync with de.php — a key missing
 * here renders as an empty string on the /en site.
 */

return [
    'code'      => 'en',
    'name'      => 'English',
    'default'   => false,
    'direction' => 'ltr',
    'locale'    => [LC_ALL => 'en_GB.UTF-8'],
    'url'       => '/en',

    'translations' => [
        // ICU date patterns (Kinemathek::localDate / the localDate field method)
        'kinemathek.date.datetime' => 'EE dd MMM yyyy · HH:mm',
        'kinemathek.date.long'     => 'EEEE, dd MMMM yyyy · HH:mm',
        'kinemathek.date.short'    => 'dd MMM yyyy, HH:mm',
        'kinemathek.date.date'     => 'dd MMM yyyy',
        'kinemathek.date.dow'      => 'EE',          // Monatsblatt day bar ("Mon")
        'kinemathek.date.month'    => 'LLLL',        // Monatsblatt month marker
        'kinemathek.date.detail'   => 'EE d MMMM',   // Monatsblatt detail panel
        'kinemathek.date.feed'     => 'EE d MMM, HH:mm', // RSS item title ("Thu 10 Dec, 19:00")

        // Content-type fallback names (displayTitle when nothing is set)
        'kinemathek.showing' => 'Screening',
        'kinemathek.event'   => 'Event',

        // Shared UI
        'kinemathek.tickets'      => 'Tickets',
        'kinemathek.feed.program'     => 'Programme',
        'kinemathek.feed.description' => 'The current programme of the Kinemathek Karlsruhe',
        'kinemathek.tickets.mars' => 'Tickets (Mars EDV)',
        'kinemathek.free'         => 'Free admission',
        'kinemathek.photo'        => 'Photo',
        'kinemathek.calendar'     => 'Add to calendar (.ics)',
        'kinemathek.venue'        => 'Venue',
        'kinemathek.past'         => '(past)',

        // Homepage
        'kinemathek.home.next'        => 'Up next',
        'kinemathek.home.featured'    => 'Festivals & specials',
        'kinemathek.home.fullProgram' => 'View the full programme →',

        // Program / Spielplan
        'kinemathek.program'           => 'Programme',
        'kinemathek.program.list'      => 'Programme',
        'kinemathek.program.none'      => 'No screenings scheduled at the moment.',
        'kinemathek.program.noMatches' => 'No matching dates.',
        'kinemathek.program.nonePast'  => 'No past screenings yet.',

        // Faceted filtering
        'kinemathek.filters.active'     => 'Active filters',
        'kinemathek.filters.none'       => 'none',
        'kinemathek.filters.reset'      => 'Reset filters',
        'kinemathek.filters.by'         => 'Filter by',
        'kinemathek.filters.discussion' => 'only with film talk',
        'kinemathek.filters.subtitled'  => 'only with subtitles',

        // Film archive + single film
        'kinemathek.archive'            => 'Film archive',
        'kinemathek.films'              => 'Films',
        'kinemathek.film.upcomingFlag'  => 'upcoming screenings',
        'kinemathek.film.originalTitle' => 'Original title',
        'kinemathek.film.year'          => 'Year',
        'kinemathek.film.country'       => 'Country',
        'kinemathek.film.language'      => 'Language',
        'kinemathek.film.runtime'       => 'Runtime',
        'kinemathek.film.genre'         => 'Genre',
        'kinemathek.film.directors'     => 'Directed by',
        'kinemathek.film.synopsis'      => 'Synopsis',
        'kinemathek.film.stills'        => 'Stills',
        'kinemathek.film.trailer'       => 'Trailer',
        'kinemathek.film.upcoming'      => 'Upcoming screenings',
        'kinemathek.film.past'          => 'Past screenings',
        'kinemathek.film.events'        => 'Events featuring this film',
        'kinemathek.film.partOfSeries'  => 'Part of the series',
        'kinemathek.film.partOfFestival' => 'Part of',

        // Single showing / event
        'kinemathek.showing.version'    => 'Version',
        'kinemathek.showing.discussion' => 'With film talk.',
        'kinemathek.showing.film'       => 'Film',
        'kinemathek.showing.others'     => 'More dates for this film',
        'kinemathek.event.discussion'   => 'With talk.',

        // Meta-description fallback (search/share snippets) — own key, see de.php
        'kinemathek.meta.description'    => 'Cinema in the Kaiserpassage',

        // Monatsblatt (the designed Spielplan view)
        'kinemathek.mb.eyebrow'          => 'Low-barrier, air-conditioned and breastfeeding-friendly',
        'kinemathek.mb.inCinema'         => 'at the cinema',
        'kinemathek.mb.today'            => 'Today',
        'kinemathek.mb.soon'             => 'Coming up',
        'kinemathek.mb.archive'          => 'Archive',
        'kinemathek.mb.filter'           => 'Filter',
        'kinemathek.mb.all'              => 'All',
        'kinemathek.mb.show'             => 'screening',
        'kinemathek.mb.film'             => 'film',
        'kinemathek.mb.allFilms'         => 'All films',
        'kinemathek.mb.shows'            => 'screenings',
        'kinemathek.mb.series'           => 'Series',
        'kinemathek.mb.allSeries'        => 'All series',
        'kinemathek.mb.close'            => 'Close',
        'kinemathek.mb.nav'              => 'Sections',
        'kinemathek.mb.nav.all'          => 'All sections',
        'kinemathek.mb.nav.program'      => 'Programme',
        'kinemathek.mb.nav.films'        => 'Films',
        'kinemathek.mb.nav.events'       => 'Special Events',
        'kinemathek.mb.talk'             => 'Film talk',
        'kinemathek.mb.filmpage'         => 'Film page',
        'kinemathek.mb.eventpage'        => 'Event details',
        'kinemathek.mb.seriespage'       => 'Series page',
        'kinemathek.mb.legend.omuVariants' => '(e) English subtitles',
        'kinemathek.mb.legend.talk'      => 'Screening with introduction/film talk',
        'kinemathek.mb.legend.saal'      => 'Held in the Saal',
        'kinemathek.mb.legend.box'       => 'Held in the Box',
        'kinemathek.mb.legend.foyer'     => 'Held in the Foyer',
        'kinemathek.mb.legend.unterwegs' => 'open air & other venues',
        'kinemathek.mb.collection.none'  => 'Nothing scheduled right now — as soon as something is coming up, the programme appears here automatically.',
        'kinemathek.mb.subpages.idle'    => 'Nothing scheduled at the moment',
        'kinemathek.mb.reihen'           => 'Current series',
        'kinemathek.mb.showProgram'      => 'Show programme',
        'kinemathek.venue.unterwegs'     => 'Out & about',
        'kinemathek.mb.boxoffice'        => 'Box office',
        'kinemathek.mb.office'           => 'Office',
        'kinemathek.mb.support'          => 'Kindly supported by Filmförderung Baden-Württemberg and the City of Karlsruhe',

        // Newsletter: hint below the programme + prepared e-mail
        'kinemathek.newsletter.hint'    => 'The programme by e-mail?',
        'kinemathek.newsletter.button'  => 'Subscribe to the newsletter',
        'kinemathek.newsletter.subject' => 'Subscribe to the newsletter',
        'kinemathek.newsletter.body'    => "Hello,\r\n\r\nI would like to subscribe to the Kinemathek Karlsruhe newsletter. Please add this e-mail address to the mailing list.\r\n\r\nI agree that it is measured whether I open the newsletter and which links I click. I can withdraw my consent at any time. Privacy notice: https://kinemathek-karlsruhe.de/en/datenschutz\r\n\r\nName (optional): \r\n\r\nKind regards",

        // Versions (spelled-out subtitle markers in the detail panel)
        'kinemathek.version.omu'  => 'Original version with German subtitles',
        'kinemathek.version.omeu' => 'Original version with English subtitles',
        'kinemathek.version.of'   => 'Original version',
        'kinemathek.version.dtf'  => 'German-dubbed version',

        // TMDB attribution (required wording, SPEC §4)
        'kinemathek.tmdb.attribution' =>
            'This product uses the TMDB API but is not endorsed or certified '
            . 'by TMDB.',
    ],
];
