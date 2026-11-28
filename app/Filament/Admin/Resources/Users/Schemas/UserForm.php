<?php

namespace App\Filament\Admin\Resources\Users\Schemas;

use App\Enums\UserType;
use App\Models\User;
use Closure;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Spatie\Permission\Models\Role;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('phone')
                    ->tel()
                    ->default(null),
                TextInput::make('email')
                    ->label('Email address')
                    ->email()
                    ->default(null),
                DateTimePicker::make('phone_verified_at'),
                DateTimePicker::make('email_verified_at'),
                TextInput::make('password')
                    ->password()
                    ->default(null),
                Select::make('type')
                    ->options(UserType::class)
                    ->default('customer')
                    ->required(),
                TextInput::make('company_name')
                    ->default(null),
                TextInput::make('gstin')
                    ->default(null),
                Select::make('city_id')
                    ->relationship('city', 'name')
                    ->searchable()
                    ->preload()
                    ->default(null),
                TextInput::make('avatar_path')
                    ->default(null),
                Toggle::make('is_active')
                    ->required(),
                TextInput::make('reward_points')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('referral_code')
                    ->default(null),
                Select::make('referred_by_id')
                    ->relationship('referrer', 'name')
                    ->searchable()
                    ->preload(),
                Textarea::make('two_factor_secret')
                    ->default(null)
                    ->columnSpanFull(),
                Textarea::make('two_factor_recovery_codes')
                    ->default(null)
                    ->columnSpanFull(),
                DateTimePicker::make('two_factor_confirmed_at'),
                Select::make('roles')
                    ->label('Roles')
                    ->relationship('roles', 'name')
                    ->multiple()
                    ->preload()
                    ->searchable()
                    ->visible(fn (): bool => auth()->user()?->hasRole('super_admin') ?? false)
                    ->rules([
                        fn (?User $record): Closure => function (string $attribute, $value, Closure $fail) use ($record): void {
                            if (! $record?->hasRole('super_admin')) {
                                return;
                            }

                            $selected = array_map('intval', (array) $value);
                            $superAdminId = (int) Role::findByName('super_admin', 'web')->id;

                            if (! in_array($superAdminId, $selected, true) && User::role('super_admin')->count() <= 1) {
                                $fail('The last super admin must keep the super_admin role.');
                            }
                        },
                    ]),
            ]);
    }
}
