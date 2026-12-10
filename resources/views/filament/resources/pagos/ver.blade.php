<x-filament-panels::page>
    @php($p = $this->record)

    <x-filament::section>
        <x-slot name="heading">Qué pasó</x-slot>

        <dl class="grid gap-4 sm:grid-cols-4">
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">Salió</dt>
                <dd class="font-mono text-lg font-semibold tabular-nums">{{ $p->entregadoMonto()->conMoneda() }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">Se retuvo</dt>
                <dd class="font-mono text-lg font-semibold tabular-nums">{{ $p->retenidoMonto()->escrito() }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">Canceló</dt>
                <dd class="font-mono text-lg font-semibold tabular-nums">{{ $p->imputadoMonto()->escrito() }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">Quedó a cuenta</dt>
                <dd class="font-mono text-lg font-semibold tabular-nums">{{ $p->anticipoMonto()->escrito() }}</dd>
            </div>
        </dl>

        @if ($p->retenciones->isNotEmpty())
            <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">
                El proveedor canceló {{ $p->imputadoMonto()->escrito() }} pero se llevó
                {{ $p->entregadoMonto()->escrito() }}. La diferencia no es de IVIX: hay que depositarla.
            </p>
        @endif
    </x-filament::section>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <x-filament::section>
            <x-slot name="heading">Con qué se pagó</x-slot>

            <table class="w-full text-sm">
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach ($p->salidas as $s)
                        <tr>
                            <td class="py-2 pr-4">{{ $s->medio->etiqueta() }}</td>
                            <td class="py-2 pr-4 text-gray-500 dark:text-gray-400">{{ $s->cuenta?->escrito() }}</td>
                            <td class="py-2 pr-4 font-mono text-xs text-gray-500 dark:text-gray-400">{{ $s->referencia ?? '—' }}</td>
                            <td class="py-2 text-right font-mono tabular-nums">{{ $s->importeMonto()->escrito() }}</td>
                        </tr>
                    @endforeach

                    @foreach ($p->retenciones as $r)
                        <tr>
                            <td class="py-2 pr-4">{{ $r->tipo->etiqueta() }}</td>
                            <td class="py-2 pr-4 text-gray-500 dark:text-gray-400">No sale del banco</td>
                            <td class="py-2 pr-4 font-mono text-xs text-gray-500 dark:text-gray-400">{{ $r->certificado ?? '—' }}</td>
                            <td class="py-2 text-right font-mono tabular-nums">{{ $r->importeMonto()->escrito() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Qué canceló</x-slot>

            @if ($p->imputaciones->isEmpty())
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Nada todavía: quedó entero a cuenta del proveedor.
                </p>
            @else
                <table class="w-full text-sm">
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach ($p->imputaciones as $i)
                            <tr>
                                <td class="py-2 pr-4">
                                    <a href="{{ route('filament.admin.resources.facturas-compra.view', $i->factura) }}"
                                       class="font-medium text-primary-600 hover:underline dark:text-primary-400">
                                        {{ $i->factura->escrito() }}
                                    </a>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">
                                        Le queda debiendo {{ $i->factura->saldo()->escrito() }}
                                    </div>
                                </td>
                                <td class="py-2 text-right font-mono tabular-nums">{{ $i->importeMonto()->escrito() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-filament::section>
    </div>

    @if ($p->asiento)
        <x-filament::section class="mt-6">
            <a href="{{ route('filament.admin.resources.asientos.view', $p->asiento) }}"
               class="text-sm font-medium text-primary-600 hover:underline dark:text-primary-400">
                Ver el asiento {{ $p->asiento->numero }} que generó &rarr;
            </a>
        </x-filament::section>
    @endif
</x-filament-panels::page>
