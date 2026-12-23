<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Display helpers for the player website: dates in the reader's language, countdowns and
 * tournament status labels. They only format data the API Resources already expose.
 */
final class SiteFormat
{
    /** Status → pill tone and icon. Status is always shown as words plus an icon, never color alone. */
    public const TOURNAMENT_STATUS = [
        'published' => ['tone' => 'info', 'icon' => 'calendar', 'label' => 'Published'],
        'registration_open' => ['tone' => 'success', 'icon' => 'check', 'label' => 'Registration open'],
        'registration_closed' => ['tone' => 'warning', 'icon' => 'lock', 'label' => 'Registration closed'],
        'in_progress' => ['tone' => 'accent', 'icon' => 'whistle', 'label' => 'In progress'],
        'completed' => ['tone' => 'neutral', 'icon' => 'flag', 'label' => 'Completed'],
        'postponed' => ['tone' => 'warning', 'icon' => 'clock', 'label' => 'Postponed'],
        'cancelled' => ['tone' => 'error', 'icon' => 'x', 'label' => 'Cancelled'],
    ];

    /** @return array{tone: string, icon: string, label: string} */
    public static function tournamentStatus(string $status): array
    {
        $s = self::TOURNAMENT_STATUS[$status] ?? ['tone' => 'neutral', 'icon' => 'info', 'label' => ucfirst(str_replace('_', ' ', $status))];
        $s['label'] = __($s['label']);

        return $s;
    }

    public static function parse(?string $iso, ?string $timezone = null): ?CarbonImmutable
    {
        if (! $iso) {
            return null;
        }
        $date = CarbonImmutable::parse($iso);

        return $timezone ? $date->setTimezone($timezone) : $date;
    }

    /**
     * "Sat 17 Oct · 20:00" in English and Arabic (month names translated); Kurmanji uses a
     * numeric date, like the app ("17.10.2026 · 20:00"), because date libraries have no Kurmanji.
     */
    public static function dateTime(?string $iso, ?string $timezone = null, bool $withTime = true): ?string
    {
        $date = self::parse($iso, $timezone);
        if (! $date) {
            return null;
        }
        $locale = app()->getLocale();
        if ($locale === 'kmr') {
            return $date->format($withTime ? 'd.m.Y · H:i' : 'd.m.Y');
        }
        $date = $date->locale($locale);
        $sameYear = $date->year === now($timezone)->year;
        $pattern = ($sameYear ? 'D j M' : 'j M Y').($withTime ? ' · H:i' : '');

        return $date->translatedFormat($pattern);
    }

    public static function date(?string $iso, ?string $timezone = null): ?string
    {
        return self::dateTime($iso, $timezone, withTime: false);
    }

    /** "October 2026" from "2026-10" (Kurmanji: "10.2026", see dateTime()). */
    public static function month(?string $yearMonth): ?string
    {
        if (! $yearMonth || ! preg_match('/^\d{4}-\d{2}$/', $yearMonth)) {
            return null;
        }
        $date = CarbonImmutable::createFromFormat('!Y-m', $yearMonth);
        $locale = app()->getLocale();

        return $locale === 'kmr' ? $date->format('m.Y') : $date->locale($locale)->translatedFormat('F Y');
    }

    /** Short duration until a moment: "3 d", "5 h", "20 min". */
    public static function until(CarbonImmutable $moment): string
    {
        $minutes = max(1, (int) ceil(now()->diffInMinutes($moment, absolute: true)));
        if ($minutes >= 60 * 24) {
            return __(':count d', ['count' => (int) floor($minutes / (60 * 24))]);
        }
        if ($minutes >= 60) {
            return __(':count h', ['count' => (int) floor($minutes / 60)]);
        }

        return __(':count min', ['count' => $minutes]);
    }

