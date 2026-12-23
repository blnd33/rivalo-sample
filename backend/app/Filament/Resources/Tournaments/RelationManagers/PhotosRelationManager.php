<?php

namespace App\Filament\Resources\Tournaments\RelationManagers;

use App\Filament\Concerns\HandlesDomainRules;
use App\Models\Tournament;
use App\Models\TournamentPhoto;
use App\Services\GalleryService;
use App\Support\ImageSanitizer;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/** The tournament's photo gallery, shown on its public page. */
class PhotosRelationManager extends RelationManager
{
    use HandlesDomainRules;

    protected static string $relationship = 'photos';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Photos');
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        $count = TournamentPhoto::where('tournament_id', $ownerRecord->getKey())->count();

        return $count ? (string) $count : null;
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()->can('view', $ownerRecord);
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        /** @var Tournament $tournament */
        $tournament = $this->getOwnerRecord();
        $canEdit = auth()->user()->can('update', $tournament);

        return $table
            ->reorderable($canEdit ? 'sort' : null)
            ->defaultSort('sort')
            ->emptyStateHeading(__('No photos yet'))
            ->emptyStateDescription(__('Add photos from the event. They appear on the tournament page for everyone to see and share.'))
            ->columns([
                ImageColumn::make('path')->disk('public')->label(__('Photo'))->imageHeight(64),
                $canEdit
                    ? TextInputColumn::make('caption')->label(__('Caption'))->rules(['nullable', 'max:160'])
                    : TextColumn::make('caption')->label(__('Caption')),
                TextColumn::make('uploadedBy.username')->label(__('Added by'))->toggleable(),
                TextColumn::make('created_at')->since()->label(__('Added')),
            ])
            ->headerActions([
                Action::make('addPhotos')
                    ->label(__('Add photos'))
                    ->icon(Heroicon::OutlinedPhoto)
                    ->visible($canEdit)
                    ->schema([
                        FileUpload::make('photos')->label(__('Photos'))->image()->multiple()->required()->maxFiles(30)
                            ->disk('public')->directory('tournament-photos')->maxSize(8192)
                            ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file) => ImageSanitizer::store($file, 'tournament-photos', 2000))
                            ->helperText(__('Up to 30 at a time. Use only photos you took or have permission to publish.')),
                        TextInput::make('caption')->label(__('Caption (optional, for all of them)'))->maxLength(160),
                    ])
                    ->action(function (array $data) use ($tournament) {
                        $count = self::attempt(fn () => app(GalleryService::class)->add($tournament, auth()->user(), (array) $data['photos'], $data['caption'] ?? null));
                        Notification::make()->success()->title(trans_choice(':count photo added|:count photos added', $count, ['count' => $count]))->send();
                    }),
            ])
            ->recordActions([
                Action::make('remove')
                    ->label(__('Remove'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->visible($canEdit)
                    ->requiresConfirmation()
                    ->action(function (TournamentPhoto $record) {
                        self::attempt(fn () => app(GalleryService::class)->remove($record, auth()->user()));
                        Notification::make()->success()->title(__('Photo removed'))->send();
                    }),
            ]);
    }
}
