<?php

namespace App\Filament\Pages;

use App\Dominio\Acceso\Permiso;
use App\Dominio\Contabilidad\Acciones\CargarSaldosDeApertura as CargarLaApertura;
use App\Dominio\Contabilidad\Excepciones\AperturaInvalida;
use App\Dominio\Contabilidad\FormatoDecimal;
use App\Dominio\Contabilidad\LectorDeSaldos;
use App\Dominio\Contabilidad\LecturaDeSaldos;
use App\Models\Contabilidad\Ejercicio;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use UnitEnum;

/**
 * La pantalla para traer los saldos del sistema anterior.
 *
 * Muestra lo que entendió del archivo y cuánto falta para que cuadre, antes
 * de tocar la contabilidad: un balance de apertura mal cargado se arrastra a
 * todo el ejercicio y revertirlo es una maniobra, no un botón.
 */
class CargarSaldosDeApertura extends Page
{
    protected string $view = 'filament.pages.cargar-saldos-de-apertura';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static string|UnitEnum|null $navigationGroup = 'Contabilidad';

    protected static ?string $navigationLabel = 'Saldos de apertura';

    protected static ?int $navigationSort = 3;

    /** @var array<string, mixed> */
    public array $data = [];

    /**
     * Si ya se apretó «Revisar».
     *
     * Lo que se guarda entre pedidos es esto y no la lectura: Livewire solo
     * serializa tipos simples, y además una lectura guardada quedaría vieja
     * apenas alguien toca el texto. Se vuelve a leer cada vez.
     */
    public bool $revisado = false;

    public static function canAccess(): bool
    {
        return Auth::user()?->puede(Permiso::ContabilidadAsientosCrear) ?? false;
    }

    public function getTitle(): string
    {
        return 'Saldos de apertura';
    }

    public function mount(): void
    {
        $this->form->fill(['formato' => FormatoDecimal::Coma->value]);
    }

    /**
     * Lo que dice el archivo que está ahora en pantalla.
     *
     * Se calcula en el momento, así que no puede mostrar el resultado de un
     * texto que ya se cambió.
     */
    #[Computed]
    public function lectura(): ?LecturaDeSaldos
    {
        if (! $this->revisado) {
            return null;
        }

        $datos = $this->data;

        if (blank($datos['contenido'] ?? null)) {
            return null;
        }

        return (new LectorDeSaldos(FormatoDecimal::from($datos['formato'] ?? 'coma')))
            ->leer((string) $datos['contenido']);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('El archivo del sistema anterior')
                    ->description(
                        'Tres columnas separadas por punto y coma: código de cuenta, '.
                        'debe y haber. Con o sin encabezado. Las cuentas en cero se '.
                        'ignoran solas.',
                    )
                    ->schema([
                        Select::make('formato')
                            ->label('Cómo vienen escritos los importes')
                            ->options([
                                FormatoDecimal::Coma->value => FormatoDecimal::Coma->etiqueta(),
                                FormatoDecimal::Punto->value => FormatoDecimal::Punto->etiqueta(),
                            ])
                            ->required()
                            ->helperText(
                                'Esto no se adivina: «1.500,00» leído al revés da un peso '.
                                'con cincuenta en lugar de mil quinientos.',
                            ),

                        Textarea::make('contenido')
                            ->label('Pegá acá el contenido del archivo')
                            ->rows(14)
                            ->required()
                            ->placeholder("1.1.01.010;4200000,00;\n2.1.01.001;;5350000,00")
                            ->extraInputAttributes(['class' => 'font-mono text-sm']),
                    ])
                    ->columns(1),
            ]);
    }

    /**
     * Las dos acciones, como métodos con nombre.
     *
     * `cargar` recibe una función y no el nombre del método: pasándole el
     * nombre, Filament cablea el botón directo con wire:click y se saltea
     * todo el mecanismo del modal, así que una carga que no se puede
     * deshacer se ejecutaba de una sin preguntar nada. Pasó, y por eso
     * está acá.
     */
    public function revisarAction(): Action
    {
        return Action::make('revisar')
            ->label('Revisar el archivo')
            ->action('revisar');
    }

    public function cargarAction(): Action
    {
        return Action::make('cargar')
            ->label('Cargar los saldos')
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading('Cargar el balance de apertura')
            ->modalDescription(
                'Queda como el asiento número uno del ejercicio y no se puede editar '.
                'después: si está mal, hay que revertirlo con otro asiento.',
            )
            ->modalSubmitActionLabel('Cargar')
            ->action(function (): void {
                $this->cargar();
            });
    }

    /**
     * Si corresponde ofrecer la carga: recién cuando el archivo se revisó y
     * cuadra, así nadie puede apretarla sobre uno que todavía no se miró.
     */
    public function sePuedeCargar(): bool
    {
        return $this->lectura()?->cuadra() === true;
    }

    public function revisar(): void
    {
        $this->form->getState();
        $this->revisado = true;
        unset($this->lectura);

        $lectura = $this->lectura();

        if ($lectura === null) {
            return;
        }

        if ($lectura->errores !== []) {
            Notification::make()
                ->title('El archivo tiene problemas')
                ->body(count($lectura->errores).' renglones no se pudieron leer. No se cargó nada.')
                ->danger()
                ->send();

            return;
        }

        if (! $lectura->cuadra()) {
            Notification::make()
                ->title('El balance no cuadra')
                ->body('Faltan '.$lectura->diferencia()->escrito().' para que cierre.')
                ->warning()
                ->send();

            return;
        }

        Notification::make()
            ->title('El archivo está bien')
            ->body(count($lectura->saldos).' cuentas, y cuadra.')
            ->success()
            ->send();
    }

    public function cargar(): void
    {
        $ejercicio = Ejercicio::query()->where('estado', 'abierto')->orderBy('numero')->first();

        if ($ejercicio === null) {
            Notification::make()
                ->title('No hay ningún ejercicio abierto')
                ->body('Primero hay que abrir el ejercicio al que corresponden estos saldos.')
                ->danger()
                ->send();

            return;
        }

        $lectura = $this->lectura();

        if ($lectura === null || ! $lectura->cuadra()) {
            $this->revisar();

            return;
        }

        try {
            $asiento = app(CargarLaApertura::class)->handle(
                ejercicio: $ejercicio,
                saldos: $lectura->saldos,
                cargadoPor: Auth::id(),
            );
        } catch (AperturaInvalida $problema) {
            Notification::make()
                ->title('No se pudieron cargar los saldos')
                ->body($problema->getMessage())
                ->danger()
                ->persistent()
                ->send();

            return;
        }

        $this->revisado = false;
        unset($this->lectura);
        $this->form->fill(['formato' => FormatoDecimal::Coma->value]);

        Notification::make()
            ->title('Saldos cargados')
            ->body("Quedaron en el asiento número {$asiento->numero} del ejercicio ".
                "{$ejercicio->numero}.")
            ->success()
            ->persistent()
            ->send();
    }
}
