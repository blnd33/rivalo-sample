<?php

namespace App\Filament\Resources\Teams\Pages;

use App\Filament\Concerns\HandlesDomainRules;
use App\Filament\Resources\Teams\TeamResource;
use App\Models\Team;
use App\Models\User;
use App\Services\TeamService;
use App\Support\Audit;
use App\Support\ImageSanitizer;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ViewTeam extends ViewRecord
{
    use HandlesDomainRules;

    protected static string $resource = TeamResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Real teams own their logo (the captain changes it in the app). Staff can replace
            // only sample teams' logos, and remove any logo for moderation (audited).
            Action::make('changeLogo')
                ->label(__('Change logo'))
                ->icon(Heroicon::OutlinedPhoto)
                ->color('gray')
                ->visible(fn (Team $record) => $record->is_sample_data && auth()->user()->can('moderate', $record))
                ->schema([
                    FileUpload::make('logo')->label(__('Logo'))->image()->avatar()->disk('public')->directory('team-logos')->maxSize(4096)->required()
                        ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file) => ImageSanitizer::store($file, 'team-logos', 512)),
                ])
                ->action(function (Team $record, array $data) {
                    $old = $record->logo_path;
                    $record->forceFill(['logo_path' => $data['logo']])->save();
                    if ($old && $old !== $data['logo']) {
                        Storage::disk('public')->delete($old);
                    }
                    Audit::record('team.logo_changed', $record, ['logo_path' => $old], ['logo_path' => $data['logo']]);
                    Notification::make()->success()->title(__('Logo updated'))->send();
                }),
            Action::make('removeLogo')
                ->label(__('Remove logo'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->visible(fn (Team $record) => filled($record->logo_path) && auth()->user()->can('moderate', $record))
                ->requiresConfirmation()
                ->schema([Textarea::make('reason')->required()->label(__('Reason (audited)'))])
                ->action(function (Team $record, array $data) {
                    $old = $record->logo_path;
                    Storage::disk('public')->delete($old);
                    $record->forceFill(['logo_path' => null])->save();
                    Audit::record('team.logo_removed', $record, ['logo_path' => $old], ['logo_path' => null], $data['reason']);
                    Notification::make()->success()->title(__('Logo removed'))->send();
                }),
            Action::make('forceCaptain')
                ->label(__('Force captain transfer'))
                ->icon(Heroicon::OutlinedArrowsRightLeft)
                ->color('warning')
                ->visible(fn (Team $record) => $record->isActive() && auth()->user()->can('moderate', $record))
                ->modalDescription(__('Use only when the captain is unreachable or has left. The change and reason are audited.'))
                ->schema([
                    Select::make('user_id')
                        ->label(__('New captain'))
                        ->options(fn (Team $record) => $record->activeMemberships()->with('user')->get()
                            ->reject(fn ($m) => $m->user_id === $record->captain_id)
                            ->mapWithKeys(fn ($m) => [$m->user_id => $m->user->username]))
                        ->required(),
                    Textarea::make('reason')->required()->label(__('Reason (audited)')),
                ])
                ->action(function (Team $record, array $data) {
                    self::attempt(fn () => app(TeamService::class)->forceCaptainTransfer($record, auth()->user(), User::findOrFail($data['user_id']), $data['reason']));
                    Notification::make()->success()->title(__('Captain changed'))->send();
                    $this->refreshFormData([]);
                }),
            Action::make('disband')
                ->label(__('Disband team'))
                ->icon(Heroicon::OutlinedNoSymbol)
                ->color('danger')
                ->visible(fn (Team $record) => $record->isActive() && auth()->user()->can('moderate', $record))
                ->requiresConfirmation()
                ->schema([Textarea::make('reason')->required()->label(__('Reason (audited)'))])
                ->action(function (Team $record, array $data) {
                    self::attempt(fn () => app(TeamService::class)->disband($record, auth()->user(), $data['reason']));
                    Notification::make()->success()->title(__('Team disbanded'))->send();
                }),
        ];
    }
}
