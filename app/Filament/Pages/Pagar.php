<?php

namespace App\Filament\Pages;

use App\Dominio\Acceso\Permiso;
use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Tesoreria\Acciones\RegistrarPago;
use App\Dominio\Tesoreria\Excepciones\PagoInvalido;
use App\Dominio\Tesoreria\ImputacionDeCompra;
use App\Dominio\Tesoreria\MedioDePago;
use App\Dominio\Tesoreria\PagoEntregado;
use App\Dominio\Tesoreria\Retencion;
use App\Dominio\Tesoreria\TipoRetencion;
use App\Models\Compras\FacturaCompra;
use App\Models\Terceros\Tercero;
use App\Models\Tesoreria\CuentaTesoreria;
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
 * La pantalla para pagarle a un proveedor.
 *
 * No es la de cobrar al revés: acá aparecen las retenciones. Lo que el
 * proveedor cancela y lo que se lleva son dos números distintos, y la
 * pantalla muestra los dos para que nadie firme el cheque equivocado.
 */
class Pagar extends Page
{
    protected string $view = 'filament.pages.pagar';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Tesorería';

    protected static ?string $navigationLabel = 'Pagar';

    protected static ?int $navigationSort = 2;

    /** @var array<string, mixed> */
    public array $data = [];

    public static function canAccess(): bool
    {
        return Auth::user()?->puede(Permiso::TesoreriaPagar) ?? false;
    }

    public function getTitle(): string
    {
        return 'Pagar a un proveedor';
    }

