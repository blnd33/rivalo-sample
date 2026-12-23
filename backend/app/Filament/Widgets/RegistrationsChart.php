<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\DarkChart;
use App\Models\Tournament;
use App\Models\TournamentEntry;
use Filament\Widgets\ChartWidget;

/** Tournament registrations per week (last 12 weeks), for the tournaments the viewer manages. */
class RegistrationsChart extends ChartWidget
{
    use DarkChart;

    protected static ?int $sort = 2;

    public function getHeading(): string
    {
        return __('Registrations per week');
    }

    public function getDescription(): ?string
    {
        return __('Every registration made, including ones later cancelled or waitlisted.');
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $rows = TournamentEntry::query()
            ->whereIn('tournament_id', Tournament::query()->manageableBy(auth()->user())->select('id'))
            ->where('tournament_entries.created_at', '>=', $this->firstWeek())
            ->join('tournaments', 'tournaments.id', '=', 'tournament_entries.tournament_id')
            ->get(['tournament_entries.created_at', 'tournaments.is_sample_data'])
            ->map(fn ($e) => ['at' => $e->created_at, 'value' => 1, 'sample' => (bool) $e->is_sample_data]);

        $datasets = [$this->dataset(__('Registrations'), $this->perWeek($rows->where('sample', false)), type: 'line')];
        if ($rows->where('sample', true)->isNotEmpty()) {
            $datasets[] = $this->dataset(__('Sample data'), $this->perWeek($rows->where('sample', true)), sample: true, type: 'line');
        }

        return ['datasets' => $datasets, 'labels' => $this->weekLabels()];
    }
}
