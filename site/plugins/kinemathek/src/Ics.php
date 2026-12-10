<?php

namespace Kinemathek;

/**
 * RFC 5545 (iCalendar) generation helper.
 *
 * Centralises the fiddly bits — escaping, 75-octet line folding, local
 * DATE-TIME formatting and the Europe/Berlin VTIMEZONE — so the showing and
 * event templates stay trivial and the rules are identical for both.
 *
 * Verified rules (RFC 5545):
 *  - Content lines are delimited by CRLF.
 *  - Lines SHOULD NOT exceed 75 OCTETS (not characters); fold with
 *    CRLF + single SPACE, never splitting a multibyte UTF-8 sequence.
 *  - In TEXT values: backslash, semicolon and comma MUST be escaped; a line
 *    break becomes the literal two chars \n; a colon is NOT escaped.
 *  - Any TZID used MUST have a matching VTIMEZONE in the object.
 */
class Ics
{
    public const CRLF = "\r\n";

    /**
     * Set the calendar download headers (Content-Type + RFC 5987
     * Content-Disposition) on the response and return the body to echo. Shared
     * by the showing and event .ics representations so the header logic lives
     * in one place.
     */
    public static function respond(\Kirby\Cms\App $kirby, string $ics, string $filename): string
    {
        $kirby->response()->type('text/calendar'); // Kirby appends charset=UTF-8
        $kirby->response()->header(
            'Content-Disposition',
            'attachment; filename="' . $filename . '"; filename*=UTF-8\'\'' . rawurlencode($filename)
        );
        return $ics;
    }

    /** Escape a value for an iCalendar TEXT property (SUMMARY, DESCRIPTION …). */
    public static function escapeText(string $value): string
    {
        $value = str_replace('\\', '\\\\', $value); // backslash first
        $value = str_replace(';', '\\;', $value);
        $value = str_replace(',', '\\,', $value);
        return preg_replace("/\r\n|\r|\n/", '\\n', $value);
    }

    /**
     * Fold a single assembled content line to <= 75 octets, inserting
     * CRLF + SPACE at fold points. Octet-aware: never splits a multibyte
     * UTF-8 character across a fold.
     */
    public static function foldLine(string $line): string
    {
        if (strlen($line) <= 75) {
            return $line;
        }

        $out     = '';
        $current = '';
        $limit   = 75; // octets on the first line
        $len     = strlen($line);
        $i       = 0;

        while ($i < $len) {
            $byte = ord($line[$i]);
            if ($byte < 0x80)     { $charLen = 1; }
            elseif ($byte < 0xE0) { $charLen = 2; }
            elseif ($byte < 0xF0) { $charLen = 3; }
            else                  { $charLen = 4; }

            $char = substr($line, $i, $charLen);

            if (strlen($current) + $charLen > $limit) {
                $out    .= $current . self::CRLF . ' ';
                $current = '';
                $limit   = 74; // continuation lines start with one SPACE
            }

            $current .= $char;
            $i += $charLen;
        }

        return $out . $current;
    }

    /** Local DATE-TIME value (no Z); the property must carry ;TZID=…. */
    public static function localDateTime(\DateTime $dt): string
    {
        return $dt->format('Ymd\\THis');
    }

    /** UTC DATE-TIME value (with Z) — used for DTSTAMP. */
    public static function utcDateTime(\DateTime $dt): string
    {
        return (clone $dt)->setTimezone(new \DateTimeZone('UTC'))->format('Ymd\\THis\\Z');
    }

