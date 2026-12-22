<?php

/**
 * Kinemathek Karlsruhe — core backend plugin.
 *
 * One plugin, one registration. Covers:
 *  - the Film / Showing / Event content model (page models)
 *  - the relational logic (Film <-> Showings) and the unified, chronological
 *    "what's on" program (Showings + Events interleaved) — SPEC §3 / §8
 *  - faceted filtering of films/events (SPEC §5)
 *  - per-Showing / per-Event ICS export building blocks (SPEC §6)
 *
 * Privacy (SPEC §7): nothing here makes an outbound request. TMDB enrichment is
 * a separate, server-side, cached plugin (kinemathek-tmdb); this one only reads
 * local content. The public site never talks to a third party.
 */

use Kirby\Cms\App;
use Kirby\Cms\Pages;
use Kirby\Toolkit\Str;

// All dates are interpreted in the venue's wall-clock time zone so that
// "today", program ordering and the ICS local-time output agree (SPEC §6).
date_default_timezone_set((string) (option('kinemathek.ics.timezone') ?? 'Europe/Berlin'));

// Autoload plugin classes + page models.
load([
    'Kinemathek\\Kinemathek'      => __DIR__ . '/classes/Kinemathek.php',
    'Kinemathek\\Ics'             => __DIR__ . '/src/Ics.php',
    'Kinemathek\\Feed'            => __DIR__ . '/src/Feed.php',
    'Kinemathek\\ShowingCreateDialog' => __DIR__ . '/src/ShowingCreateDialog.php',
    'Kinemathek\\OccurrenceTrait' => __DIR__ . '/models/OccurrenceTrait.php',
    'Kinemathek\\FilmPage'        => __DIR__ . '/models/FilmPage.php',
    'Kinemathek\\ShowingPage'     => __DIR__ . '/models/ShowingPage.php',
    'Kinemathek\\EventPage'       => __DIR__ . '/models/EventPage.php',
]);

/**
 * Cache-busting for our own assets: every css()/js() call for a local file
 * gets `?v={mtime}`. The server sends no Cache-Control for /assets, so
 * browsers cache heuristically — for days on a long-unchanged file — and a
 * deploy that changes HTML + CSS together showed new markup with stale CSS
 * (2026-11: synopsis pushed below the poster on the film page).
 */
$versionAsset = function (App $kirby, string $url): string {
    if (preg_match('#^(https?:)?//#', $url) === 1 || str_contains($url, '?')) {
        return $url;
    }
    $file = $kirby->root('index') . '/' . ltrim($url, '/');
    return is_file($file) ? $url . '?v=' . filemtime($file) : $url;
};

