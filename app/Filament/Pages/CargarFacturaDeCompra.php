<?php

namespace App\Filament\Pages;

use App\Dominio\Acceso\Permiso;
use App\Dominio\Compras\Acciones\RegistrarFacturaDeCompra;
use App\Dominio\Compras\Excepciones\CompraInvalida;
use App\Dominio\Compras\Percepcion;
use App\Dominio\Compras\RenglonComprado;
use App\Dominio\Compras\TipoPercepcion;
use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Comun\Redondeo;
use App\Dominio\Fiscal\LetraComprobante;
use App\Dominio\Ventas\AlicuotaIva;
use App\Dominio\Ventas\TipoComprobante;
use App\Models\Contabilidad\PlanCuenta;
use App\Models\Inventario\Producto;
use App\Models\Terceros\Tercero;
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
 * La pantalla para cargar una factura de proveedor.
 *
 * El número lo pone el proveedor, así que acá se tipea. Por eso el control
 * que importa es que no se cargue dos veces la misma.
 */
class CargarFacturaDeCompra extends Page
{
    protected string $view = 'filament.pages.cargar-factura-de-compra';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static string|UnitEnum|null $navigationGroup = 'Compras';

    protected static ?string $navigationLabel = 'Cargar una factura';

    protected static ?int $navigationSort = 1;

    /** @var array<string, mixed> */
    public array $data = [];

    public static function canAccess(): bool
    {
        return Auth::user()?->puede(Permiso::ComprasRegistrar) ?? false;
    }

    public function getTitle(): string
    {
        return 'Cargar una factura de compra';
    }

