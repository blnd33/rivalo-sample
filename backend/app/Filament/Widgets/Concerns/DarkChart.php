<?php

namespace App\Filament\Widgets\Concerns;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Shared look and helpers for the dashboard charts: RIVALO red for real records, grey for
 * seeded sample records (kept apart so sample data never reads as real adoption, as in
 * PlatformOverview), quiet grid lines for the dark theme, and week buckets computed in PHP
 * so the charts work the same on SQLite and MySQL.
 */
trait DarkChart
{
    protected const REAL = '#5B8FFF';

    protected const SAMPLE = 'rgba(142,142,147,0.55)';

    protected const WEEKS = 12;

    protected function getOptions(): array
    {
        return [
            'maintainAspectRatio' => false,
            'plugins' => [
                'legend' => ['labels' => ['color' => '#AEAEB2', 'usePointStyle' => true, 'boxWidth' => 8]],
            ],
            'scales' => [
                'x' => ['grid' => ['display' => false], 'ticks' => ['color' => '#8E8E93']],
                'y' => ['beginAtZero' => true, 'grid' => ['color' => 'rgba(255,255,255,0.07)'], 'border' => ['display' => false], 'ticks' => ['color' => '#8E8E93', 'precision' => 0]],
            ],
        ];
    }

    protected function getMaxHeight(): ?string
    {
        return '260px';
    }

    /** Mondays of the last WEEKS weeks, oldest first. @return list<CarbonImmutable> */
    protected function weeks(): array
    {
        $start = CarbonImmutable::now()->startOfWeek()->subWeeks(self::WEEKS - 1);

        return array_map(fn ($i) => $start->addWeeks($i), range(0, self::WEEKS - 1));
    }

    protected function firstWeek(): CarbonImmutable
    {
        return $this->weeks()[0];
    }

    /** @return list<string> */
    protected function weekLabels(): array
    {
        return array_map(fn (CarbonImmutable $w) => $w->format('j M'), $this->weeks());
    }

    /**
     * Sums values into week buckets.
     *
     * @param  Collection<int, array{at: \DateTimeInterface, value: int|float}>  $rows
     * @return list<int|float>
     */
    protected function perWeek(Collection $rows): array
    {
        $buckets = array_fill_keys(array_map(fn ($w) => $w->toDateString(), $this->weeks()), 0);
        foreach ($rows as $row) {
            $key = CarbonImmutable::instance($row['at'])->startOfWeek()->toDateString();
            if (array_key_exists($key, $buckets)) {
                $buckets[$key] += $row['value'];
            }
        }

        return array_values($buckets);
    }

    protected function dataset(string $label, array $data, bool $sample = false, string $type = 'bar'): array
    {
        $color = $sample ? self::SAMPLE : self::REAL;

        return [
            'label' => $label,
            'data' => $data,
            'backgroundColor' => $type === 'line' ? ($sample ? 'rgba(142,142,147,0.08)' : 'rgba(91,143,255,0.14)') : $color,
            'borderColor' => $color,
            'borderWidth' => $type === 'line' ? 2.5 : 0,
            'borderRadius' => $type === 'line' ? 0 : 6,
            'fill' => $type === 'line',
            'tension' => 0.35,
            'pointRadius' => $type === 'line' ? 3 : 0,
            'pointBackgroundColor' => $color,
        ] + ($sample && $type === 'line' ? ['borderDash' => [6, 4]] : []);
    }
}
