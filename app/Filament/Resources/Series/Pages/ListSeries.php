<?php

namespace App\Filament\Resources\Series\Pages;

use App\Dominio\Acceso\Permiso;
use App\Dominio\Inventario\Acciones\RecibirSerie;
use App\Dominio\Inventario\Excepciones\MovimientoInvalido;
use App\Filament\Resources\Series\SerieResource;
use App\Models\Inventario\Deposito;
use App\Models\Inventario\Producto;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ListSeries extends ListRecords
{
    protected static string $resource = SerieResource::class;

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('recibir')
                ->label('Recibir unidades')
                ->icon('heroicon-o-inbox-arrow-down')
                ->visible(fn (): bool => Auth::user()?->puede(Permiso::InventarioSeriesRecibir) ?? false)
                ->schema([
                    Select::make('producto_id')
                        ->label('Producto')
                        ->options(fn (): array => Producto::query()
                            ->where('lleva_serie', true)
                            ->where('activo', true)
                            ->orderBy('nombre')
                            ->get()
                            ->mapWithKeys(fn (Producto $p): array => [$p->id => "{$p->codigo} — {$p->nombre}"])
                            ->all())
                        ->searchable()
                        ->required(),

                    Select::make('deposito_id')
                        ->label('A qué depósito entran')
                        ->options(fn (): array => Deposito::query()
                            ->where('activo', true)
                            ->orderBy('nombre')
                            ->pluck('nombre', 'id')
                            ->all())
                        ->required(),

                    DatePicker::make('fecha')
                        ->label('Fecha de la recepción')
                        ->default(now())
                        ->required(),

                    Textarea::make('numeros')
                        ->label('Números de serie, uno por renglón')
                        ->rows(8)
                        ->required()
                        ->placeholder("GS140-2026-0001\nGS140-2026-0002")
                        ->helperText(
                            'Llegan de a varios, así que se cargan de a varios. Si alguno '.
                            'está repetido no se recibe ninguno: media recepción es peor '.
                            'que ninguna, porque parece completa.',
                        )
                        ->extraInputAttributes(['class' => 'font-mono text-sm']),
                ])
                ->action(function (array $data): void {
                    $this->recibir($data);
                }),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function recibir(array $data): void
    {
        $numeros = collect(preg_split('/\r\n|\r|\n/', (string) $data['numeros']) ?: [])
            ->map(fn (string $linea): string => trim($linea))
            ->filter()
            ->values();

        if ($numeros->isEmpty()) {
            Notification::make()->title('No había ningún número para cargar')->warning()->send();

            return;
        }

        $repetidos = $numeros->duplicates();

        if ($repetidos->isNotEmpty()) {
            Notification::make()
                ->title('Hay números repetidos en la lista')
                ->body('«'.$repetidos->implode('», «').'». No se recibió nada.')
                ->danger()
                ->send();

            return;
        }

        $producto = Producto::query()->findOrFail($data['producto_id']);
        $deposito = Deposito::query()->findOrFail($data['deposito_id']);
        $fecha = CarbonImmutable::parse($data['fecha']);
        $recibir = app(RecibirSerie::class);

        try {
            // O entran todas o no entra ninguna: media recepción parece
            // completa y nadie vuelve a mirarla.
            DB::transaction(function () use ($numeros, $recibir, $producto, $deposito, $fecha): void {
                foreach ($numeros as $numero) {
                    $recibir->handle(
                        producto: $producto,
                        numero: $numero,
                        deposito: $deposito,
                        fecha: $fecha,
                        registradoPor: Auth::id(),
                    );
                }
            });
        } catch (MovimientoInvalido $problema) {
            Notification::make()
                ->title('No se recibió ninguna unidad')
                ->body($problema->getMessage())
                ->danger()
                ->persistent()
                ->send();

            return;
        }

        Notification::make()
            ->title($numeros->count() === 1 ? 'Unidad recibida' : "{$numeros->count()} unidades recibidas")
            ->body("Quedaron en {$deposito->nombre}, en stock.")
            ->success()
            ->send();
    }
}