    public function mount(): void
    {
        $this->form->fill([
            'tipo' => TipoComprobante::Factura->value,
            'letra' => LetraComprobante::A->value,
            'fecha' => CarbonImmutable::today()->toDateString(),
            'renglones' => [],
            'percepciones' => [],
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Qué comprobante es')
                    ->description('Tal como viene en el papel del proveedor.')
                    ->columns(6)
                    ->schema([
                        Select::make('tercero_id')
                            ->label('Proveedor')
                            ->columnSpan(2)
                            ->options(fn (): array => Tercero::query()
                                ->where('activo', true)
                                ->orderBy('razon_social')
                                ->pluck('razon_social', 'id')
                                ->all())
                            ->searchable()
                            ->required(),

                        Select::make('tipo')
                            ->label('Tipo')
                            ->options(collect(TipoComprobante::cases())
                                ->mapWithKeys(fn (TipoComprobante $t): array => [$t->value => $t->etiqueta()])
                                ->all())
                            ->required(),

                        Select::make('letra')
                            ->label('Letra')
                            ->options(collect(LetraComprobante::cases())
                                ->mapWithKeys(fn (LetraComprobante $l): array => [$l->value => $l->value])
                                ->all())
                            ->required(),

                        TextInput::make('punto_venta')
                            ->label('Punto de venta')
                            ->placeholder('0003')
                            ->maxLength(5)
                            ->required(),

                        TextInput::make('numero')
                            ->label('Número')
                            ->numeric()
                            ->required(),

                        DatePicker::make('fecha')
                            ->label('Fecha')
                            ->displayFormat('d/m/Y')
                            ->maxDate(CarbonImmutable::today())
                            ->required(),

                        DatePicker::make('vence_el')
                            ->label('Vence el')
                            ->displayFormat('d/m/Y'),

                        TextInput::make('cae')
                            ->label('CAE')
                            ->maxLength(20),
                    ]),

                Section::make('Detalle')
                    ->schema([
                        Repeater::make('renglones')
                            ->hiddenLabel()
                            ->addActionLabel('Agregar un renglón')
                            ->columns(12)
                            ->live()
                            ->schema([
                                Select::make('producto_id')
                                    ->label('Producto')
                                    ->columnSpan(4)
                                    ->options(fn (): array => Producto::query()
                                        ->where('activo', true)
                                        ->orderBy('nombre')
                                        ->get()
                                        ->mapWithKeys(fn (Producto $p): array => [
                                            $p->id => $p->codigo.' — '.$p->nombre,
                                        ])
                                        ->all())
                                    ->searchable()
                                    ->live()
                                    ->afterStateUpdated(function (?string $state, Set $set): void {
                                        $set('cuenta_id', null);
                                    })
                                    ->helperText('O elegí la cuenta, para un gasto.'),

                                Select::make('cuenta_id')
                                    ->label('Cuenta')
                                    ->columnSpan(4)
                                    // Solo donde tiene sentido imputar una
                                    // compra: gastos, costos, stock y bienes
                                    // de uso. Ofrecer el plan entero es
                                    // invitar a imputar una compra al
                                    // patrimonio neto.
                                    ->options(fn (): array => PlanCuenta::query()
                                        ->where('imputable', true)
                                        ->where(fn ($q) => $q
                                            ->where('codigo', 'like', '5.%')
                                            ->orWhere('codigo', 'like', '1.1.04%')
                                            ->orWhere('codigo', 'like', '1.2%'))
                                        ->orderBy('codigo')
                                        ->get()
                                        ->mapWithKeys(fn (PlanCuenta $c): array => [
                                            $c->id => $c->codigo.' — '.$c->nombre,
                                        ])
                                        ->all())
                                    ->searchable()
                                    ->visible(fn (Get $get): bool => ($get('producto_id') ?? null) === null)
                                    ->helperText('Dónde se imputa este gasto.'),

                                TextInput::make('cantidad')
                                    ->label('Cantidad')
                                    ->columnSpan(1)
                                    ->default('1')
                                    ->required()
                                    ->live(onBlur: true),

                                TextInput::make('precio')
                                    ->label('Precio')
                                    ->columnSpan(2)
                                    ->required()
                                    ->live(onBlur: true),

                                Select::make('alicuota')
                                    ->label('IVA')
                                    ->columnSpan(1)
                                    ->options(collect(AlicuotaIva::cases())
                                        ->mapWithKeys(fn (AlicuotaIva $a): array => [$a->value => $a->etiqueta()])
                                        ->all())
                                    ->default(AlicuotaIva::Veintiuno->value)
                                    ->required(),
                            ]),
                    ]),

                Section::make('Percepciones')
                    ->description('No son un gasto: son pagos a cuenta de impuestos propios, así que se descuentan después.')
                    ->collapsed()
                    ->schema([
                        Repeater::make('percepciones')
                            ->hiddenLabel()
                            ->addActionLabel('Agregar una percepción')
                            ->columns(2)
                            ->live()
                            ->schema([
                                Select::make('tipo')
                                    ->label('Tipo')
                                    ->options(collect(TipoPercepcion::cases())
                                        ->mapWithKeys(fn (TipoPercepcion $t): array => [$t->value => $t->etiqueta()])
                                        ->all())
                                    ->required(),

                                TextInput::make('importe')->label('Importe')->required()
                                    ->live(onBlur: true),
                            ]),
                    ]),

                Section::make('Observaciones')
                    ->collapsed()
                    ->schema([Textarea::make('observaciones')->label('')->rows(2)]),
            ]);
    }

    public function neto(): Monto
    {
        $neto = Monto::cero(Moneda::Ars);

        foreach ($this->renglonesArmados() as $renglon) {
            $neto = $neto->mas($renglon->neto());
        }

        return $neto;
    }

    public function iva(): Monto
    {
        $netoPorAlicuota = [];

        foreach ($this->renglonesArmados() as $renglon) {
            $codigo = $renglon->alicuota->value;
            $netoPorAlicuota[$codigo] = isset($netoPorAlicuota[$codigo])
                ? $netoPorAlicuota[$codigo]->mas($renglon->neto())
                : $renglon->neto();
        }

        $iva = Monto::cero(Moneda::Ars);

        foreach ($netoPorAlicuota as $codigo => $neto) {
            $iva = $iva->mas($neto->por(
                AlicuotaIva::from($codigo)->factor(),
                Redondeo::AlPar,
            ));
        }

        return $iva;
    }