    /**
     * Static Europe/Berlin VTIMEZONE block (EU CET/CEST rules).
     *
     * @return string[] unfolded content lines
     */
    public static function berlinVtimezone(): array
    {
        return [
            'BEGIN:VTIMEZONE',
            'TZID:Europe/Berlin',
            'X-LIC-LOCATION:Europe/Berlin',
            'BEGIN:DAYLIGHT',
            'TZOFFSETFROM:+0100',
            'TZOFFSETTO:+0200',
            'TZNAME:CEST',
            'DTSTART:19700329T020000',
            'RRULE:FREQ=YEARLY;BYMONTH=3;BYDAY=-1SU',
            'END:DAYLIGHT',
            'BEGIN:STANDARD',
            'TZOFFSETFROM:+0200',
            'TZOFFSETTO:+0100',
            'TZNAME:CET',
            'DTSTART:19701025T030000',
            'RRULE:FREQ=YEARLY;BYMONTH=10;BYDAY=-1SU',
            'END:STANDARD',
            'END:VTIMEZONE',
        ];
    }

    /**
     * Everything one VEVENT needs, read from a Showing or Event page — shared
     * by the single .ics downloads and the subscribable /programm.ics, so a
     * calendar entry looks the same wherever it comes from. null when the page
     * has no usable date.
     *
     * Showing: SUMMARY = the film's title (own title as fallback), DTEND from
     * the film's runtime. Event: DTEND from endDate (multi-day), else default.
     * DESCRIPTION: room · Fassung · Gespräch, Sonderinfo, synopsis/text, then the ticket link
     * (or „Freier Eintritt").
     */
    public static function occurrence(\Kirby\Cms\Page $page): ?array
    {
        $start = $page->icsStart();
        if ($start === null) {
            return null;
        }

        $tzid       = (string) (option('kinemathek.ics.timezone') ?? 'Europe/Berlin');
        $defaultDur = max(1, (int) (option('kinemathek.ics.defaultDuration') ?? 120));
        $isEvent    = $page->intendedTemplate()->name() === 'event';
        $film       = $page->film(); // Showing → Film|null, Event → always null
        // First line: room · Fassung · Gespräch (LOCATION alone gets lost in
        // many calendar views) — the same notes as in the RSS feed.
        $parts      = [implode(' · ', Feed::hints($page))];

        if ($page->sonderinfo()->isNotEmpty()) {
            $parts[] = $page->sonderinfo()->value();
        }

        if ($isEvent === true) {
            $summary = $page->displayTitle();
            $end     = null;
            if ($page->endDate()->isNotEmpty()) {
                try {
                    $end = new \DateTime($page->endDate()->value(), new \DateTimeZone($tzid));
                } catch (\Throwable $e) {
                    $end = null;
                }
            }
            if ($end === null || $end <= $start) {
                $end = (clone $start)->modify('+' . $defaultDur . ' minutes');
            }
            if ($page->text()->isNotEmpty()) {
                $parts[] = $page->text()->value();
            }
        } else {
            $summary = ($film && $film->title()->isNotEmpty())
                ? $film->title()->value()
                : $page->displayTitle();
            $runtime = ($film && $film->runtime()->isNotEmpty())
                ? (int) $film->runtime()->value()
                : $defaultDur;
            $end = (clone $start)->modify('+' . max(1, $runtime) . ' minutes');
            if ($film && $film->synopsis()->isNotEmpty()) {
                $parts[] = $film->synopsis()->value();
            }
        }

        if ($page->freeAdmission()->toBool()) {
            $parts[] = t('kinemathek.free', 'Freier Eintritt');
        } elseif ($page->ticketUrl()->isNotEmpty()) {
            $parts[] = t('kinemathek.tickets', 'Tickets') . ': ' . $page->ticketUrl()->value();
        }

        $image = Feed::image($page); // poster (Showing) / event image, or null

        return [
            'image'       => $image ? ['url' => $image->url(), 'mime' => $image->mime()] : null,
            'uid'         => $page->icsUid(),
            'start'       => $start,
            'end'         => $end,
            'summary'     => $summary,
            'description' => implode("\n\n", $parts),
            'location'    => $page->venue()->isNotEmpty() ? $page->venue()->value() : 'Kinemathek Karlsruhe',
            'url'         => (string) $page->url(),
            'tzid'        => $tzid,
        ];
    }

