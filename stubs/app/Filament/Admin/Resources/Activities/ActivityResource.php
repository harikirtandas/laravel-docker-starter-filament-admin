<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\Activities;

use App\Filament\Admin\Resources\Activities\Pages\ListActivities;
use App\Filament\Admin\Resources\Activities\Pages\ViewActivity;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Activity;

/**
 * Visor de auditoría (spatie/laravel-activitylog). Solo lectura: no hay
 * páginas ni acciones para crear, editar o borrar registros.
 */
class ActivityResource extends Resource
{
    protected static ?string $model = Activity::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 90;

    public static function getModelLabel(): string
    {
        return __('app.activity.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('app.activity.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('app.navigation.access');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    /**
     * @return Builder<Model>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['causer', 'subject']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label(__('app.activity.fields.created_at'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('log_name')
                    ->label(__('app.activity.fields.log_name'))
                    ->badge(),
                TextColumn::make('event')
                    ->label(__('app.activity.fields.event'))
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'created', 'login' => 'success',
                        'updated' => 'info',
                        'deleted', 'failed', 'mfa_reset' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('subject_type')
                    ->label(__('app.activity.fields.subject'))
                    ->formatStateUsing(fn (Activity $record): string => self::describeSubject($record)),
                TextColumn::make('causer.name')
                    ->label(__('app.activity.fields.causer'))
                    ->placeholder(__('app.activity.system'))
                    ->searchable(),
            ])
            ->filters([
                SelectFilter::make('log_name')
                    ->label(__('app.activity.fields.log_name'))
                    ->options(fn (): array => Activity::query()->distinct()->pluck('log_name', 'log_name')->filter()->all()),
                SelectFilter::make('event')
                    ->label(__('app.activity.fields.event'))
                    ->options(fn (): array => Activity::query()->distinct()->pluck('event', 'event')->filter()->all()),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(3)
                    ->schema([
                        TextEntry::make('created_at')->label(__('app.activity.fields.created_at'))->dateTime(),
                        TextEntry::make('log_name')->label(__('app.activity.fields.log_name'))->badge(),
                        TextEntry::make('event')->label(__('app.activity.fields.event'))->badge(),
                        TextEntry::make('subject_type')
                            ->label(__('app.activity.fields.subject'))
                            ->formatStateUsing(fn (Activity $record): string => self::describeSubject($record)),
                        TextEntry::make('causer.name')
                            ->label(__('app.activity.fields.causer'))
                            ->placeholder(__('app.activity.system')),
                        TextEntry::make('description')->label(__('app.activity.fields.description')),
                    ]),
                Section::make(__('app.activity.fields.changes'))
                    ->columns(2)
                    ->schema([
                        KeyValueEntry::make('attribute_changes.old')
                            ->label(__('app.activity.fields.old'))
                            ->placeholder('—'),
                        KeyValueEntry::make('attribute_changes.attributes')
                            ->label(__('app.activity.fields.new'))
                            ->placeholder('—'),
                    ]),
                Section::make(__('app.activity.fields.properties'))
                    ->schema([
                        KeyValueEntry::make('properties')
                            ->hiddenLabel()
                            ->placeholder('—'),
                    ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListActivities::route('/'),
            'view' => ViewActivity::route('/{record}'),
        ];
    }

    private static function describeSubject(Activity $record): string
    {
        if ($record->subject_type === null) {
            return '—';
        }

        return class_basename($record->subject_type).' #'.$record->subject_id;
    }
}
