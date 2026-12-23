<?php

namespace App\Support;

use App\Models\Tournament;
use Carbon\Carbon;

/**
 * A calendar file (RFC 5545) for one tournament, so players can add it to their phone's
 * calendar. Only public details: name, times, venue, city and the tournament's link. Times are
 * written in UTC, so every calendar shows them in the reader's own time zone. A tournament
 * without an end time is added as a point in time rather than with a guessed length.
 */
final class Ics
{
    public static function tournament(Tournament $t, string $url): string
    {
        $location = collect([$t->venue_name, $t->venue_address, $t->city])->filter()->unique()->join(', ');
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//RIVALO//Tournaments//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:tournament-'.$t->id.'@'.(parse_url(config('app.url'), PHP_URL_HOST) ?: 'rivalo'),
            'DTSTAMP:'.self::utc(now()),
            'DTSTART:'.self::utc($t->starts_at),
        ];
        if ($t->ends_at && $t->ends_at->greaterThan($t->starts_at)) {
            $lines[] = 'DTEND:'.self::utc($t->ends_at);
        }
        $lines[] = 'SUMMARY:'.self::text($t->name);
        if ($location !== '') {
            $lines[] = 'LOCATION:'.self::text($location);
        }
        $lines[] = 'DESCRIPTION:'.self::text(__('Check in with staff at the venue before check-in closes.')."\n".$url);
        $lines[] = 'URL:'.$url;
        // A reminder two hours before (the app and website send their own reminders too).
        array_push($lines, 'BEGIN:VALARM', 'ACTION:DISPLAY', 'DESCRIPTION:'.self::text($t->name), 'TRIGGER:-PT2H', 'END:VALARM');
        array_push($lines, 'END:VEVENT', 'END:VCALENDAR');

        return implode("\r\n", array_map(self::fold(...), $lines))."\r\n";
    }

    private static function utc(\DateTimeInterface $at): string
    {
        return Carbon::instance($at)->utc()->format('Ymd\THis\Z');
    }

    /** Escapes text values: backslash, semicolon, comma and new lines. */
    private static function text(string $value): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n"], ['\\\\', '\;', '\,', '\n', '\n'], $value);
    }

    /** Lines longer than 75 bytes continue on the next line after a space, without splitting a character. */
    private static function fold(string $line): string
    {
        $out = '';
        $current = '';
        foreach (mb_str_split($line) as $char) {
            if (strlen($current) + strlen($char) > 75) {
                $out .= $current."\r\n ";
                $current = '';
            }
            $current .= $char;
        }

        return $out.$current;
    }
}
