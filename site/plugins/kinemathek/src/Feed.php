<?php

namespace Kinemathek;

use Kirby\Cms\App;
use Kirby\Cms\File;
use Kirby\Cms\Page;
use Kirby\Cms\Pages;
use Kirby\Cms\Response;

/**
 * The two subscribable program feeds (for the Kinemathek app / Appack and
 * anyone else who wants them). Both are first-party, read-only, no cookies.
 *
 *   /programm.ics  (+ /en/programm.ics)  every upcoming Showing + Event as one
 *                                        calendar, with the ticket link
 *   /feed.xml      (+ /en/feed.xml)      RSS 2.0, one item per upcoming
 *                                        Showing/Event with its full text
 *
 * Both list exactly what the Spielplan lists: Kinemathek::program() — future
 * incl. today, soonest first.
 */
class Feed
{
    /** Sent as a hint to subscribers (ICS REFRESH-INTERVAL, RSS <ttl>). */
    public const REFRESH_MINUTES = 360;

    public static function ics(App $kirby): Response
    {
        $events = [];
        foreach (Kinemathek::program() as $item) {
            if (($data = Ics::occurrence($item)) !== null) {
                $events[] = $data;
            }
        }

        $body = Ics::calendar($events, [
            'name'    => 'Kinemathek Karlsruhe – ' . t('kinemathek.feed.program', 'Programm'),
            'refresh' => 'PT' . (self::REFRESH_MINUTES / 60) . 'H',
        ]);

        // No Content-Disposition: subscribers fetch it like a feed, not a download.
        return new Response($body, 'text/calendar');
    }

    public static function rss(App $kirby): Response
    {
        $site  = $kirby->site();
        $lang  = $kirby->language()?->code() ?? 'de';
        $home  = $site->homePage()?->url() ?? $site->url();
        $title = 'Kinemathek Karlsruhe – ' . t('kinemathek.feed.program', 'Programm');
        $self  = rtrim($kirby->language()?->url() ?? $site->url(), '/') . '/feed.xml';

        $x   = [];
        $x[] = '<?xml version="1.0" encoding="UTF-8"?>';
        $x[] = '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:content="http://purl.org/rss/1.0/modules/content/">';
        $x[] = '<channel>';
        $x[] = '<title>' . self::esc($title) . '</title>';
        $x[] = '<link>' . self::esc($home) . '</link>';
        $x[] = '<atom:link href="' . self::esc($self) . '" rel="self" type="application/rss+xml"/>';
        $x[] = '<description>' . self::esc(t('kinemathek.feed.description', 'Das aktuelle Programm der Kinemathek Karlsruhe')) . '</description>';
        $x[] = '<language>' . self::esc($lang) . '</language>';
        $x[] = '<lastBuildDate>' . date(DATE_RSS) . '</lastBuildDate>';
        $x[] = '<ttl>' . self::REFRESH_MINUTES . '</ttl>';

        foreach (Kinemathek::program() as $item) {
            $x[] = self::item($item);
        }

        $x[] = '</channel>';
        $x[] = '</rss>';

        return new Response(implode("\n", $x) . "\n", 'application/rss+xml');
    }

    /** One <item>: title, date line + full text, image as enclosure. */
    protected static function item(Page $page): string
    {
        $isEvent = $page->intendedTemplate()->name() === 'event';
        $film    = $page->film();
        $when    = implode(' · ', [
            Kinemathek::localDate($page->timestamp(), 'long'),
            ...self::hints($page),
        ]);

        // Short plain-text summary (<description>) and the full HTML
        // (<content:encoded>) — readers/apps pick whichever they show.
        $html = ['<p><strong>' . esc($when) . '</strong></p>'];
        if ($page->sonderinfo()->isNotEmpty()) {
            $html[] = '<p>' . esc($page->sonderinfo()->value()) . '</p>';
        }
        $body = $isEvent ? $page->text() : $film?->synopsis();
        if ($body !== null && $body->isNotEmpty()) {
            $html[] = $body->kt()->value();
        }
        if ($page->freeAdmission()->toBool()) {
            $html[] = '<p>' . esc(t('kinemathek.free', 'Freier Eintritt')) . '</p>';
        } elseif ($page->ticketUrl()->isNotEmpty()) {
            $html[] = '<p><a href="' . self::esc($page->ticketUrl()->value()) . '">'
                    . esc(t('kinemathek.tickets', 'Tickets')) . '</a></p>';
        }

        $summary = $when;
        if ($body !== null && $body->isNotEmpty()) {
            $summary .= ' – ' . \Kirby\Toolkit\Str::excerpt($body->kt()->value(), 280);
        }

        // The date leads the title („Do. 10.12., 19:00 – Titel"), so an app
        // that shows only titles still says when.
        $title = Kinemathek::localDate($page->timestamp(), 'feed') . ' – '
            . ($isEvent || $film === null || $film->title()->isEmpty()
                ? $page->displayTitle()
                : $film->title()->value());

        // pubDate stays the screening/event date ON PURPOSE (decided 2026-12):
        // Kirby keeps no "went online" date, only modified() — and that would
        // shoot an entry to the top of the app on every typo fix in the Panel.
        $x   = [];
        $x[] = '<item>';
        $x[] = '<title>' . self::esc($title) . '</title>';
        $x[] = '<link>' . self::esc($page->url()) . '</link>';
        $x[] = '<guid isPermaLink="false">' . self::esc($page->icsUid()) . '</guid>';
        $x[] = '<pubDate>' . date(DATE_RSS, $page->timestamp()) . '</pubDate>';
        if (($series = $page->seriesLabel()) !== '') {
            $x[] = '<category>' . self::esc($series) . '</category>';
        }
        $x[] = '<description>' . self::esc($summary) . '</description>';
        $x[] = '<content:encoded><![CDATA[' . str_replace(']]>', ']]]]><![CDATA[>', implode("\n", $html)) . ']]></content:encoded>';
        if (($image = self::image($page)) !== null) {
            $x[] = '<enclosure url="' . self::esc($image->url()) . '" length="' . $image->size() . '" type="' . self::esc($image->mime()) . '"/>';
        }
        $x[] = '</item>';

        return implode("\n", $x);
    }

    /**
     * The short notes of a date, in print order: room (Saal/Box/Foyer/
     * Unterwegs), Fassung (OmU …), Gespräch. Shared with the ICS description
     * (Ics::occurrence()) so both feeds say the same.
     *
     * @return string[]
     */
    public static function hints(Page $page): array
    {
        $hints = [$page->venueLabel()];
        if ($page->subtitles()->isNotEmpty()) {
            $hints[] = $page->subtitles()->commaList();
        }
        if ($page->hasDiscussion()->toBool()) {
            $hints[] = rtrim($page->intendedTemplate()->name() === 'event'
                ? t('kinemathek.event.discussion', 'Mit Gespräch.')
                : t('kinemathek.showing.discussion', 'Mit Filmgespräch.'), '.');
        }
        return $hints;
    }

    /**
     * Poster (Showing) or event image. File refs are translate:false — read
     * them from the DEFAULT language, an empty EN copy would hide them on /en.
     */
    protected static function image(Page $page): ?File
    {
        $default = kirby()->defaultLanguage()?->code();
        $owner   = $page->intendedTemplate()->name() === 'event' ? $page : $page->film();
        $field   = $owner === $page ? 'image' : 'poster';
        return $owner?->content($default)->get($field)->toFile();
    }

    protected static function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
