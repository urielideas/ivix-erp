<x-filament-panels::page>
    @php($c = $this->record)

    {{-- Lo primero, y en rojo: un papel que parece una factura y no lo es
         trae un problema más grande que no tener el papel. --}}
    @if ($c->advertencia())
        <div class="mb-6 rounded-lg border border-danger-300 bg-danger-50 p-4 text-sm text-danger-800 dark:border-danger-700 dark:bg-danger-950/40 dark:text-danger-200">
            {{ $c->advertencia() }}
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <x-filament::section>
            <x-slot name="heading">Cliente</x-slot>

            <dl class="space-y-3 text-sm">
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">Razón social</dt>
                    <dd class="mt-0.5 font-medium">{{ $c->tercero->razon_social }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">Documento</dt>
                    <dd class="mt-0.5 font-mono">{{ $c->tercero->documentoEscrito() ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">Condición frente al IVA</dt>
                    <dd class="mt-0.5">{{ $c->tercero->condicion_iva->etiqueta() }}</dd>
                </div>
            </dl>
        </x-filament::section>

        <x-filament::section class="lg:col-span-2">
            <x-slot name="heading">Totales</x-slot>

            <dl class="grid gap-4 sm:grid-cols-3">
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Neto gravado</dt>
                    <dd class="font-mono text-lg font-semibold tabular-nums">{{ $c->netoMonto()->escrito() }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">IVA</dt>
                    <dd class="font-mono text-lg font-semibold tabular-nums">{{ $c->ivaMonto()->escrito() }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Total</dt>
                    <dd class="font-mono text-lg font-semibold tabular-nums">{{ $c->totalMonto()->conMoneda() }}</dd>
                </div>
            </dl>

            @if ($c->alicuotas->count() > 1)
                <div class="mt-5 border-t border-gray-100 pt-4 dark:border-gray-800">
                    <p class="mb-2 text-sm text-gray-500 dark:text-gray-400">IVA discriminado</p>
                    <table class="text-sm">
                        <tbody>
                            @foreach ($c->alicuotas as $a)
                                <tr>
                                    <td class="py-0.5 pr-6">{{ $a->alicuota->etiqueta() }}</td>
                                    <td class="py-0.5 pr-6 text-right font-mono tabular-nums">{{ $a->netoMonto()->escrito() }}</td>
                                    <td class="py-0.5 text-right font-mono tabular-nums">{{ $a->ivaMonto()->escrito() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>
    </div>

    <x-filament::section class="mt-6">
        <x-slot name="heading">Detalle</x-slot>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-gray-200 text-left dark:border-gray-700">
                    <tr>
                        <th class="py-2 pr-4 font-medium">Detalle</th>
                        <th class="py-2 pr-4 text-right font-medium">Cantidad</th>
                        <th class="py-2 pr-4 text-right font-medium">Precio</th>
                        <th class="py-2 pr-4 text-right font-medium">IVA</th>
                        <th class="py-2 text-right font-medium">Neto</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach ($c->renglones as $r)
                        <tr>
                            <td class="py-2 pr-4">
                                {{ $r->detalle }}
                                @if ($r->serie)
                                    <span class="ml-2 font-mono text-xs text-gray-500 dark:text-gray-400">
                                        N° {{ $r->serie->numero }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-2 pr-4 text-right font-mono tabular-nums">{{ $r->cantidad }}</td>
                            <td class="py-2 pr-4 text-right font-mono tabular-nums">{{ $r->precioUnitario()->escrito() }}</td>
                            <td class="py-2 pr-4 text-right">{{ $r->alicuota->etiqueta() }}</td>
                            <td class="py-2 text-right font-mono tabular-nums">{{ $r->netoMonto()->escrito() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($c->asiento)
            <div class="mt-6 border-t border-gray-100 pt-4 dark:border-gray-800">
                <a href="{{ route('filament.admin.resources.asientos.view', $c->asiento) }}"
                   class="text-sm font-medium text-primary-600 hover:underline dark:text-primary-400">
                    Ver el asiento {{ $c->asiento->numero }} que generó &rarr;
                </a>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
