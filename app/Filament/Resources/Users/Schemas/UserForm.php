<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\Acceso\Rol;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('La persona')
                ->schema([
                    TextInput::make('name')
                        ->label('Nombre y apellido')
                        ->required()
                        ->maxLength(120),

                    TextInput::make('email')
                        ->label('Correo')
                        ->email()
                        ->required()
                        ->unique(ignoreRecord: true),

                    TextInput::make('password')
                        ->label('Contraseña')
                        ->password()
                        ->revealable()
                        ->dehydrateStateUsing(fn (?string $state): ?string => filled($state)
                            ? Hash::make($state)
                            : null)
                        ->dehydrated(fn (?string $state): bool => filled($state))
                        ->required(fn (string $operation): bool => $operation === 'create')
                        ->helperText('Al editar, se deja vacío si no se cambia.'),
                ])
                ->columns(2),

            Section::make('Qué puede hacer')
                ->schema([
                    Select::make('rol_id')
                        ->label('Rol')
                        ->relationship('rol', 'nombre')
                        ->required()
                        ->helperText(fn (?int $state): string => $state !== null
                            && Rol::query()->whereKey($state)->value('es_administrador')
                            ? 'Este rol puede todo, incluidos los módulos que se agreguen.'
                            : 'Los permisos se editan en Roles y permisos.'),

                    Toggle::make('activo')
                        ->label('Puede entrar')
                        ->default(true)
                        ->helperText(
                            'Al darlo de baja deja de entrar pero conserva el rol, para que '.
                            'quede registrado qué podía hacer.',
                        ),
                ])
                ->columns(2),
        ]);
    }
}
