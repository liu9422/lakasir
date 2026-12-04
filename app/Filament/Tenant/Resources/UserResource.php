<?php

namespace App\Filament\Tenant\Resources;

use App\Constants\Role as RoleName;
use App\Features\Role;
use App\Filament\Tenant\Resources\UserResource\Pages;
use App\Models\Company;
use App\Models\Tenants\Role as RoleModel;
use App\Models\Tenants\User;
use App\Traits\HasTranslatableResource;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;

class UserResource extends Resource
{
    use HasTranslatableResource;

    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('name')
                    ->label(__('Name'))
                    ->required(),
                TextInput::make('email')
                    ->label(__('Email'))
                    ->unique(ignoreRecord: true)
                    ->email()
                    ->required(),
                TextInput::make('profile.phone')
                    ->label(__('Phone')),
                TextInput::make('profile.address')
                    ->label(__('Address')),
                TextInput::make('password')
                    ->translateLabel()
                    ->password()
                    ->revealable(filament()->arePasswordsRevealable())
                    ->dehydrateStateUsing(fn ($state): string => Hash::make($state))
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->rules('confirmed'),
                TextInput::make('password_confirmation')
                    ->password()
                    ->revealable(filament()->arePasswordsRevealable())
                    ->label(__('Confirm New Password')),
                Select::make('roles')
                    ->label(__('Roles'))
                    ->default(fn (): ?int => RoleModel::query()
                        ->where('name', RoleName::admin)
                        ->where('company_id', Company::currentId())
                        ->value('id'))
                    ->visible(hasFeatureAndPermission(Role::class))
                    ->relationship('roles', 'name')
                    ->saveRelationshipsUsing(fn (User $record, $state) => $record->syncRoles(
                        array_map('intval', array_filter((array) $state)),
                    )),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->query(function () {
                $companyId = Company::currentId();

                return User::query()
                    ->whereHas('companies', fn ($q) => $q->whereKey($companyId))
                    ->whereNot('id', auth()->id());
            })
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->translateLabel()
                    ->searchable(),
                TextColumn::make('email')
                    ->translateLabel()
                    ->searchable(),
                TextColumn::make('profile.phone')
                    ->searchable()
                    ->label(__('Phone')),
                TextColumn::make('profile.address')
                    ->label(__('Address')),
                TextColumn::make('roles.0.name')
                    ->visible(hasFeatureAndPermission(Role::class))
                    ->label(__('Role')),
                Tables\Columns\IconColumn::make('owner_in_shop')
                    ->label(__('Owner'))
                    ->boolean()
                    ->getStateUsing(fn (User $record): bool => $record->isOwner()),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\RestoreAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
