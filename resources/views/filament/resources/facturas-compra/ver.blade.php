<x-filament-panels::page>
    @php($f = $this->record)

    <div class="grid gap-6 lg:grid-cols-3">
        <x-filament::section>
            <x-slot name="heading">Proveedor</x-slot>

            <dl class="space-y-3 text-sm">
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">Razón social</dt>
                    <dd class="mt-0.5 font-medium">{{ $f->tercero->razon_social }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">Documento</dt>
                    <dd class="mt-0.5 font-mono">{{ $f->tercero->documentoEscrito() ?? '—' }}</dd>
                </div>
                @if ($f->vence_el)
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Vence el</dt>
                        <dd class="mt-0.5">{{ $f->vence_el->format('d/m/Y') }}</dd>
                    </div>
                @endif
            </dl>
        </x-filament::section>

        <x-filament::section class="lg:col-span-2">
            <x-slot name="heading">Totales</x-slot>

            <dl class="grid gap-4 sm:grid-cols-4">
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Neto</dt>
                    <dd class="font-mono text-lg font-semibold tabular-nums">{{ $f->netoMonto()->escrito() }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">IVA crédito</dt>
                    <dd class="font-mono text-lg font-semibold tabular-nums">{{ $f->ivaMonto()->escrito() }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Percepciones</dt>
                    <dd class="font-mono text-lg font-semibold tabular-nums">{{ $f->percepcionesMonto()->escrito() }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Total</dt>
                    <dd class="font-mono text-lg font-semibold tabular-nums">{{ $f->totalMonto()->conMoneda() }}</dd>
                </div>
            </dl>

            @if ($f->percepcionesCobradas->isNotEmpty())
                <div class="mt-5 border-t border-gray-100 pt-4 dark:border-gray-800">
                    <p class="mb-2 text-sm text-gray-500 dark:text-gray-400">
                        Las percepciones no son un gasto: se descuentan de los impuestos propios.
                    </p>
                    <table class="text-sm">
                        <tbody>
                            @foreach ($f->percepcionesCobradas as $p)
                                <tr>
                                    <td class="py-0.5 pr-6">{{ $p->tipo->etiqueta() }}</td>
                                    <td class="py-0.5 text-right font-mono tabular-nums">{{ $p->importeMonto()->escrito() }}</td>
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

        <table class="w-full text-sm">
            <thead class="border-b border-gray-200 text-left dark:border-gray-700">
                <tr>
                    <th class="py-2 pr-4 font-medium">Detalle</th>
                    <th class="py-2 pr-4 font-medium">Se imputó a</th>
                    <th class="py-2 pr-4 text-right font-medium">Cantidad</th>
                    <th class="py-2 pr-4 text-right font-medium">Precio</th>
                    <th class="py-2 pr-4 text-right font-medium">IVA</th>
                    <th class="py-2 text-right font-medium">Neto</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @foreach ($f->renglones as $r)
                    <tr>
                        <td class="py-2 pr-4">{{ $r->detalle }}</td>
                        <td class="py-2 pr-4 text-gray-500 dark:text-gray-400">
                            <span class="font-mono text-xs">{{ $r->cuenta?->codigo }}</span>
                            {{ $r->cuenta?->nombre }}
                        </td>
                        <td class="py-2 pr-4 text-right font-mono tabular-nums">{{ $r->cantidad }}</td>
                        <td class="py-2 pr-4 text-right font-mono tabular-nums">{{ $r->precioUnitario()->escrito() }}</td>
                        <td class="py-2 pr-4 text-right">{{ $r->alicuota->etiqueta() }}</td>
                        <td class="py-2 text-right font-mono tabular-nums">{{ $r->netoMonto()->escrito() }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if ($f->asiento)
            <div class="mt-6 border-t border-gray-100 pt-4 dark:border-gray-800">
                <a href="{{ route('filament.admin.resources.asientos.view', $f->asiento) }}"
                   class="text-sm font-medium text-primary-600 hover:underline dark:text-primary-400">
                    Ver el asiento {{ $f->asiento->numero }} que generó &rarr;
                </a>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
