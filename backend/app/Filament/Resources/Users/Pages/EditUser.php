<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\UserStatus;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Services\AccountService;
use App\Support\Audit;
use App\Support\ImageSanitizer;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    /** @var array<string, mixed> */
    private array $before = [];

    protected function beforeSave(): void
    {
        $this->before = [
            'status' => $this->record->status->value,
            'roles' => $this->record->getRoleNames()->sort()->values()->all(),
        ];
    }

    protected function afterSave(): void
    {
        $user = $this->record->fresh();
        $after = [
            'status' => $user->status->value,
            'roles' => $user->getRoleNames()->sort()->values()->all(),
        ];

        if ($after['status'] === UserStatus::Suspended->value && $this->before['status'] !== UserStatus::Suspended->value) {
            $user->tokens()->delete(); // End every app session immediately.
        }

        if ($after !== $this->before) {
            Audit::record('user.admin_updated', $user, $this->before, $after, $user->suspension_reason);
        }
    }

    /**
     * Players own their profile photo (they change it in the app). Staff can replace only sample
     * accounts' photos, and remove any photo for moderation (audited).
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('changePhoto')
                ->label(__('Change profile photo'))
                ->icon(Heroicon::OutlinedPhoto)
                ->color('gray')
                ->visible(fn (User $record) => $record->is_sample_data && auth()->user()->can('update', $record))
                ->schema([
                    FileUpload::make('photo')->label(__('Profile photo'))->image()->avatar()->disk('public')->directory('avatars')->maxSize(4096)->required()
                        ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file) => ImageSanitizer::store($file, 'avatars', AccountService::AVATAR_MAX_PX)),
                ])
                ->action(function (User $record, array $data) {
                    $old = $record->avatar_path;
                    $record->forceFill(['avatar_path' => $data['photo']])->save();
                    if ($old && $old !== $data['photo']) {
                        Storage::disk('public')->delete($old);
                    }
                    Audit::record('user.avatar_changed', $record, ['avatar_path' => $old], ['avatar_path' => $data['photo']]);
                    Notification::make()->success()->title(__('Profile photo updated'))->send();
                }),
            Action::make('removePhoto')
                ->label(__('Remove profile photo'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->visible(fn (User $record) => filled($record->avatar_path) && auth()->user()->can('update', $record))
                ->requiresConfirmation()
                ->schema([Textarea::make('reason')->required()->label(__('Reason (audited)'))])
                ->action(function (User $record, array $data) {
                    $old = $record->avatar_path;
                    app(AccountService::class)->removeAvatar($record);
                    Audit::record('user.avatar_removed', $record, ['avatar_path' => $old], ['avatar_path' => null], $data['reason']);
                    Notification::make()->success()->title(__('Profile photo removed'))->send();
                }),
        ];
    }
}
