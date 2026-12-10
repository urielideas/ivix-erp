<?php

namespace App\Filament\Pages;

use App\Dominio\Acceso\Permiso;
use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Fiscal\LetraComprobante;
use App\Dominio\Terceros\CondicionIva;
use App\Dominio\Ventas\Acciones\EmitirComprobante;
use App\Dominio\Ventas\AlicuotaIva;
use App\Dominio\Ventas\Excepciones\ComprobanteInvalido;
use App\Dominio\Ventas\RenglonFacturado;
use App\Dominio\Ventas\TipoComprobante;
use App\Dominio\Ventas\Totales;
use App\Models\Fiscal\Empresa;
use App\Models\Fiscal\PuntoVenta;
use App\Models\Inventario\Producto;
use App\Models\Inventario\Serie;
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
use Livewire\Attributes\Computed;
use UnitEnum;

/**
 * La pantalla para emitir un comprobante.
 *
 * Muestra la letra y los totales mientras se carga, antes de emitir: un
 * comprobante emitido no se toca, se corrige con una nota de crédito.
 */
class Facturar extends Page
{
    protected string $view = 'filament.pages.facturar';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    protected static string|UnitEnum|null $navigationGroup = 'Ventas';

    protected static ?string $navigationLabel = 'Facturar';

    protected static ?int $navigationSort = 1;

    /** @var array<string, mixed> */
    public array $data = [];

    public static function canAccess(): bool
    {
        return Auth::user()?->puede(Permiso::VentasEmitir) ?? false;
    }

    public function getTitle(): string
    {
        return 'Facturar';
    }

