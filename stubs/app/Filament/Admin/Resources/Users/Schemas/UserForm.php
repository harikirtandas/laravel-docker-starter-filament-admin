<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\Users\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('app.users.sections.account'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label(__('app.users.fields.name'))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label(__('app.users.fields.email'))
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        // Al crear: por defecto se invita por email y la persona elige su
                        // contraseña. No se guarda (CreateUser lo usa y lo saca).
                        Toggle::make('send_invitation')
                            ->label(__('invitations.fields.send_invitation'))
                            ->helperText(__('invitations.fields.send_invitation_help'))
                            ->default(true)
                            ->live()
                            ->visibleOn('create')
                            ->columnSpanFull(),
                        TextInput::make('password')
                            ->label(__('app.users.fields.password'))
                            ->hidden(fn (string $operation, Get $get): bool => $operation === 'create' && (bool) $get('send_invitation'))
                            ->helperText(fn (string $operation): ?string => $operation === 'edit'
                                ? __('app.users.helpers.password_keep')
                                : null)
                            ->password()
                            ->revealable()
                            ->rule(Password::default())
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->dehydrateStateUsing(fn (string $state): string => Hash::make($state)),
                        Toggle::make('is_active')
                            ->label(__('app.users.fields.is_active'))
                            ->helperText(__('app.users.helpers.is_active'))
                            ->default(true)
                            ->inline(false),
                    ]),
                Section::make(__('app.users.sections.access'))
                    ->columns(2)
                    ->schema([
                        Select::make('roles')
                            ->label(__('app.users.fields.roles'))
                            ->relationship(
                                'roles',
                                'name',
                                // Solo un super_admin puede dar el rol super_admin.
                                fn (Builder $query): Builder => auth()->user()?->hasRole(config('filament-shield.super_admin.name'))
                                    ? $query
                                    : $query->where('name', '!=', config('filament-shield.super_admin.name')),
                            )
                            ->multiple()
                            ->preload()
                            ->searchable(),
                        Select::make('locale')
                            ->label(__('app.users.fields.locale'))
                            ->options(config('starter.locales'))
                            ->placeholder(__('app.users.helpers.locale_auto')),
                        Select::make('timezone')
                            ->label(__('app.users.fields.timezone'))
                            ->options(fn (): array => array_combine(
                                timezone_identifiers_list(),
                                timezone_identifiers_list(),
                            ))
                            ->searchable()
                            ->placeholder('UTC'),
                    ]),
            ]);
    }
}
