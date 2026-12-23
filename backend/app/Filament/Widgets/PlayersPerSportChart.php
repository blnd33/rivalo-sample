<?php

namespace App\Filament\Widgets;

use App\Enums\RegistrationStatus;
use App\Filament\Widgets\Concerns\DarkChart;
use App\Models\Sport;
use App\Models\Tournament;
use App\Models\TournamentEntryMember;
use Filament\Widgets\ChartWidget;

/**
 * Players per sport: different players on an active registration (reserved or waitlisted)
 * in each sport, in the tournaments the viewer manages. A player in two sports counts
 * in both.
 */
class PlayersPerSportChart extends ChartWidget
{
    use DarkChart;

    protected static ?int $sort = 3;

    public function getHeading(): string
    {
        return __('Players per sport');
    }

    public function getDescription(): ?string
    {
        return __('Different players registered in each sport.');
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $rows = TournamentEntryMember::query()
            ->where('tournament_entry_members.is_active', true)
            ->join('tournament_entries', 'tournament_entries.id', '=', 'tournament_entry_members.tournament_entry_id')
            ->join('tournaments', 'tournaments.id', '=', 'tournament_entry_members.tournament_id')
            ->whereIn('tournament_entries.registration_status', RegistrationStatus::activeValues())
            ->whereIn('tournaments.id', Tournament::query()->manageableBy(auth()->user())->select('id'))
            ->selectRaw('tournaments.sport_id as sport_id, tournaments.is_sample_data as sample, COUNT(DISTINCT tournament_entry_members.user_id) as players')
            ->groupBy('tournaments.sport_id', 'tournaments.is_sample_data')
            ->get();

        $sports = Sport::query()->active()->orderBy('sort_order')->get(['id', 'name', 'name_translations']);
        $count = fn ($sportId, bool $sample) => (int) $rows->first(fn ($r) => (int) $r->sport_id === $sportId && (bool) $r->sample === $sample)?->players;

        $datasets = [$this->dataset(__('Players'), $sports->map(fn ($s) => $count($s->id, false))->all())];
        if ($rows->contains(fn ($r) => (bool) $r->sample)) {
            $datasets[] = $this->dataset(__('Sample data'), $sports->map(fn ($s) => $count($s->id, true))->all(), sample: true);
        }

        return ['datasets' => $datasets, 'labels' => $sports->map->localizedName()->all()];
    }
}
