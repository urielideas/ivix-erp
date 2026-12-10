<x-filament-panels::page>
    @php($a = $this->record)

    @if ($a->revertido_por_id)
        <div class="mb-6 rounded-lg border border-danger-300 bg-danger-50 p-4 text-sm text-danger-800 dark:border-danger-700 dark:bg-danger-950/40 dark:text-danger-200">
            Este asiento fue revertido por el
            <a href="{{ route('filament.admin.resources.asientos.view', $a->revertido_por_id) }}" class="font-medium underline">asiento {{ $a->revertidoPor?->numero }}</a>.
            Sigue acá porque el libro no se borra: lo que pasó queda, y al lado queda su corrección.
        </div>
    @elseif ($a->revierte_a_id)
        <div class="mb-6 rounded-lg border border-gray-300 bg-gray-50 p-4 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
            Este asiento revierte al
            <a href="{{ route('filament.admin.resources.asientos.view', $a->revierte_a_id) }}" class="font-medium underline">asiento {{ $a->revierteA?->numero }}</a>.
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-4">
        <x-filament::section class="lg:col-span-3">
            <x-slot name="heading">El asiento</x-slot>

            <dl class="grid gap-4 sm:grid-cols-4 text-sm">
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">Número</dt>
                    <dd class="mt-0.5 font-mono text-lg font-semibold">{{ $a->numero }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">Fecha</dt>
                    <dd class="mt-0.5 font-medium">{{ $a->fecha->format('d/m/Y') }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">Tipo</dt>
                    <dd class="mt-0.5">{{ $a->tipo->etiqueta() }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">Ejercicio</dt>
                    <dd class="mt-0.5">{{ $a->ejercicio ? $a->ejercicio->desde->format('d/m/Y').' al '.$a->ejercicio->hasta->format('d/m/Y') : '—' }}</dd>
                </div>
                <div class="sm:col-span-4">
                    <dt class="text-gray-500 dark:text-gray-400">Concepto</dt>
                    <dd class="mt-0.5 font-medium">{{ $a->concepto }}</dd>
                </div>
            </dl>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">De dónde salió</x-slot>

            @if ($a->origen)
                <p class="text-sm">
                    {{ method_exists($a->origen, 'escrito') ? $a->origen->escrito() : class_basename($a->origen_type) }}
                </p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    Lo generó una operación, no se cargó a mano.
                </p>
            @else
                <p class="text-sm text-gray-500 dark:text-gray-400">Cargado directamente.</p>
            @endif
        </x-filament::section>
    </div>

    <x-filament::section class="mt-6">
        <x-slot name="heading">Renglones</x-slot>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-gray-200 text-left dark:border-gray-700">
                    <tr>
                        <th class="py-2 pr-4 font-medium">Cuenta</th>
                        <th class="py-2 pr-4 font-medium">Detalle</th>
                        <th class="py-2 pr-4 text-right font-medium">Debe</th>
                        <th class="py-2 text-right font-medium">Haber</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach ($a->renglones as $r)
                        <tr>
                            <td class="py-2 pr-4">
                                <span class="font-mono text-xs text-gray-500 dark:text-gray-400">{{ $r->cuenta->codigo }}</span>
                                <span class="ml-2">{{ $r->cuenta->nombre }}</span>
                            </td>
                            <td class="py-2 pr-4 text-gray-500 dark:text-gray-400">{{ $r->detalle ?? '' }}</td>
                            <td class="py-2 pr-4 text-right font-mono tabular-nums">
                                {{ $r->esDelDebe() ? $r->importe($a->moneda)->escrito() : '' }}
                            </td>
                            <td class="py-2 text-right font-mono tabular-nums">
                                {{ $r->esDelDebe() ? '' : $r->importe($a->moneda)->escrito() }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                {{-- Los dos totales a la vista: que cuadre es la propiedad
                     que sostiene todo lo demás, así que se muestra, no se
                     promete. --}}
                <tfoot class="border-t-2 border-gray-300 font-semibold dark:border-gray-600">
                    <tr>
                        <td class="py-2 pr-4" colspan="2">Totales</td>
                        <td class="py-2 pr-4 text-right font-mono tabular-nums">{{ $a->totalDebe()->escrito() }}</td>
                        <td class="py-2 text-right font-mono tabular-nums">{{ $a->totalHaber()->escrito() }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </x-filament::section>

    <x-filament-actions::modals />
</x-filament-panels::page>
