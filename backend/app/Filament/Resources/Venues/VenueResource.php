<?php

namespace App\Filament\Resources\Venues;

use App\Enums\AdminNavigationGroup;
use App\Filament\Resources\Venues\Pages\CreateVenue;
use App\Filament\Resources\Venues\Pages\EditVenue;
use App\Filament\Resources\Venues\Pages\ListVenues;
use App\Models\Venue;
use App\Support\ImageSanitizer;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use UnitEnum;

/** Venues with a public page: photos, map link, opening hours and upcoming tournaments. */
class VenueResource extends Resource
{
    protected static ?string $model = Venue::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Competition;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make(__('Venue'))->columnSpan(2)->columns(2)->schema([
                TextInput::make('name')->required()->maxLength(120),
                TextInput::make('slug')->maxLength(140)->alphaDash()->unique(ignoreRecord: true)
                    ->helperText(__('Part of the venue link. Leave empty to make one from the name.')),
                TextInput::make('city')->maxLength(80),
                TextInput::make('phone')->tel()->maxLength(40)->helperText(__('Shown on the venue page.')),
                TextInput::make('address')->maxLength(255)->columnSpanFull(),
                TextInput::make('map_url')->label(__('Map link'))->url()->maxLength(500)->columnSpanFull()
                    ->rule('starts_with:https://')
                    ->helperText(__('Paste the share link from Google Maps. Without one, the page searches the address.')),
                Textarea::make('opening_hours')->label(__('Opening hours'))->rows(4)->maxLength(500)
                    ->placeholder("Sat–Thu 16:00–24:00\nFri 14:00–02:00"),
                Textarea::make('description')->rows(4)->maxLength(2000),
            ]),
            Section::make(__('Photos'))->columnSpan(1)->schema([
                Toggle::make('is_active')->label(__('Show on the website'))->default(true),
                FileUpload::make('cover_path')->label(__('Cover photo'))->image()->disk('public')->directory('venues')
                    ->maxSize(6144)->imageAspectRatio('16:9')
                    ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file) => ImageSanitizer::store($file, 'venues', 1600)),
                FileUpload::make('photos')->label(__('More photos'))->image()->multiple()->reorderable()->maxFiles(12)
                    ->disk('public')->directory('venues')->maxSize(6144)
                    ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file) => ImageSanitizer::store($file, 'venues', 1600))
                    ->helperText(__('Up to 12. Use only photos you own or have permission to publish.')),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                ImageColumn::make('cover_path')->disk('public')->label(__('Photo'))->imageHeight(40),
                TextColumn::make('name')->searchable()->weight('semibold')
                    ->description(fn (Venue $record) => $record->is_sample_data ? __('Sample data') : $record->address),
                TextColumn::make('city')->searchable()->sortable(),
                TextColumn::make('tournaments_count')->counts('tournaments')->label(__('Tournaments'))->sortable()->alignEnd(),
                IconColumn::make('is_active')->boolean()->label(__('On website')),
            ])
            ->filters([TernaryFilter::make('is_active')->label(__('On website'))])
            ->recordActions([
                Action::make('open')->label(__('View page'))->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                    ->url(fn (Venue $record) => route('venues.show', $record), shouldOpenInNewTab: true)
                    ->visible(fn (Venue $record) => $record->is_active),
                EditAction::make(),
            ]);
    }

    public static function getModelLabel(): string
    {
        return __('Venue');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Venues');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVenues::route('/'),
            'create' => CreateVenue::route('/create'),
            'edit' => EditVenue::route('/{record}/edit'),
        ];
    }
}
