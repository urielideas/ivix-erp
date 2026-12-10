<x-filament-panels::page>
    <form wire:submit.prevent>
        {{ $this->form }}
    </form>

    @php($balance = $this->balance())

    @if ($balance === null)
        <x-filament::section>
            <p class="text-sm text-gray-500 dark:text-gray-400">Elegí un ejercicio.</p>
        </x-filament::section>
    @elseif ($balance->estaVacio())
        <x-filament::section>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                No hay ningún asiento registrado en ese período.
            </p>
        </x-filament::section>
    @else
        {{-- Si no cuadra se dice acá y no al final de cien renglones. --}}
        @unless ($balance->cuadra())
            <div class="rounded-lg border border-danger-300 bg-danger-50 p-4 text-sm text-danger-800 dark:border-danger-700 dark:bg-danger-950/40 dark:text-danger-200">
                <strong>El balance no cuadra.</strong>
                Hay una diferencia de {{ $balance->diferencia()->escrito() }} entre los saldos.
                Es un problema de los asientos, no del informe: conviene mirarlos antes de usar este balance.
            </div>
        @endunless

        <x-filament::section>
            <x-slot name="heading">
                Del {{ $balance->desde->format('d/m/Y') }} al {{ $balance->hasta->format('d/m/Y') }}
            </x-slot>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-gray-200 dark:border-gray-700">
                        <tr>
                            <th class="py-2 pr-4 text-left font-medium">Cuenta</th>
                            <th class="py-2 pr-4 text-right font-medium">Debe</th>
                            <th class="py-2 pr-4 text-right font-medium">Haber</th>
                            <th class="py-2 pr-4 text-right font-medium">Saldo deudor</th>
                            <th class="py-2 text-right font-medium">Saldo acreedor</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach ($balance->renglones() as $r)
                            <tr>
                                <td class="py-1.5 pr-4">
                                    <a href="{{ route('filament.admin.pages.libro-mayor') }}?cuenta={{ $r->cuenta->id }}"
                                       class="hover:underline">
                                        <span class="font-mono text-xs text-gray-500 dark:text-gray-400">{{ $r->cuenta->codigo }}</span>
                                        {{ $r->cuenta->nombre }}
                                    </a>
                                </td>
                                <td class="py-1.5 pr-4 text-right font-mono tabular-nums">{{ $r->debe->escrito() }}</td>
                                <td class="py-1.5 pr-4 text-right font-mono tabular-nums">{{ $r->haber->escrito() }}</td>
                                <td class="py-1.5 pr-4 text-right font-mono tabular-nums">
                                    {{ $r->saldoDeudor()->esCero() ? '' : $r->saldoDeudor()->escrito() }}
                                </td>
                                <td class="py-1.5 text-right font-mono tabular-nums">
                                    {{ $r->saldoAcreedor()->esCero() ? '' : $r->saldoAcreedor()->escrito() }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t-2 border-gray-300 font-semibold dark:border-gray-600">
                        <tr>
                            <td class="py-2 pr-4">Totales</td>
                            <td class="py-2 pr-4 text-right font-mono tabular-nums">{{ $balance->totalDebe()->escrito() }}</td>
                            <td class="py-2 pr-4 text-right font-mono tabular-nums">{{ $balance->totalHaber()->escrito() }}</td>
                            <td class="py-2 pr-4 text-right font-mono tabular-nums">{{ $balance->totalDeudor()->escrito() }}</td>
                            <td class="py-2 text-right font-mono tabular-nums">{{ $balance->totalAcreedor()->escrito() }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
