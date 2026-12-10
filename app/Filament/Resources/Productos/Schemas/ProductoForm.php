<?php

namespace App\Filament\Resources\Productos\Schemas;

use App\Dominio\Inventario\TipoProducto;
use App\Dominio\Ventas\AlicuotaIva;
use App\Models\Contabilidad\PlanCuenta;
use App\Models\Inventario\Producto;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProductoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Qué es')
                ->schema([
                    TextInput::make('codigo')
                        ->label('Código')
                        ->required()
                        ->maxLength(40)
                        ->unique(ignoreRecord: true)
                        ->alphaDash(),

                    TextInput::make('nombre')
                        ->label('Nombre')
                        ->required()
                        ->maxLength(255)
                        ->columnSpan(2),

                    Select::make('tipo')
                        ->label('Tipo')
                        ->options(collect(TipoProducto::cases())
                            ->mapWithKeys(fn (TipoProducto $t): array => [$t->value => $t->etiqueta()])
                            ->all())
                        ->default(TipoProducto::Bien->value)
                        ->required(),

                    TextInput::make('unidad')
                        ->label('Unidad de medida')
                        ->default('unidad')
                        ->maxLength(20),

                    Textarea::make('descripcion')
                        ->label('Descripción')
                        ->rows(2)
                        ->columnSpanFull(),
                ])
                ->columns(3),

            Section::make('Seguimiento y garantía')
                ->schema([
                    Toggle::make('lleva_serie')
                        ->label('Se sigue unidad por unidad, con número de serie')
                        ->helperText(
                            'Los robots sí; los consumibles no. Una vez que hay '.
                            'movimientos cargados no se puede cambiar, porque dejaría '.
                            'stock que no se puede explicar.',
                        )
                        // El candado es por qué pasó, no por qué podría pasar.
                        ->disabled(fn (?Producto $record): bool => $record?->tieneMovimientos() ?? false),

                    TextInput::make('garantia_meses')
                        ->label('Meses de garantía')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(120)
                        ->default(0)
                        ->helperText('Se cuentan desde la entrega. En cero, el producto no lleva garantía.'),

                    Toggle::make('activo')
                        ->label('Activo')
                        ->default(true),
                ])
                ->columns(3),

            Section::make('Precio')
                ->description('Lo que se le cobra al cliente. El renglón de la factura lo toma de acá, así que no hay que tipearlo cada vez.')
                ->schema([
                    TextInput::make('precio_lista')
                        ->label('Precio de lista')
                        ->prefix('$')
                        ->numeric()
                        ->step(0.01)
                        // Se guarda en centavos y se muestra en pesos: la
                        // conversión pasa por acá y por ningún otro lado.
                        ->formatStateUsing(fn (?int $state): ?string => $state === null
                            ? null
                            : number_format($state / 100, 2, '.', ''))
                        ->dehydrateStateUsing(fn (mixed $state): ?int => $state === null || $state === ''
                            ? null
                            : (int) round(((float) $state) * 100))
                        ->helperText('Sin IVA. Dejarlo vacío obliga a escribir el precio en cada factura.'),

                    Select::make('alicuota_iva')
                        ->label('IVA que le corresponde')
                        ->options(collect(AlicuotaIva::cases())
                            ->mapWithKeys(fn (AlicuotaIva $a): array => [$a->value => $a->etiqueta()])
                            ->all())
                        ->default(AlicuotaIva::Veintiuno->value)
                        ->required(),
                ])
                ->columns(2),

            Section::make('Cuentas contables')
                ->description('Con qué cuentas se imputa cuando se vende o se compra.')
                ->schema([
                    Select::make('cuenta_venta_id')
                        ->label('Ventas')
                        ->options(self::cuentas())
                        ->searchable(),

                    Select::make('cuenta_costo_id')
                        ->label('Costo de ventas')
                        ->options(self::cuentas())
                        ->searchable(),

                    Select::make('cuenta_stock_id')
                        ->label('Stock')
                        ->options(self::cuentas())
                        ->searchable(),
                ])
                ->columns(3)
                ->collapsed(),
        ]);
    }

    /**
     * @return array<int, string>
     */
    private static function cuentas(): array
    {
        return PlanCuenta::query()
            ->where('imputable', true)
            ->where('activa', true)
            ->orderBy('codigo')
            ->get()
            ->mapWithKeys(fn (PlanCuenta $c): array => [$c->id => "{$c->codigo} — {$c->nombre}"])
            ->all();
    }
}
