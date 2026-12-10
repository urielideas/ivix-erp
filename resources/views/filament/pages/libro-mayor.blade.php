<x-filament-panels::page>
    <form wire:submit.prevent>
        {{ $this->form }}
    </form>

    @php($mayor = $this->mayor())

    @if ($mayor === null)
        <x-filament::section>
            <p class="text-sm text-gray-500 dark:text-gray-400">Elegí una cuenta.</p>
        </x-filament::section>
    @else
        <x-filament::section>
            <x-slot name="heading">
                <span class="font-mono text-sm text-gray-500 dark:text-gray-400">{{ $mayor->cuenta->codigo }}</span>
                {{ $mayor->cuenta->nombre }}
            </x-slot>

            <x-slot name="description">
                Del {{ $mayor->desde->format('d/m/Y') }} al {{ $mayor->hasta->format('d/m/Y') }}
            </x-slot>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-gray-200 dark:border-gray-700">
                        <tr>
                            <th class="py-2 pr-4 text-left font-medium">Fecha</th>
                            <th class="py-2 pr-4 text-left font-medium">Asiento</th>
                            <th class="py-2 pr-4 text-left font-medium">Concepto</th>
                            <th class="py-2 pr-4 text-right font-medium">Debe</th>
                            <th class="py-2 pr-4 text-right font-medium">Haber</th>
                            <th class="py-2 text-right font-medium">Saldo</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        {{-- Lo que había antes del período: sin esto el mayor
                             arranca en cero y miente sobre la cuenta. --}}
                        <tr class="bg-gray-50 dark:bg-gray-900/40">
                            <td class="py-1.5 pr-4" colspan="5">Saldo anterior</td>
                            <td class="py-1.5 text-right font-mono tabular-nums">
                                {{ $mayor->saldoAnterior()->escrito() }} {{ $mayor->anteriorEnDebe() ? 'D' : 'A' }}
                            </td>
                        </tr>

                        @foreach ($mayor->movimientos() as $m)
                            <tr>
                                <td class="py-1.5 pr-4 whitespace-nowrap">{{ $m->asiento->fecha->format('d/m/Y') }}</td>
                                <td class="py-1.5 pr-4">
                                    <a href="{{ route('filament.admin.resources.asientos.view', $m->asiento) }}"
                                       class="font-mono text-primary-600 hover:underline dark:text-primary-400">
                                        {{ $m->asiento->numero }}
                                    </a>
                                </td>
                                <td class="py-1.5 pr-4">
                                    {{ $m->asiento->concepto }}
                                    {{-- El detalle del renglón suele repetir el
                                         concepto; mostrarlo dos veces es ruido. --}}
                                    @if ($m->detalle && ! str_contains($m->asiento->concepto, $m->detalle))
                                        <span class="text-gray-500 dark:text-gray-400">· {{ $m->detalle }}</span>
                                    @endif
                                </td>
                                <td class="py-1.5 pr-4 text-right font-mono tabular-nums">
                                    {{ $m->debe->esCero() ? '' : $m->debe->escrito() }}
                                </td>
                                <td class="py-1.5 pr-4 text-right font-mono tabular-nums">
                                    {{ $m->haber->esCero() ? '' : $m->haber->escrito() }}
                                </td>
                                <td class="py-1.5 text-right font-mono tabular-nums">{{ $m->escrito() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t-2 border-gray-300 font-semibold dark:border-gray-600">
                        <tr>
                            <td class="py-2 pr-4" colspan="3">Totales del período</td>
                            <td class="py-2 pr-4 text-right font-mono tabular-nums">{{ $mayor->totalDebe()->escrito() }}</td>
                            <td class="py-2 pr-4 text-right font-mono tabular-nums">{{ $mayor->totalHaber()->escrito() }}</td>
                            <td class="py-2 text-right font-mono tabular-nums">
                                {{ $mayor->saldoFinal()->escrito() }} {{ $mayor->finalEnDebe() ? 'D' : 'A' }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
