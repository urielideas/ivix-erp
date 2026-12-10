<x-filament-panels::page>
    {{-- Lo primero, antes de que alguien emita algo creyendo que vale. --}}
    @unless ($this->esFiscal())
        <div class="rounded-lg border border-warning-300 bg-warning-50 p-4 text-sm text-warning-800 dark:border-warning-700 dark:bg-warning-950/40 dark:text-warning-200">
            <span class="font-medium">Modo de prueba.</span>
            Todavía no está cargado el certificado de ARCA, así que lo que se emita
            acá no tiene validez fiscal. Se puede usar para probar el circuito.
        </div>
    @endunless

    <form wire:submit.prevent>
        {{ $this->form }}
    </form>

    @php($totales = $this->totales())

    @if ($totales)
        <x-filament::section>
            <x-slot name="heading">Lo que va a salir</x-slot>

            <div class="grid gap-4 sm:grid-cols-4">
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Letra</dt>
                    <dd class="text-2xl font-bold">{{ $this->letra()?->value ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Neto gravado</dt>
                    <dd class="font-mono text-lg font-semibold tabular-nums">{{ $totales->neto()->escrito() }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">IVA</dt>
                    <dd class="font-mono text-lg font-semibold tabular-nums">{{ $totales->iva()->escrito() }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Total</dt>
                    <dd class="font-mono text-lg font-semibold tabular-nums">{{ $totales->total()->conMoneda() }}</dd>
                </div>
            </div>

            @if (count($totales->porAlicuota()) > 1)
                <div class="mt-5 border-t border-gray-100 pt-4 dark:border-gray-800">
                    <p class="mb-2 text-sm text-gray-500 dark:text-gray-400">IVA discriminado</p>
                    <table class="text-sm">
                        <tbody>
                            @foreach ($totales->porAlicuota() as $codigo => $fila)
                                <tr>
                                    <td class="py-0.5 pr-6">{{ \App\Dominio\Ventas\AlicuotaIva::from($codigo)->etiqueta() }}</td>
                                    <td class="py-0.5 pr-6 text-right font-mono tabular-nums">{{ $fila['neto']->escrito() }}</td>
                                    <td class="py-0.5 text-right font-mono tabular-nums">{{ $fila['iva']->escrito() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>
    @endif

    @if ($this->sePuedeEmitir())
        <div class="flex justify-end">
            {{ $this->emitirAction }}
        </div>
    @endif

    <x-filament-actions::modals />
</x-filament-panels::page>
