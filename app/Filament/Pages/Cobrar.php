<?php

namespace App\Filament\Pages;

use App\Dominio\Acceso\Permiso;
use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Tesoreria\Acciones\RegistrarCobro;
use App\Dominio\Tesoreria\Excepciones\CobroInvalido;
use App\Dominio\Tesoreria\Imputacion;
use App\Dominio\Tesoreria\MedioDePago;
use App\Dominio\Tesoreria\PagoRecibido;
use App\Models\Terceros\Tercero;
use App\Models\Tesoreria\CuentaTesoreria;
use App\Models\Ventas\Comprobante;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * La pantalla para registrar un cobro.
 *
 * Al elegir el cliente trae lo que debe, con el saldo de cada comprobante
 * ya puesto: la cuenta de cuánto falta no la tiene que hacer quien cobra.
 */
class Cobrar extends Page
{
    protected string $view = 'filament.pages.cobrar';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyDollar;

    protected static string|UnitEnum|null $navigationGroup = 'Tesorería';

    protected static ?string $navigationLabel = 'Cobrar';

    protected static ?int $navigationSort = 1;

    /** @var array<string, mixed> */
    public array $data = [];

    public static function canAccess(): bool
    {
        return Auth::user()?->puede(Permiso::TesoreriaCobrar) ?? false;
    }

    public function getTitle(): string
    {
        return 'Cobrar';
    }

