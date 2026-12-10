<x-filament-panels::page>
    {{ $this->form }}

    @php($estado = $this->estado())

    @if ($estado === null)
        <x-filament::section>
            <p class="text-sm text-gray-500 dark:text-gray-400">Elegí un ejercicio.</p>
        </x-filament::section>
    @elseif ($estado->estaVacio())
        <x-filament::section>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                No hay ingresos ni gastos registrados entre
                {{ $estado->desde->format('d/m/Y') }} y {{ $estado->hasta->format('d/m/Y') }}.
            </p>
        </x-filament::section>
    @else
        {{-- El número que se busca va arriba, no al final de una columna. --}}
        <x-filament::section>
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <div class="text-sm text-gray-500 dark:text-gray-400">
                        {{ $estado->esGanancia() ? 'Ganancia' : ($estado->esPerdida() ? 'Pérdida' : 'Resultado') }}
                        del {{ $estado->desde->format('d/m/Y') }} al {{ $estado->hasta->format('d/m/Y') }}
                    </div>
                    <div @class([
                        'font-mono text-3xl font-bold',
                        'text-success-600 dark:text-success-400' => $estado->esGanancia(),
                        'text-danger-600 dark:text-danger-400' => $estado->esPerdida(),
                    ])>
                        {{ $estado->resultado()->escrito() }}
                    </div>
                </div>

                @if ($estado->margenPorciento() !== null)
                    <div class="text-right">
                        <div class="text-sm text-gray-500 dark:text-gray-400">De cada $100 vendidos quedan</div>
                        <div class="font-mono text-xl font-semibold">
                            {{ number_format($estado->margenPorciento(), 2, ',', '.') }}%
                        </div>
                    </div>
                @endif
            </div>
        </x-filament::section>

        <div class="grid gap-6 lg:grid-cols-2">
            <x-filament::section>
                <x-slot name="heading">Lo que entró</x-slot>

                <table class="w-full text-sm">
                    <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                        @foreach ($estado->renglonesDeIngresos() as $r)
                            <tr>
                                <td class="py-2 pr-2 font-mono text-xs text-gray-500">{{ $r->cuenta->codigo }}</td>
                                <td class="py-2">{{ $r->cuenta->nombre }}</td>
                                <td class="py-2 text-right font-mono tabular-nums">{{ $r->importe->escrito() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t-2 border-gray-300 font-semibold dark:border-white/20">
                        <tr>
                            <td colspan="2" class="py-2">Total de ingresos</td>
                            <td class="py-2 text-right font-mono tabular-nums">{{ $estado->ingresos()->escrito() }}</td>
                        </tr>
                    </tfoot>
                </table>
            </x-filament::section>

            <x-filament::section>
                <x-slot name="heading">Lo que salió</x-slot>

                <table class="w-full text-sm">
                    <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                        @foreach ($estado->renglonesDeGastos() as $r)
                            <tr>
                                <td class="py-2 pr-2 font-mono text-xs text-gray-500">{{ $r->cuenta->codigo }}</td>
                                <td class="py-2">{{ $r->cuenta->nombre }}</td>
                                <td class="py-2 text-right font-mono tabular-nums">{{ $r->importe->escrito() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t-2 border-gray-300 font-semibold dark:border-white/20">
                        <tr>
                            <td colspan="2" class="py-2">Total de gastos</td>
                            <td class="py-2 text-right font-mono tabular-nums">{{ $estado->gastos()->escrito() }}</td>
                        </tr>
                    </tfoot>
                </table>
            </x-filament::section>
        </div>
    @endif
</x-filament-panels::page>
