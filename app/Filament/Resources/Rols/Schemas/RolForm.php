<?php

namespace App\Filament\Resources\Rols\Schemas;

use App\Dominio\Acceso\Permiso;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class RolForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('El rol')
                ->schema([
                    TextInput::make('nombre')
                        ->label('Nombre')
                        ->required()
                        ->maxLength(60)
                        ->unique(ignoreRecord: true),

                    Textarea::make('descripcion')
                        ->label('Para qué es')
                        ->rows(2)
                        ->maxLength(300),

                    Toggle::make('es_administrador')
                        ->label('Puede todo')
                        ->helperText(
                            'Un rol de administración no necesita permisos: queda habilitado '.
                            'también para los módulos que se agreguen más adelante. '.
                            'Solo lo puede marcar un administrador.',
                        )
                        ->disabled(fn (): bool => ! Auth::user()?->esAdministrador())
                        ->live(),
                ])
                ->columns(1),

            Section::make('Permisos')
                ->description(
                    'Se habilita uno por uno lo que esta gente tenga que usar. '.
                    'Lo que no esté tildado no aparece en el menú ni se puede abrir '.
                    'escribiendo la dirección a mano.',
                )
                ->schema(self::porModulo())
                ->columns(2)
                ->visible(fn (callable $get): bool => ! $get('es_administrador')),
        ]);
    }

    /**
     * Una lista de tildes por módulo.
     *
     * Las cincuenta opciones sueltas no se leen; agrupadas por módulo se
     * revisa de un vistazo qué puede hacer alguien.
     *
     * @return list<CheckboxList>
     */
    private static function porModulo(): array
    {
        $listas = [];

        foreach (Permiso::porModulo() as $modulo => $permisos) {
            $opciones = [];

            foreach ($permisos as $permiso) {
                $opciones[$permiso->value] = $permiso->etiqueta();
            }

            $listas[] = CheckboxList::make('permisos_'.strtolower($modulo))
                ->label($modulo)
                ->options($opciones)
                ->bulkToggleable()
                ->columnSpan(1);
        }

        return $listas;
    }
}