    /**
     * Countdown line for a tournament (TournamentResource array): "Closes in 5 h" while
     * registration is open, "Starts in 3 d" before the start or "Today".
     */
    public static function countdown(array $t): ?string
    {
        // In progress, completed, cancelled and postponed: the status pill already says it all.
        if (in_array($t['status'], ['in_progress', 'completed', 'cancelled', 'postponed'], true)) {
            return null;
        }
        $closes = self::parse($t['registration_closes_at'] ?? null);
        if (($t['registration_is_open'] ?? false) && $closes && $closes->isFuture()) {
            return __('Closes in :time', ['time' => self::until($closes)]);
        }
        $starts = self::parse($t['starts_at'] ?? null, $t['timezone'] ?? null);
        if (! $starts) {
            return null;
        }
        if ($starts->isToday()) {
            return __('Today');
        }
        if ($starts->isFuture()) {
            return __('Starts in :time', ['time' => self::until($starts)]);
        }

        return null;
    }

    /** "3 places left", "1 place left" or "Full". */
    /** A final place in words: Champion, Runner-up, Third place, else "Place 5". */
    public static function finish(int $place): string
    {
        return match ($place) {
            1 => __('Champion'),
            2 => __('Runner-up'),
            3 => __('Third place'),
            default => __('Place :place', ['place' => $place]),
        };
    }

    public static function placesLeft(int $count): string
    {
        return match (true) {
            $count <= 0 => __('Full'),
            $count === 1 => __('1 place left'),
            default => __(':count places left', ['count' => $count]),
        };
    }

    /** Tournament format, worded as in the app. */
    public static function format(string $format): string
    {
        return match ($format) {
            'single_elimination' => __('Single elimination'),
            'round_robin' => __('Round robin'),
            'groups_knockout' => __('Groups + knockout'),
            default => ucfirst(str_replace('_', ' ', $format)),
        };
    }

    /** Individual, pair or team entry. */
    public static function registrationType(string $type): string
    {
        return match ($type) {
            'individual' => __('Individual'),
            'pair' => __('Pair'),
            'team' => __('Team'),
            default => ucfirst($type),
        };
    }

    /** Prize certainty pill: estimated, finalized or guaranteed. @return array{tone: string, label: string} */
    public static function prizeLabel(string $label): array
    {
        return match ($label) {
            'guaranteed' => ['tone' => 'success', 'label' => __('Guaranteed')],
            'finalized' => ['tone' => 'info', 'label' => __('Finalized')],
            default => ['tone' => 'warning', 'label' => __('Estimated')],
        };
    }

    /** The player's own registration: reserved, or waitlisted with their position. @return array{tone: string, icon: string, label: string} */
    public static function entryStatus(string $status, ?int $waitlistPosition = null): array
    {
        return $status === 'reserved'
            ? ['tone' => 'success', 'icon' => 'check', 'label' => __('Reserved')]
            : ['tone' => 'warning', 'icon' => 'clock', 'label' => $waitlistPosition ? __('Waitlist #:position', ['position' => $waitlistPosition]) : __('Waitlisted')];
    }

    /** How a match ended, when it was not simply played. */
    public static function outcome(string $outcome): string
    {
        return match ($outcome) {
            'walkover' => __('Walkover'),
            'forfeit' => __('Forfeit'),
            'no_show' => __('No-show'),
            'disqualification' => __('Disqualification'),
            default => __('Played'),
        };
    }

    /**
     * Order status for the customer: label and pill tone.
     *
     * @return array{0: string, 1: string}
     */
    public static function orderStatus(string $status, string $fulfillment): array
    {
        return match ($status) {
            'placed' => [__('Placed'), 'info'],
            'confirmed' => [__('Confirmed'), 'info'],
            'ready' => [__('Ready for pickup'), 'accent'],
            'out_for_delivery' => [__('On its way'), 'accent'],
            'completed' => [$fulfillment === 'pickup' ? __('Picked up') : __('Delivered'), 'success'],
            'cancelled' => [__('Cancelled'), 'neutral'],
            default => [$status, 'neutral'],
        };
    }
}
