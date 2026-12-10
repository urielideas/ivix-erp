<x-filament-panels::page>
    @php($c = $this->record)

    <div class="grid gap-6 lg:grid-cols-3">
        <x-filament::section>
            <x-slot name="heading">Totales</x-slot>

            <dl class="space-y-3 text-sm">
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">Entró</dt>
                    <dd class="font-mono text-lg font-semibold tabular-nums">{{ $c->recibidoMonto()->conMoneda() }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">Cancela deuda</dt>
                    <dd class="font-mono tabular-nums">{{ $c->imputadoMonto()->escrito() }}</dd>
                </div>
                @if ($c->anticipo()->esPositivo())
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Anticipo</dt>
                        <dd class="font-mono tabular-nums text-warning-600 dark:text-warning-400">{{ $c->anticipo()->escrito() }}</dd>
                        <dd class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            Plata del cliente que todavía no se le facturó.
                        </dd>
                    </div>
                @endif
            </dl>
        </x-filament::section>

        <x-filament::section class="lg:col-span-2">
            <x-slot name="heading">Con qué pagó</x-slot>

            <table class="w-full text-sm">
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach ($c->pagos as $p)
                        <tr>
                            <td class="py-2 pr-4">{{ $p->medio->etiqueta() }}</td>
                            <td class="py-2 pr-4 text-gray-500 dark:text-gray-400">{{ $p->cuenta?->escrito() }}</td>
                            <td class="py-2 pr-4 font-mono text-xs text-gray-500 dark:text-gray-400">{{ $p->referencia ?? '' }}</td>
                            <td class="py-2 text-right font-mono tabular-nums">{{ $p->importeMonto()->escrito() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-filament::section>
    </div>

    @if ($c->imputaciones->isNotEmpty())
        <x-filament::section class="mt-6">
            <x-slot name="heading">Qué canceló</x-slot>

            <table class="w-full text-sm">
                <thead class="border-b border-gray-200 text-left dark:border-gray-700">
                    <tr>
                        <th class="py-2 pr-4 font-medium">Comprobante</th>
                        <th class="py-2 pr-4 text-right font-medium">Se le aplicó</th>
                        <th class="py-2 text-right font-medium">Le queda debiendo</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach ($c->imputaciones as $i)
                        <tr>
                            <td class="py-2 pr-4">
                                <a href="{{ route('filament.admin.resources.comprobantes.view', $i->comprobante_id) }}"
                                   class="font-mono text-primary-600 hover:underline dark:text-primary-400">
                                    {{ $i->comprobante?->escrito() }}
                                </a>
                            </td>
                            <td class="py-2 pr-4 text-right font-mono tabular-nums">{{ $i->importeMonto()->escrito() }}</td>
                            <td class="py-2 text-right font-mono tabular-nums">
                                {{ $i->comprobante?->saldo()->escrito() }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-filament::section>
    @endif

    @if ($c->asiento)
        <div class="mt-6">
            <a href="{{ route('filament.admin.resources.asientos.view', $c->asiento) }}"
               class="text-sm font-medium text-primary-600 hover:underline dark:text-primary-400">
                Ver el asiento {{ $c->asiento->numero }} que generó &rarr;
            </a>
        </div>
    @endif
</x-filament-panels::page>
