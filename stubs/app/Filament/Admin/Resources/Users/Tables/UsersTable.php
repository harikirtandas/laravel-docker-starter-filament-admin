<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\Users\Tables;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('app.users.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label(__('app.users.fields.email'))
                    ->searchable()
                    ->copyable(),
                TextColumn::make('roles.name')
                    ->label(__('app.users.fields.roles'))
                    ->badge(),
                IconColumn::make('is_active')
                    ->label(__('app.users.fields.is_active'))
                    ->boolean(),
                IconColumn::make('has_mfa')
                    ->label(__('app.users.fields.mfa'))
                    ->state(fn (User $record): bool => self::hasMultiFactor($record))
                    ->boolean(),
                TextColumn::make('locale')
                    ->label(__('app.users.fields.locale'))
                    ->formatStateUsing(fn (?string $state): string => config("starter.locales.{$state}", '—'))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label(__('app.users.fields.created_at'))
                    ->date()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
            ->filters([
                SelectFilter::make('roles')
                    ->label(__('app.users.fields.roles'))
                    ->relationship('roles', 'name')
                    ->multiple()
                    ->preload(),
                TernaryFilter::make('is_active')
                    ->label(__('app.users.fields.is_active')),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('resetMultiFactor')
                    ->label(__('app.users.actions.reset_mfa'))
                    ->icon('heroicon-o-key')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalDescription(__('app.users.actions.reset_mfa_confirm'))
                    ->visible(fn (User $record): bool => self::hasMultiFactor($record))
                    ->authorize('update')
                    ->action(function (User $record): void {
                        $record->saveAppAuthenticationSecret(null);
                        $record->saveAppAuthenticationRecoveryCodes(null);
                        $record->toggleEmailAuthentication(false);

                        activity()->performedOn($record)->event('mfa_reset')->log('mfa_reset');

                        Notification::make()
                            ->title(__('app.users.actions.reset_mfa_done'))
                            ->success()
                            ->send();
                    }),
            ]);
    }

    private static function hasMultiFactor(User $user): bool
    {
        return filled($user->getAppAuthenticationSecret()) || $user->hasEmailAuthentication();
    }
}
