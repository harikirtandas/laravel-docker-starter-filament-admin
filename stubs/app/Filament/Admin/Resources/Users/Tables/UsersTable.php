<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\Users\Tables;

use App\Actions\Users\InviteUser;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class UsersTable
{
    /**
     * En celulares y tablets (el menú lateral ocupa ~300 px), solo nombre, roles,
     * activo e invitación; el resto, desde `xl`/`2xl`. Las acciones de fila van en
     * un menú "⋯" para no forzar scroll lateral.
     */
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
                    ->copyable()
                    ->visibleFrom('xl'),
                TextColumn::make('roles.name')
                    ->label(__('app.users.fields.roles'))
                    ->badge(),
                IconColumn::make('is_active')
                    ->label(__('app.users.fields.is_active'))
                    ->boolean(),
                TextColumn::make('invitation')
                    ->label(__('invitations.fields.invitation'))
                    ->state(fn (User $record): ?string => match (true) {
                        $record->hasPendingInvitation() => 'pending',
                        $record->invitation_accepted_at !== null => 'accepted',
                        default => null,
                    })
                    ->formatStateUsing(fn (string $state): string => __("invitations.status.{$state}"))
                    ->badge()
                    ->color(fn (string $state): string => $state === 'pending' ? 'warning' : 'success')
                    ->placeholder('—')
                    ->visibleFrom('xl'),
                IconColumn::make('has_mfa')
                    ->label(__('app.users.fields.mfa'))
                    ->state(fn (User $record): bool => self::hasMultiFactor($record))
                    ->boolean()
                    ->visibleFrom('2xl'),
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
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('resendInvitation')
                        ->label(__('invitations.actions.resend'))
                        ->icon('heroicon-o-envelope')
                        ->requiresConfirmation()
                        ->modalDescription(__('invitations.actions.resend_confirm'))
                        ->visible(fn (User $record): bool => $record->hasPendingInvitation())
                        ->authorize('update')
                        ->action(function (User $record): void {
                            app(InviteUser::class)->handle($record);

                            Notification::make()->title(__('invitations.actions.sent'))->success()->send();
                        }),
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
                ]),
            ]);
    }

    private static function hasMultiFactor(User $user): bool
    {
        return filled($user->getAppAuthenticationSecret()) || $user->hasEmailAuthentication();
    }
}