    public function mount(): void
    {
        $this->form->fill([
            'fecha' => CarbonImmutable::today()->toDateString(),
            'pagos' => [],
            'imputaciones' => [],
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('De quién')
                    ->columns(2)
                    ->schema([
                        Select::make('tercero_id')
                            ->label('Cliente')
                            ->options(fn (): array => Tercero::query()
                                ->where('activo', true)
                                ->orderBy('razon_social')
                                ->pluck('razon_social', 'id')
                                ->all())
                            ->searchable()
                            ->required()
                            ->live()
                            // Traer lo que debe al elegirlo: la cuenta de
                            // cuánto falta no la tiene que hacer quien cobra.
                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                $set('imputaciones', $this->deudaDe($state));
                            }),

                        DatePicker::make('fecha')
                            ->label('Fecha')
                            ->displayFormat('d/m/Y')
                            ->required(),
                    ]),

                Section::make('Qué se paga')
                    ->description('Lo que no se impute queda como anticipo del cliente.')
                    ->schema([
                        Repeater::make('imputaciones')
                            ->hiddenLabel()
                            ->addable(false)
                            ->columns(12)
                            ->live()
                            ->schema([
                                TextInput::make('etiqueta')
                                    ->label('Comprobante')
                                    ->columnSpan(5)
                                    ->disabled()
                                    ->dehydrated(false),

                                TextInput::make('saldo')
                                    ->label('Debe')
                                    ->columnSpan(3)
                                    ->disabled()
                                    ->dehydrated(false),

                                TextInput::make('importe')
                                    ->label('Se le aplica')
                                    ->columnSpan(4)
                                    ->required()
                                    ->live(onBlur: true),

                                TextInput::make('comprobante_id')->hidden(),
                            ]),
                    ]),

                Section::make('Con qué')
                    ->schema([
                        Repeater::make('pagos')
                            ->hiddenLabel()
                            ->addActionLabel('Agregar una forma de pago')
                            ->columns(12)
                            ->live()
                            ->schema([
                                Select::make('cuenta_tesoreria_id')
                                    ->label('Entra a')
                                    ->columnSpan(4)
                                    ->options(fn (): array => CuentaTesoreria::query()
                                        ->where('activa', true)
                                        ->orderBy('codigo')
                                        ->get()
                                        ->mapWithKeys(fn (CuentaTesoreria $c): array => [$c->id => $c->escrito()])
                                        ->all())
                                    ->required(),

                                Select::make('medio')
                                    ->label('Medio')
                                    ->columnSpan(3)
                                    ->options(collect(MedioDePago::cases())
                                        ->mapWithKeys(fn (MedioDePago $m): array => [$m->value => $m->etiqueta()])
                                        ->all())
                                    ->default(MedioDePago::Transferencia->value)
                                    ->required()
                                    ->live(),

                                TextInput::make('importe')
                                    ->label('Importe')
                                    ->columnSpan(3)
                                    ->required(),

                                TextInput::make('referencia')
                                    ->label('N° / referencia')
                                    ->columnSpan(2)
                                    // Sin esto no se lo encuentra después en
                                    // el extracto ni en la chequera.
                                    ->required(fn (Get $get): bool => MedioDePago::tryFrom($get('medio') ?? '')?->necesitaReferencia() ?? false),
                            ]),
                    ]),

                Section::make('Observaciones')
                    ->collapsed()
                    ->schema([Textarea::make('observaciones')->label('')->rows(2)]),
            ]);
    }

    public function recibido(): Monto
    {
        return $this->sumar($this->data['pagos'] ?? []);
    }

    public function imputado(): Monto
    {
        return $this->sumar($this->data['imputaciones'] ?? []);
    }

    /**
     * Lo que entra y no se aplica a ninguna deuda.
     */
    public function anticipo(): Monto
    {
        $sobra = $this->recibido()->menos($this->imputado());

        return $sobra->esPositivo() ? $sobra : Monto::cero(Moneda::Ars);
    }

    public function sePuedeCobrar(): bool
    {
        return ($this->data['tercero_id'] ?? null) !== null
            && $this->recibido()->esPositivo();
    }

    public function cobrarAction(): Action
    {
        return Action::make('cobrar')
            ->label('Registrar el cobro')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->requiresConfirmation()
            ->modalHeading('Registrar el cobro')
            ->modalDescription(function (): string {
                $texto = 'Entran '.$this->recibido()->conMoneda().
                    ', de los cuales '.$this->imputado()->escrito().' cancelan deuda.';

                return $this->anticipo()->esCero()
                    ? $texto
                    : $texto.' Los '.$this->anticipo()->escrito().
                        ' restantes quedan como anticipo del cliente.';
            })
            ->modalSubmitActionLabel('Registrar')
            ->action(function (): void {
                $this->cobrar();
            });
    }

    private function cobrar(): void
    {
        $datos = $this->form->getState();

        try {
            $cobro = app(RegistrarCobro::class)->handle(
                cliente: Tercero::query()->findOrFail($datos['tercero_id']),
                fecha: CarbonImmutable::parse($datos['fecha']),
                pagos: $this->pagosArmados(),
                imputaciones: $this->imputacionesArmadas(),
                registradoPor: Auth::id(),
                observaciones: $datos['observaciones'] ?? null,
            );
        } catch (CobroInvalido $e) {
            Notification::make()
                ->danger()
                ->title('No se registró')
                ->body($e->getMessage())
                ->persistent()
                ->send();

            return;
        }

        Notification::make()
            ->success()
            ->title('Registrado: '.$cobro->escrito())
            ->body($cobro->recibidoMonto()->conMoneda())
            ->send();

        $this->redirect(route('filament.admin.resources.cobros.view', $cobro), navigate: true);
    }

    /**
     * @return list<PagoRecibido>
     */
    private function pagosArmados(): array
    {
        $armados = [];

        foreach ($this->data['pagos'] ?? [] as $fila) {
            $importe = $this->comoMonto($fila['importe'] ?? null);
            $cuenta = isset($fila['cuenta_tesoreria_id'])
                ? CuentaTesoreria::query()->find($fila['cuenta_tesoreria_id'])
                : null;

            if ($importe === null || $cuenta === null) {
                continue;
            }

            $armados[] = PagoRecibido::de(
                cuenta: $cuenta,
                importe: $importe,
                medio: MedioDePago::from($fila['medio'] ?? MedioDePago::Transferencia->value),
                referencia: $fila['referencia'] ?? null,
            );
        }

        return $armados;
    }

    /**
     * @return list<Imputacion>
     */
    private function imputacionesArmadas(): array
    {
        $armadas = [];

        foreach ($this->data['imputaciones'] ?? [] as $fila) {
            $importe = $this->comoMonto($fila['importe'] ?? null);
            $comprobante = isset($fila['comprobante_id'])
                ? Comprobante::query()->find($fila['comprobante_id'])
                : null;

            // Un renglón en cero no es una imputación: el cliente eligió no
            // pagar ese comprobante.
            if ($importe === null || $comprobante === null || ! $importe->esPositivo()) {
                continue;
            }

            $armadas[] = Imputacion::de($comprobante, $importe);
        }

        return $armadas;
    }

    /**
     * Lo que el cliente debe, comprobante por comprobante.
     *
     * @return list<array<string, mixed>>
     */
    private function deudaDe(?string $terceroId): array
    {
        if ($terceroId === null) {
            return [];
        }

        $filas = [];

        $comprobantes = Comprobante::query()
            ->where('tercero_id', $terceroId)
            ->with(['imputaciones', 'puntoVenta'])
            ->orderBy('fecha')
            ->get();

        foreach ($comprobantes as $comprobante) {
            $saldo = $comprobante->saldo();

            if (! $saldo->esPositivo()) {
                continue;
            }

            $filas[] = [
                'comprobante_id' => (string) $comprobante->id,
                'etiqueta' => $comprobante->escrito().' · '.$comprobante->fecha->format('d/m/Y'),
                'saldo' => $saldo->escrito(),
                'importe' => $saldo->escrito(),
            ];
        }

        return $filas;
    }

    /**
     * @param  array<int, array<string, mixed>>  $filas
     */
    private function sumar(array $filas): Monto
    {
        $suma = Monto::cero(Moneda::Ars);

        foreach ($filas as $fila) {
            $importe = $this->comoMonto($fila['importe'] ?? null);

            if ($importe !== null && $importe->esPositivo()) {
                $suma = $suma->mas($importe);
            }
        }

        return $suma;
    }

    /**
     * Lee un importe escrito a la argentina: «121.000,00».
     */
    private function comoMonto(?string $escrito): ?Monto
    {
        $escrito = trim((string) $escrito);

        if ($escrito === '') {
            return null;
        }

        $normalizado = str_replace(',', '.', str_replace('.', '', $escrito));

        if (preg_match('/^-?\d+(\.\d{1,2})?$/', $normalizado) !== 1) {
            return null;
        }

        return Monto::de($normalizado, Moneda::Ars);
    }
}