    public function percepciones(): Monto
    {
        $suma = Monto::cero(Moneda::Ars);

        foreach ($this->percepcionesArmadas() as $percepcion) {
            $suma = $suma->mas($percepcion->importe);
        }

        return $suma;
    }

    public function total(): Monto
    {
        return $this->neto()->mas($this->iva())->mas($this->percepciones());
    }

    public function sePuedeCargar(): bool
    {
        return ($this->data['tercero_id'] ?? null) !== null
            && $this->renglonesArmados() !== [];
    }

    public function cargarAction(): Action
    {
        return Action::make('cargar')
            ->label('Cargar la factura')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->requiresConfirmation()
            ->modalHeading('Cargar la factura')
            ->modalDescription(fn (): string => 'Se registra por '.$this->total()->conMoneda().
                ' y se arma su asiento. Si ya estaba cargada, se avisa y no se duplica.')
            ->modalSubmitActionLabel('Cargar')
            ->action(function (): void {
                $this->cargar();
            });
    }

    private function cargar(): void
    {
        $datos = $this->form->getState();

        try {
            $factura = app(RegistrarFacturaDeCompra::class)->handle(
                tipo: TipoComprobante::from($datos['tipo']),
                proveedor: Tercero::query()->findOrFail($datos['tercero_id']),
                letra: LetraComprobante::from($datos['letra']),
                puntoVenta: str_pad((string) $datos['punto_venta'], 4, '0', STR_PAD_LEFT),
                numero: (int) $datos['numero'],
                fecha: CarbonImmutable::parse($datos['fecha']),
                renglones: $this->renglonesArmados(),
                percepciones: $this->percepcionesArmadas(),
                venceEl: isset($datos['vence_el']) && $datos['vence_el'] !== null
                    ? CarbonImmutable::parse($datos['vence_el'])
                    : null,
                cae: $datos['cae'] ?? null,
                registradoPor: Auth::id(),
                observaciones: $datos['observaciones'] ?? null,
            );
        } catch (CompraInvalida $e) {
            Notification::make()
                ->danger()
                ->title('No se cargó')
                ->body($e->getMessage())
                ->persistent()
                ->send();

            return;
        }

        Notification::make()
            ->success()
            ->title('Cargada: '.$factura->escrito())
            ->body($factura->totalMonto()->conMoneda())
            ->send();

        $this->redirect(
            route('filament.admin.resources.facturas-compra.view', $factura),
            navigate: true,
        );
    }

    /**
     * @return list<RenglonComprado>
     */
    private function renglonesArmados(): array
    {
        $armados = [];

        foreach ($this->data['renglones'] ?? [] as $fila) {
            $precio = $this->comoMonto($fila['precio'] ?? null);

            if ($precio === null) {
                continue;
            }

            $producto = isset($fila['producto_id']) && $fila['producto_id'] !== null
                ? Producto::query()->find($fila['producto_id'])
                : null;

            $cuenta = isset($fila['cuenta_id']) && $fila['cuenta_id'] !== null
                ? PlanCuenta::query()->find($fila['cuenta_id'])
                : null;

            if ($producto === null && $cuenta === null) {
                continue;
            }

            $armados[] = new RenglonComprado(
                cantidad: trim((string) ($fila['cantidad'] ?? '1')) ?: '1',
                precioUnitario: $precio,
                alicuota: AlicuotaIva::from((int) ($fila['alicuota'] ?? AlicuotaIva::Veintiuno->value)),
                producto: $producto,
                cuenta: $cuenta,
            );
        }

        return $armados;
    }

    /**
     * @return list<Percepcion>
     */
    private function percepcionesArmadas(): array
    {
        $armadas = [];

        foreach ($this->data['percepciones'] ?? [] as $fila) {
            $importe = $this->comoMonto($fila['importe'] ?? null);

            if ($importe === null || ! $importe->esPositivo() || ! isset($fila['tipo'])) {
                continue;
            }

            $armadas[] = Percepcion::de(TipoPercepcion::from($fila['tipo']), $importe);
        }

        return $armadas;
    }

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
