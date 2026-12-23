<?php

namespace App\Filament\Resources\Tournaments\Pages;

use App\Enums\TournamentStatus;
use App\Filament\Resources\Tournaments\TournamentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

/**
 * Tournaments by stage: drafts, open for registration, coming up, in progress and finished.
 * Counts cover only the tournaments the signed-in staff member may manage.
 */
class ListTournaments extends ListRecords
{
    protected static string $resource = TournamentResource::class;

    /** Tab key => statuses it shows. */
    public const TABS = [
        'draft' => [TournamentStatus::Draft],
        'open' => [TournamentStatus::RegistrationOpen],
        'upcoming' => [TournamentStatus::Published, TournamentStatus::RegistrationClosed, TournamentStatus::Postponed],
        'in_progress' => [TournamentStatus::InProgress],
        'finished' => [TournamentStatus::Completed, TournamentStatus::Cancelled],
    ];

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        $labels = [
            'draft' => __('Drafts'),
            'open' => __('Registration open'),
            'upcoming' => __('Coming up'),
            'in_progress' => __('In progress'),
            'finished' => __('Finished'),
        ];
        $counts = TournamentResource::getEloquentQuery()->toBase()
            ->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');

        $tabs = ['all' => Tab::make(__('All'))->badge((int) $counts->sum() ?: null)];
        foreach (self::TABS as $key => $statuses) {
            $values = array_map(fn (TournamentStatus $s) => $s->value, $statuses);
            $count = (int) collect($values)->sum(fn ($v) => $counts[$v] ?? 0);
            $tabs[$key] = Tab::make($labels[$key])
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', $values))
                ->badge($count ?: null)
                ->badgeColor($key === 'in_progress' ? 'primary' : 'gray');
        }

        return $tabs;
    }
}