App::plugin('kinemathek/core', [

    'components' => [
        'css' => fn (App $kirby, string $url, $options = null): string => $versionAsset($kirby, $url),
        'js'  => fn (App $kirby, string $url, $options = null): string => $versionAsset($kirby, $url),
    ],

    // Behaviour intrinsic to each content type lives on its model.
    'pageModels' => [
        'film'    => Kinemathek\FilmPage::class,
        'showing' => Kinemathek\ShowingPage::class,
        'event'   => Kinemathek\EventPage::class,
    ],

    // Makes Kirby resolve the .ics extension to the right MIME type.
    'fileTypes' => [
        'ics' => [
            'mime' => 'text/calendar',
            'type' => 'document',
        ],
    ],

    // Abonnierbare Programm-Feeds (App / Appack, Kalender, Feedreader):
    // /programm.ics und /feed.xml, je auch unter /en/. `language: *` lässt
    // Kirby die Route für jede Sprache (mit Präfix) anlegen und die Sprache
    // setzen — t() und die Inhalte kommen dann schon richtig übersetzt.
    'routes' => [
        [
            'pattern'  => 'programm.ics',
            'language' => '*',
            'action'   => fn () => Kinemathek\Feed::ics(kirby()),
        ],
        [
            'pattern'  => 'feed.xml',
            'language' => '*',
            'action'   => fn () => Kinemathek\Feed::rss(kirby()),
        ],
    ],

    // Panel: die Vorstellungs-Listen am Film (Tab „Vorführungen"). Eine
    // normale `pages`-Sektion, nur dass ihr Plus nicht Kirbys Anlege-Dialog
    // öffnet (der würde UNTER dem Film anlegen), sondern den eigenen Dialog
    // unten — Gegenstück im Panel: index.js.
    'sections' => [
        'filmshowings' => [
            'extends'  => 'pages',
            'computed' => [
                'add' => function () {
                    if ($this->create === false) {
                        return false;
                    }
                    return kirby()->page('program')?->permissions()->can('create') === true;
                },
            ],
        ],
    ],

    'areas' => [
        'site' => fn () => [
            'dialogs' => [
                'kinemathek.showing.create' => [
                    'pattern' => 'kinemathek/showings/create',
                    'load'    => fn () => (new Kinemathek\ShowingCreateDialog(
                        (string) kirby()->request()->get('film')
                    ))->load(),
                    'submit'  => fn () => (new Kinemathek\ShowingCreateDialog(
                        (string) kirby()->request()->get('filmPath')
                    ))->submit(kirby()->request()->get()),
                ],
            ],
        ],
    ],

    'hooks' => [
        /**
         * Page-cache lifetime: the program boundary, "Demnächst" tags and
         * upcoming/past splits all depend on "today", but Kirby's pages cache
         * only invalidates on content changes. Expire every cached page at the
         * next midnight (venue time zone, pinned above) so date-driven state
         * rolls over on its own. expires() only ever *reduces* a lifetime, and
         * it is not serialized into the HTTP response — server-cache only.
         * No-op while the pages cache is off (e.g. local dev).
         */
        'page.render:before' => function (string $contentType, array $data, $page) {
            kirby()->response()->expires('tomorrow');
            return $data;
        },

        /**
         * Editors write "(image: … width: 100px)" — but the HTML width/height
         * attribute is a bare number, so browsers ignore "100px" and render
         * the image at its natural size (a small inline logo suddenly blows up
         * a showing row). Strip the unit inside image/file tags before parsing.
         */
        'kirbytags:before' => function (?string $text = null) {
            if ($text === null || str_contains($text, '(') === false) {
                return $text;
            }
            return preg_replace_callback(
                '/\((?:image|file):[^)]*\)/i',
                fn (array $m) => preg_replace('/\b(width|height):\s*(\d+)\s*px\b/i', '$1: $2', $m[0]),
                $text
            );
        },
    ],

    'siteMethods' => [
        /**
         * The unified, chronological "what's on" program (SPEC §3 / §8):
         * Showings + Events merged, future-only, soonest first.
         *
         * @param array $options includeToday(bool), categories(array|null),
         *                        limit(int|null)
         */
        'program' => fn (array $options = []): Pages => Kinemathek\Kinemathek::program($options),

        /** Canonical film archive source (events excluded, SPEC §2.3). */
        'films' => fn (): Pages => Kinemathek\Kinemathek::films(),

        /** The single next item on the program (homepage "today/next", SPEC §8). */
        'nextOnProgram' => fn (bool $includeToday = true) =>
            Kinemathek\Kinemathek::program(['includeToday' => $includeToday, 'limit' => 1])->first(),

        /**
         * Distinct values a facet carries across the content — for Panel
         * pre-filter option lists, e.g. `query: site.facetOptions("series")`.
         */
        'facetOptions' => fn (string $facet = ''): array => Kinemathek\Kinemathek::facetOptions($facet),
    ],

    'fieldMethods' => [
        /**
         * Render a tags/multiselect value as a clean delimited list, regardless
         * of whether it is stored comma-separated or as a YAML sequence.
         * Preserves the original casing (unlike the lower-casing facet logic).
         */
        'commaList' => fn ($field, string $glue = ', ') =>
            implode($glue, Kinemathek\Kinemathek::splitField($field)),

        /**
         * Locale-aware date output for the current content language (templates
         * only — Panel info:/num: keep the locale-neutral toDate()). Formats:
         * datetime | long | short | date — see Kinemathek::localDate().
         */
        'localDate' => fn ($field, string $format = 'datetime'): string =>
            $field->isEmpty()
                ? ''
                : Kinemathek\Kinemathek::localDate($field->toDate(), $format),
    ],

    'fileMethods' => [
        /**
         * Bildunterschrift für die öffentliche Seite (Klartext). `caption` ist
         * übersetzbar (Content-Merge = Fallback auf Deutsch). Mit $altFallback
         * springt der Alt-Text ein — so wie Text-/Bereichsseiten ihn vor dem
         * eigenen Feld schon als Unterschrift gezeigt haben.
         */
        'captionText' => function (bool $altFallback = false): string {
            $caption = trim($this->content()->get('caption')->value() ?? '');
            if ($caption === '' && $altFallback) {
                $caption = trim($this->content()->get('alt')->value() ?? '');
            }
            return $caption;
        },

        /**
         * „Foto: Name“ oder ''. `credit` ist `translate: false` → aus der
         * Default-Sprache lesen: eine leer geschriebene EN-Kopie überdeckt
         * sonst den deutschen Wert (s. CLAUDE.md, Kartenbild/Reihen-Filter).
         */
        'creditText' => function (): string {
            $lang   = $this->kirby()->defaultLanguage()?->code();
            $credit = trim($this->content($lang)->get('credit')->value() ?? '');
            if ($credit === '') {
                return '';
            }
            // Wer „Foto: …“ / „© …“ schon selbst schreibt, bekommt es nicht doppelt
            if (preg_match('/^(fotos?\b|photos?\b|©|\(c\))/iu', $credit)) {
                return $credit;
            }
            return t('kinemathek.photo', 'Foto') . ': ' . $credit;
        },

        /** Unterschrift + Credit in einer Zeile, z. B. für die Lightbox. */
        'captionLine' => fn (bool $altFallback = false): string => implode(' — ', array_filter([
            $this->captionText($altFallback),
            $this->creditText(),
        ])),
    ],

    // Cross-type page methods for the ICS export. Showings and Events both
    // carry a `date` field, so these work uniformly on either.
    'pageMethods' => [
        /**
         * Das Bild, mit dem diese Seite als Karteikarte auf ihrer
         * Bereichsseite erscheint (snippet `subpage-cards`). Reihenfolge:
         *   1. das Feld `cover` ("Kartenbild") — die redaktionelle Wahl,
         *   2. das erste `bilder`-Bild mit Darstellung "Groß" (`groesse`) —
         *      also ein Foto/Plakat, nie eine der kleinen Logo-Kacheln,
         *   3. `mainimage` (Textseiten haben kein `bilder`-Feld).
         * Kein Treffer -> null, die Karte bleibt eine reine Textkarte.
         * Bewusst KEIN "sonst das erste beliebige Bild": das wäre auf den
         * Kooperations-Seiten regelmäßig ein Partnerlogo.
         */
        'cardImage' => function (): ?\Kirby\Cms\File {
            // Dateireferenzen sind translate: false, also IMMER aus der
            // DEFAULT-Sprache lesen — nie aus der Anfragesprache. Eine
            // Übersetzungsdatei kann eine leer geschriebene Kopie des Feldes
            // enthalten, und der Content-Merge legt diesen leeren String beim
            // Lesen über den deutschen Wert: auf /en verschwand das Bild
            // (gleiche Falle wie beim Reihen-Vorfilter, s. collection.php).
            $content = $this->content(kirby()->defaultLanguage()?->code());

            if ($cover = $content->get('cover')->toFile()) {
                return $cover;
            }
            foreach ($content->get('bilder')->toFiles() as $bild) {
                if ($bild->groesse()->value() === 'gross') {
                    return $bild;
                }
            }
            return $content->get('mainimage')->toFile();
        },

        /**
         * Das kommende Programm einer Bereichsseite: Spielplan eingeschränkt
         * auf ihre `categories` UND die redaktionellen Vorfilter
         * (filter<Facet>, gespiegelt aus Kinemathek::FACETS). `null`, wenn die
         * Seite gar nicht eingegrenzt ist — eine unkonfigurierte Bereichsseite
         * zeigt nichts (statt den ganzen Kalender), und „nichts konfiguriert"
         * ist etwas anderes als „gerade nichts im Programm".
         * Mit dem Schalter `includeSubpages` kommen die Termine aller
         * gelisteten Bereichs-Unterseiten dazu (Foyer: Lost + Found, KinoBar …),
         * jeder Termin nur einmal, chronologisch einsortiert.
         * Genutzt vom Controller `collection.php` und von den Karteikarten
         * (`subpage-cards`: Reihen ohne Termine rutschen nach unten).
         */
        'collectionProgram' => function (): ?Pages {
            // Categories und Vorfilter sind redaktionelle Routing-Konfiguration
            // (alle translate: false), also aus der DEFAULT-Sprache lesen — nie
            // aus der Anfragesprache. Auf /en kann die Übersetzungsdatei eine
            // leer geschriebene Kopie eines (früher übersetzbaren) Filterfelds
            // tragen, die der Content-Merge beim Lesen über den deutschen Wert
            // legt — die /en-Liste wäre still leer.
            $lang       = kirby()->defaultLanguage()?->code();
            $cfg        = $this->content($lang);
            $categories = Kinemathek\Kinemathek::splitField($cfg->get('categories'));

            // filterSeries/filterGenre/… per Facettenname; leere Felder
            // ergeben [] und schränken nichts ein.
            $presetFacets = [];
            foreach (array_keys(Kinemathek\Kinemathek::FACETS) as $facet) {
                $values = Kinemathek\Kinemathek::splitField($cfg->get('filter' . ucfirst($facet)));
                if ($values !== []) {
                    $presetFacets[$facet] = $values;
                }
            }
            // Boolean-Facette: nur Termine mit Filmgespräch.
            if ($cfg->get('filterDiscussion')->toBool() === true) {
                $presetFacets['discussion'] = '1';
            }

            // Termine der Unterseiten einsammeln: null = keine Unterseite ist
            // eingegrenzt (oder der Schalter ist aus).
            $fromSubpages = null;
            if ($cfg->get('includeSubpages')->toBool() === true) {
                foreach ($this->index()->listed() as $sub) {
                    if ($sub->intendedTemplate()->name() !== 'collection') {
                        continue;
                    }
                    if ($program = $sub->collectionProgram()) {
                        $fromSubpages = ($fromSubpages ?? new Pages([]))->merge($program);
                    }
                }
            }

            if ($categories === [] && $presetFacets === []) {
                return $fromSubpages?->sortBy(fn ($item) => $item->timestamp() ?? PHP_INT_MAX, 'asc');
            }

            // Nur Vorfilter gesetzt -> Programm ohne Kategorie-Einschränkung,
            // dann auf die Facetten verengt. Die deutschen Vorfilterwerte gegen
            // die DEFAULT-Sprach-Facetten der Filme/Termine abgleichen (s.
            // filterByFacets()), sonst fiele auf /en jedes Ergebnis weg.
            $own = Kinemathek\Kinemathek::filterByFacets(
                Kinemathek\Kinemathek::program(['categories' => $categories ?: null]),
                $presetFacets,
                $lang
            );

            return $fromSubpages === null
                ? $own
                : $own->merge($fromSubpages)
                    ->sortBy(fn ($item) => $item->timestamp() ?? PHP_INT_MAX, 'asc');
        },

        /**
         * Stable, globally-unique UID for an ICS VEVENT — anchored on the page
         * UUID (falls back to id) so re-downloading an edited screening updates
         * the existing calendar entry instead of duplicating it.
         */
        'icsUid' => function (): string {
            $anchor = $this->uuid() ? $this->uuid()->id() : $this->id();
            $host   = parse_url(kirby()->url(), PHP_URL_HOST) ?: 'kinemathek-karlsruhe.de';
            return $anchor . '@' . $host;
        },

        /** Descriptive, date-stamped .ics download filename. */
        'icsFilename' => function (): string {
            // displayTitle() resolves a Showing's film title; plain $this->title()
            // would fall back to the (date-bearing) slug and double the stamp.
            $title = method_exists($this, 'displayTitle') ? $this->displayTitle() : $this->title()->value();
            $slug  = Str::slug($title);
            $date  = $this->icsStart();
            $stamp = $date ? $date->format('Y-m-d') : 'termin';
            return trim($slug . '-' . $stamp, '-') . '.ics';
        },

        /**
         * Start as a DateTime in the venue time zone, or null if no parseable
         * date. Reads the `date` field (blueprint uses time: true).
         */
        'icsStart' => function (): ?\DateTime {
            $raw = $this->date()->value();
            if (empty($raw) === true) {
                return null;
            }
            try {
                return new \DateTime($raw, new \DateTimeZone(
                    (string) (option('kinemathek.ics.timezone') ?? 'Europe/Berlin')
                ));
            } catch (\Throwable $e) {
                return null;
            }
        },
    ],
]);