    public function mount(): void
    {
        $this->form->fill([
            'fecha' => CarbonImmutable::today()->toDateString(),
            'pagos' => [],
            'imputaciones' => [],
            'retenciones' => [],
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('A quién')
                    ->columns(2)
                    ->schema([
                        Select::make('tercero_id')
                            ->label('Proveedor')
                            ->options(fn (): array => Tercero::query()
                                ->where('activo', true)
                                ->orderBy('razon_social')
                                ->pluck('razon_social', 'id')
                                ->all())
                            ->searchable()
                            ->required()
                            ->live()
                            // Traer lo que se le debe al elegirlo: la cuenta
                            // no la tiene que hacer quien paga.
                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                $set('imputaciones', $this->deudaCon($state));
                            }),

                        DatePicker::make('fecha')
                            ->label('Fecha')
                            ->displayFormat('d/m/Y')
                            ->required(),
                    ]),

                Section::make('Qué se cancela')
                    ->description('Lo que se pague de más queda como anticipo a cuenta.')
                    ->schema([
                        Repeater::make('imputaciones')
                            ->hiddenLabel()
                            ->addable(false)
                            ->columns(12)
                            ->live()
                            ->schema([
                                TextInput::make('etiqueta')
                                    ->label('Factura')
                                    ->columnSpan(5)
                                    ->disabled()
                                    ->dehydrated(false),

                                TextInput::make('saldo')
                                    ->label('Se le debe')
                                    ->columnSpan(3)
                                    ->disabled()
                                    ->dehydrated(false),

                                TextInput::make('importe')
                                    ->label('Se cancela')
                                    ->columnSpan(4)
                                    ->required()
                                    ->live(onBlur: true),

                                TextInput::make('factura_compra_id')->hidden(),
                            ]),
                    ]),

                // No va colapsada: en Argentina retener es lo normal, no
                // la excepción, y lo que se esconde se olvida. Olvidarla es
                // pagar de más y quedar expuesto a la multa por no retener.
                Section::make('Retenciones')
                    ->description('Lo retenido cancela deuda igual que la plata, pero no sale del banco: hay que depositarlo.')
                    ->schema([
                        Repeater::make('retenciones')
                            ->hiddenLabel()
                            ->addActionLabel('Agregar una retención')
                            ->columns(12)
                            ->live()
                            ->schema([
                                Select::make('tipo')
                                    ->label('Tipo')
                                    ->columnSpan(5)
                                    ->options(collect(TipoRetencion::cases())
                                        ->mapWithKeys(fn (TipoRetencion $t): array => [$t->value => $t->etiqueta()])
                                        ->all())
                                    ->required(),

                                TextInput::make('importe')
                                    ->label('Importe')
                                    ->columnSpan(4)
                                    ->required()
                                    ->live(onBlur: true),

                                TextInput::make('certificado')
                                    ->label('N° de certificado')
                                    ->columnSpan(3),
                            ]),
                    ]),

                Section::make('Con qué se paga')
                    ->schema([
                        Repeater::make('pagos')
                            ->hiddenLabel()
                            ->addActionLabel('Agregar una forma de pago')
                            ->columns(12)
                            ->live()
                            ->schema([
                                Select::make('cuenta_tesoreria_id')
                                    ->label('Sale de')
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
                                    ->required()
                                    ->live(onBlur: true),

                                TextInput::make('referencia')
                                    ->label('N° / referencia')
                                    ->columnSpan(2)
                                    ->required(fn (Get $get): bool => MedioDePago::tryFrom($get('medio') ?? '')?->necesitaReferencia() ?? false),
                            ]),
                    ]),

                Section::make('Observaciones')
                    ->collapsed()
                    ->schema([Textarea::make('observaciones')->label('')->rows(2)]),
            ]);
    }

    public function entregado(): Monto
    {
        return $this->sumar($this->data['pagos'] ?? []);
    }

    public function retenido(): Monto
    {
        return $this->sumar($this->data['retenciones'] ?? []);
    }

    public function imputado(): Monto
    {
        return $this->sumar($this->data['imputaciones'] ?? []);
    }

    /**
     * Lo que cancela deuda: la plata más lo retenido.
     */
    public function disponible(): Monto
    {
        return $this->entregado()->mas($this->retenido());
    }

    public function anticipo(): Monto
    {
        $sobra = $this->disponible()->menos($this->imputado());

        return $sobra->esPositivo() ? $sobra : Monto::cero(Moneda::Ars);
    }

    public function sePuedePagar(): bool
    {
        return ($this->data['tercero_id'] ?? null) !== null
            && $this->entregado()->esPositivo();
    }

    public function pagarAction(): Action
    {
        return Action::make('pagar')
            ->label('Registrar el pago')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->requiresConfirmation()
            ->modalHeading('Registrar el pago')
            ->modalDescription(function (): string {
                $texto = 'Salen '.$this->entregado()->conMoneda().
                    ' y se cancelan '.$this->imputado()->escrito().'.';

                if (! $this->retenido()->esCero()) {
                    $texto .= ' Se retienen '.$this->retenido()->escrito().
                        ', que hay que depositar.';
                }

                return $this->anticipo()->esCero()
                    ? $texto
                    : $texto.' Quedan '.$this->anticipo()->escrito().' a cuenta.';
            })
            ->modalSubmitActionLabel('Registrar')
            ->action(function (): void {
                $this->pagar();
            });
    }

    private function pagar(): void
    {
        $datos = $this->form->getState();

        try {
            $pago = app(RegistrarPago::class)->handle(
                proveedor: Tercero::query()->findOrFail($datos['tercero_id']),
                fecha: CarbonImmutable::parse($datos['fecha']),
                pagos: $this->salidasArmadas(),
                imputaciones: $this->imputacionesArmadas(),
                retenciones: $this->retencionesArmadas(),
                registradoPor: Auth::id(),
                observaciones: $datos['observaciones'] ?? null,
            );
        } catch (PagoInvalido $e) {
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
            ->title('Registrado: '.$pago->escrito())
            ->body($pago->entregadoMonto()->conMoneda())
            ->send();

        $this->redirect(route('filament.admin.resources.pagos.view', $pago), navigate: true);
    }

    /**
     * @return list<PagoEntregado>
     */
    private function salidasArmadas(): array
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

            $armados[] = PagoEntregado::de(
                cuenta: $cuenta,
                importe: $importe,
                medio: MedioDePago::from($fila['medio'] ?? MedioDePago::Transferencia->value),
                referencia: $fila['referencia'] ?? null,
            );
        }

        return $armados;
    }

    /**
     * @return list<ImputacionDeCompra>
     */
    private function imputacionesArmadas(): array
    {
        $armadas = [];

        foreach ($this->data['imputaciones'] ?? [] as $fila) {
            $importe = $this->comoMonto($fila['importe'] ?? null);
            $factura = isset($fila['factura_compra_id'])
                ? FacturaCompra::query()->find($fila['factura_compra_id'])
                : null;

            // Un renglón en cero no es una imputación: se eligió no pagar
            // esa factura.
            if ($importe === null || $factura === null || ! $importe->esPositivo()) {
                continue;
            }

            $armadas[] = ImputacionDeCompra::de($factura, $importe);
        }

        return $armadas;
    }

    /**
     * @return list<Retencion>
     */
    private function retencionesArmadas(): array
    {
        $armadas = [];

        foreach ($this->data['retenciones'] ?? [] as $fila) {
            $importe = $this->comoMonto($fila['importe'] ?? null);

            if ($importe === null || ! $importe->esPositivo() || ! isset($fila['tipo'])) {
                continue;
            }

            $armadas[] = Retencion::de(
                TipoRetencion::from($fila['tipo']),
                $importe,
                $fila['certificado'] ?? null,
            );
        }

        return $armadas;
    }

    /**
     * Lo que se le debe al proveedor, factura por factura.
     *
     * @return list<array<string, mixed>>
     */
    private function deudaCon(?string $terceroId): array
    {
        if ($terceroId === null) {
            return [];
        }

        $filas = [];

        $facturas = FacturaCompra::query()
            ->where('tercero_id', $terceroId)
            ->with('imputaciones')
            ->orderBy('fecha')
            ->get();

        foreach ($facturas as $factura) {
            $saldo = $factura->saldo();

            if (! $saldo->esPositivo()) {
                continue;
            }

            $filas[] = [
                'factura_compra_id' => (string) $factura->id,
                'etiqueta' => $factura->escrito().' · '.$factura->fecha->format('d/m/Y'),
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