    /**
     * The VEVENT content lines (unfolded) for one occurrence.
     *
     * @param array $data uid(string,req), start(DateTime,req), end(DateTime,req),
     *                    summary, description, location, url, tzid,
     *                    image (['url' => …, 'mime' => …] or null)
     * @return string[]
     */
    public static function vevent(array $data, \DateTime $now): array
    {
        $tzid = $data['tzid'] ?? 'Europe/Berlin';

        $lines   = [];
        $lines[] = 'BEGIN:VEVENT';
        $lines[] = 'UID:' . $data['uid'];
        $lines[] = 'DTSTAMP:' . self::utcDateTime($now);
        $lines[] = 'DTSTART;TZID=' . $tzid . ':' . self::localDateTime($data['start']);
        $lines[] = 'DTEND;TZID='   . $tzid . ':' . self::localDateTime($data['end']);

        if (!empty($data['summary'])) {
            $lines[] = 'SUMMARY:' . self::escapeText($data['summary']);
        }
        if (!empty($data['description'])) {
            $lines[] = 'DESCRIPTION:' . self::escapeText($data['description']);
        }
        if (!empty($data['location'])) {
            $lines[] = 'LOCATION:' . self::escapeText($data['location']);
        }
        if (!empty($data['url'])) {
            // URL is a URI value, not TEXT — do not escape commas/semicolons.
            $lines[] = 'URL:' . $data['url'];
        }
        if (!empty($data['image']['url'])) {
            // Poster/event image, twice: IMAGE (RFC 7986) for current clients,
            // ATTACH for apps that only read attachments (Appack's slider
            // showed a calendar icon without it). Both are first-party URLs.
            $fmt     = !empty($data['image']['mime']) ? ';FMTTYPE=' . $data['image']['mime'] : '';
            $lines[] = 'IMAGE;VALUE=URI;DISPLAY=BADGE' . $fmt . ':' . $data['image']['url'];
            $lines[] = 'ATTACH' . $fmt . ':' . $data['image']['url'];
        }

        $lines[] = 'END:VEVENT';
        return $lines;
    }

    /**
     * A complete VCALENDAR with any number of VEVENTs (all in Europe/Berlin).
     *
     * @param array[] $events  data arrays as for vevent() / occurrence()
     * @param array   $meta    prodid, name (X-WR-CALNAME — subscribed calendars
     *                         show it as the calendar's title), refresh (ISO
     *                         duration hint for subscribers, e.g. PT6H)
     */
    public static function calendar(array $events, array $meta = []): string
    {
        $now    = new \DateTime('now', new \DateTimeZone('UTC'));
        $prodid = $meta['prodid'] ?? '-//Kinemathek Karlsruhe//Website//DE';

        $lines   = [];
        $lines[] = 'BEGIN:VCALENDAR';
        $lines[] = 'VERSION:2.0';
        $lines[] = 'PRODID:' . self::escapeText($prodid);
        $lines[] = 'CALSCALE:GREGORIAN';
        $lines[] = 'METHOD:PUBLISH';
        if (!empty($meta['name'])) {
            $lines[] = 'X-WR-CALNAME:' . self::escapeText($meta['name']);
            $lines[] = 'X-WR-TIMEZONE:Europe/Berlin';
        }
        if (!empty($meta['refresh'])) {
            $lines[] = 'REFRESH-INTERVAL;VALUE=DURATION:' . $meta['refresh'];
            $lines[] = 'X-PUBLISHED-TTL:' . $meta['refresh'];
        }

        foreach (self::berlinVtimezone() as $tzLine) {
            $lines[] = $tzLine;
        }
        foreach ($events as $data) {
            array_push($lines, ...self::vevent($data, $now));
        }

        $lines[] = 'END:VCALENDAR';

        $folded = array_map([self::class, 'foldLine'], $lines);
        return implode(self::CRLF, $folded) . self::CRLF;
    }

    /** A single-event VCALENDAR (the per-showing / per-event download). */
    public static function build(array $data): string
    {
        return self::calendar([$data], ['prodid' => $data['prodid'] ?? '-//Kinemathek Karlsruhe//Website//DE']);
    }
}