    public function mount(): void
    {
        $this->form->fill([
            'tipo' => TipoComprobante::Factura->value,
            'punto_venta_id' => PuntoVenta::query()->where('activo', true)->value('id'),
            'fecha' => CarbonImmutable::today()->toDateString(),
            'renglones' => [],
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('El comprobante')
                    ->columns(4)
                    ->schema([
                        Select::make('tipo')
                            ->label('Tipo')
                            ->options(collect(TipoComprobante::cases())
                                ->mapWithKeys(fn (TipoComprobante $t): array => [$t->value => $t->etiqueta()])
                                ->all())
                            ->required()
                            ->live(),

                        Select::make('punto_venta_id')
                            ->label('Punto de venta')
                            ->options(fn (): array => PuntoVenta::query()
                                ->where('activo', true)
                                ->get()
                                ->mapWithKeys(fn (PuntoVenta $p): array => [$p->id => $p->escrito()])
                                ->all())
                            ->required(),

                        Select::make('tercero_id')
                            ->label('Cliente')
                            ->options(fn (): array => Tercero::query()
                                ->where('activo', true)
                                ->orderBy('razon_social')
                                ->get()
                                ->mapWithKeys(fn (Tercero $t): array => [
                                    $t->id => $t->razon_social.' — '.$t->condicion_iva->etiqueta(),
                                ])
                                ->all())
                            ->searchable()
                            ->required()
                            // La letra sale de la condición de IVA del
                            // cliente, así que cambiarlo la cambia.
                            ->live(),

                        DatePicker::make('fecha')
                            ->label('Fecha')
                            ->displayFormat('d/m/Y')
                            ->required(),
                    ]),

                Section::make('Detalle')
                    ->schema([
                        Repeater::make('renglones')
                            ->label('')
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
                                    ->required()
                                    ->live()
                                    // El precio y la alícuota salen de la
                                    // ficha: tipearlos en cada factura es
                                    // pedir que alguna vez salgan mal.
                                    ->afterStateUpdated(function (?string $state, Set $set): void {
                                        $producto = $state === null
                                            ? null
                                            : Producto::query()->find($state);

                                        if ($producto === null) {
                                            return;
                                        }

                                        $set('precio', $producto->precio()?->escrito());
                                        $set('alicuota', $producto->alicuota_iva->value);
                                        $set('serie_id', null);
                                    }),

                                Select::make('serie_id')
                                    ->label('N° de serie')
                                    ->columnSpan(3)
                                    ->options(fn (Get $get): array => $this->seriesDisponibles($get('producto_id')))
                                    ->searchable()
                                    ->visible(fn (Get $get): bool => $this->llevaSerie($get('producto_id')))
                                    ->required(fn (Get $get): bool => $this->llevaSerie($get('producto_id')))
                                    ->helperText('Se entrega al cliente al emitir.'),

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
                                    ->live(onBlur: true)
                                    ->helperText('Del producto; se puede pisar.'),

                                Select::make('alicuota')
                                    ->label('IVA')
                                    ->columnSpan(2)
                                    ->options(collect(AlicuotaIva::cases())
                                        ->mapWithKeys(fn (AlicuotaIva $a): array => [$a->value => $a->etiqueta()])
                                        ->all())
                                    ->default(AlicuotaIva::Veintiuno->value)
                                    ->required(),
                            ]),
                    ]),

                Section::make('Observaciones')
                    ->collapsed()
                    ->schema([
                        Textarea::make('observaciones')
                            ->label('')
                            ->rows(2),
                    ]),
            ]);
    }

    /**
     * La letra que le corresponde a este cliente.
     *
     * Se muestra antes de emitir porque es lo que no se puede corregir
     * después sin una nota de crédito.
     */
    #[Computed]
    public function letra(): ?LetraComprobante
    {
        $cliente = $this->cliente();

        if ($cliente === null) {
            return null;
        }

        return LetraComprobante::para(
            Empresa::actual()?->condicion_iva
                ?? CondicionIva::ResponsableInscripto,
            $cliente->condicion_iva,
        );
    }

    /**
     * Los totales de lo que hay cargado ahora.
     */
    #[Computed]
    public function totales(): ?Totales
    {
        $renglones = $this->renglonesArmados();

        return $renglones === [] ? null : Totales::de($renglones, Moneda::Ars);
    }

    /**
     * Si lo que se emite va a tener validez fiscal.
     */
    public function esFiscal(): bool
    {
        return Empresa::actual()?->puedeFacturarEnFirme() ?? false;
    }

    public function emitirAction(): Action
    {
        return Action::make('emitir')
            ->label('Emitir el comprobante')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('primary')
            ->requiresConfirmation()
            ->modalHeading('Emitir el comprobante')
            ->modalDescription(function (): string {
                $totales = $this->totales();
                $letra = $this->letra()?->value ?? '?';

                return 'Se emite la '.mb_strtolower($this->tipoElegido()->etiqueta()).
                    ' «'.$letra.'» por '.($totales?->total()->conMoneda() ?? '0,00').
                    '. Un comprobante emitido no se modifica: se corrige con una nota de crédito.';
            })
            ->modalSubmitActionLabel('Emitir')
            ->action(function (): void {
                $this->emitir();
            });
    }

    public function sePuedeEmitir(): bool
    {
        return $this->cliente() !== null && $this->renglonesArmados() !== [];
    }

    private function emitir(): void
    {
        $datos = $this->form->getState();

        try {
            $comprobante = app(EmitirComprobante::class)->handle(
                tipo: $this->tipoElegido(),
                puntoVenta: PuntoVenta::query()->findOrFail($datos['punto_venta_id']),
                cliente: Tercero::query()->findOrFail($datos['tercero_id']),
                renglones: $this->renglonesArmados(),
                fecha: CarbonImmutable::parse($datos['fecha']),
                emitidoPor: Auth::id(),
                observaciones: $datos['observaciones'] ?? null,
            );
        } catch (ComprobanteInvalido $e) {
            Notification::make()
                ->danger()
                ->title('No se emitió')
                ->body($e->getMessage())
                ->persistent()
                ->send();

            return;
        }

        Notification::make()
            ->success()
            ->title('Emitido: '.$comprobante->escrito())
            ->body($comprobante->totalMonto()->conMoneda().
                ($comprobante->es_fiscal ? '' : ' — de prueba, sin validez fiscal.'))
            ->send();

        $this->redirect(
            route('filament.admin.resources.comprobantes.view', $comprobante),
            navigate: true,
        );
    }

    /**
     * @return list<RenglonFacturado>
     */
    private function renglonesArmados(): array
    {
        $armados = [];

        foreach ($this->data['renglones'] ?? [] as $fila) {
            if (($fila['producto_id'] ?? null) === null) {
                continue;
            }

            $producto = Producto::query()->find($fila['producto_id']);

            if ($producto === null) {
                continue;
            }

            $precio = $this->comoMonto($fila['precio'] ?? null);

            if ($precio === null && $producto->precio() === null) {
                continue;
            }

            $armados[] = RenglonFacturado::deProducto(
                producto: $producto,
                cantidad: trim((string) ($fila['cantidad'] ?? '1')) ?: '1',
                precio: $precio,
                alicuota: isset($fila['alicuota'])
                    ? AlicuotaIva::from((int) $fila['alicuota'])
                    : null,
                serie: isset($fila['serie_id']) && $fila['serie_id'] !== null
                    ? Serie::query()->find($fila['serie_id'])
                    : null,
            );
        }

        return $armados;
    }

    /**
     * Lee un importe escrito a la argentina: «8.000.000,00».
     *
     * Devuelve null si no se entiende, para que la pantalla no muestre un
     * total inventado a partir de algo que no es un número.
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

    private function cliente(): ?Tercero
    {
        $id = $this->data['tercero_id'] ?? null;

        return $id === null ? null : Tercero::query()->find($id);
    }

    private function tipoElegido(): TipoComprobante
    {
        return TipoComprobante::tryFrom($this->data['tipo'] ?? '')
            ?? TipoComprobante::Factura;
    }

    private function llevaSerie(mixed $productoId): bool
    {
        if ($productoId === null) {
            return false;
        }

        return (bool) Producto::query()->whereKey($productoId)->value('lleva_serie');
    }

    /**
     * @return array<int, string>
     */
    private function seriesDisponibles(mixed $productoId): array
    {
        if ($productoId === null) {
            return [];
        }

        return Serie::query()
            ->where('producto_id', $productoId)
            ->disponibles()
            ->orderBy('numero')
            ->pluck('numero', 'id')
            ->all();
    }
}
