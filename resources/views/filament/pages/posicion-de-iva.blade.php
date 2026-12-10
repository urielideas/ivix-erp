<x-filament-panels::page>
    <form wire:submit.prevent>
        {{ $this->form }}
    </form>

    @php($p = $this->posicion())

    @if ($p === null)
        <x-filament::section>
            <p class="text-sm text-gray-500 dark:text-gray-400">Elegí un ejercicio y un mes.</p>
        </x-filament::section>
    @else
        <x-filament::section>
            <x-slot name="heading">
                Del {{ $p->desde->format('d/m/Y') }} al {{ $p->hasta->format('d/m/Y') }}
            </x-slot>

            <table class="w-full max-w-xl text-sm">
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    <tr>
                        <td class="py-2 pr-4">Débito fiscal <span class="text-gray-500 dark:text-gray-400">· lo que se facturó</span></td>
                        <td class="py-2 text-right font-mono tabular-nums">{{ $p->debito()->escrito() }}</td>
                    </tr>
                    <tr>
                        <td class="py-2 pr-4">Crédito fiscal <span class="text-gray-500 dark:text-gray-400">· lo que se compró</span></td>
                        <td class="py-2 text-right font-mono tabular-nums">({{ $p->credito()->escrito() }})</td>
                    </tr>
                    <tr>
                        <td class="py-2 pr-4">
                            Retenciones y percepciones sufridas
                            <span class="text-gray-500 dark:text-gray-400">· ya pagado</span>
                        </td>
                        <td class="py-2 text-right font-mono tabular-nums">({{ $p->sufrido()->escrito() }})</td>
                    </tr>
                </tbody>
                <tfoot class="border-t-2 border-gray-300 dark:border-gray-600">
                    <tr>
                        <td class="py-3 pr-4 text-base font-semibold">
                            {{ $p->esSaldoAFavor() ? 'Saldo a favor' : 'A depositar' }}
                        </td>
                        <td class="py-3 text-right font-mono text-base font-semibold tabular-nums">
                            {{ $p->esSaldoAFavor() ? $p->saldoAFavor()->conMoneda() : $p->aPagar()->conMoneda() }}
                        </td>
                    </tr>
                </tfoot>
            </table>

            @if ($p->esSaldoAFavor())
                <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">
                    El crédito supera al débito: este mes no hay nada que depositar y el saldo
                    queda a favor para el próximo.
                </p>
            @endif

            <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">
                Sale de las cuentas del plan, no de los comprobantes, así que incluye también
                los ajustes que se asentaron a mano.
            </p>
        </x-filament::section>
    @endif
</x-filament-panels::page>
