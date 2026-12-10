<x-filament-panels::page>
    @php
        $serie = $this->record;
        $movimientos = $serie->movimientos()->with(['depositoOrigen', 'depositoDestino', 'tercero', 'registradoPor'])->orderByDesc('id')->get();
    @endphp

    <div class="grid gap-6 lg:grid-cols-3">
        <x-filament::section class="lg:col-span-1">
            <x-slot name="heading">Dónde está</x-slot>

            <dl class="space-y-4">
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Estado</dt>
                    <dd class="mt-1">
                        <x-filament::badge :color="$serie->estado->color()">
                            {{ $serie->estado->etiqueta() }}
                        </x-filament::badge>
                    </dd>
                </div>

                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Depósito</dt>
                    <dd class="mt-1 font-medium">
                        {{ $serie->deposito?->nombre ?? 'Fuera de casa' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Cliente</dt>
                    <dd class="mt-1 font-medium">
                        {{ $serie->tercero?->razon_social ?? '—' }}
                    </dd>
                </div>

                @if ($serie->entregada_el)
                    <div>
                        <dt class="text-sm text-gray-500 dark:text-gray-400">Entregada el</dt>
                        <dd class="mt-1 font-medium">{{ $serie->entregada_el->format('d/m/Y') }}</dd>
                    </div>
                @endif
            </dl>
        </x-filament::section>

        {{-- La garantía es lo primero que se mira cuando entra un equipo al
             taller, así que va sola y dice si corre o no, sin hacer cuentas. --}}
        <x-filament::section class="lg:col-span-2">
            <x-slot name="heading">Garantía</x-slot>

            @if ($serie->garantia_hasta === null)
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Esta unidad no tiene garantía cargada.
                    @if ($serie->entregada_el === null)
                        Se calcula sola al entregarla, con los meses del producto.
                    @elseif ($serie->producto->garantia_meses === 0)
                        El producto está cargado con cero meses de garantía.
                    @endif
                </p>
            @else
                @php($dias = $serie->diasDeGarantia())
                <div class="flex flex-wrap items-baseline gap-x-4 gap-y-2">
                    <span @class([
                        'text-2xl font-semibold',
                        'text-success-600 dark:text-success-400' => $serie->enGarantia(),
                        'text-danger-600 dark:text-danger-400' => ! $serie->enGarantia(),
                    ])>
                        {{ $serie->enGarantia() ? 'En garantía' : 'Garantía vencida' }}
                    </span>
                    <span class="text-gray-500 dark:text-gray-400">
                        {{ $serie->enGarantia() ? 'Hasta el' : 'Venció el' }}
                        {{ $serie->garantia_hasta->format('d/m/Y') }}
                        @if ($dias !== null)
                            — {{ $serie->enGarantia() ? "quedan {$dias} días" : 'hace '.abs($dias).' días' }}
                        @endif
                    </span>
                </div>
            @endif
        </x-filament::section>
    </div>

    <x-filament::section class="mt-6">
        <x-slot name="heading">Todo lo que le pasó</x-slot>
        <x-slot name="description">
            {{ $movimientos->count() }} {{ $movimientos->count() === 1 ? 'movimiento' : 'movimientos' }},
            del más nuevo al más viejo. No se editan ni se borran: son la historia.
        </x-slot>

        <ol class="space-y-0">
            @foreach ($movimientos as $movimiento)
                <li class="flex gap-4 border-b border-gray-100 py-3 last:border-0 dark:border-gray-800">
                    <div class="w-24 shrink-0 font-mono text-sm text-gray-500 tabular-nums dark:text-gray-400">
                        {{ $movimiento->fecha->format('d/m/Y') }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="font-medium">{{ $movimiento->escrito() }}</div>

                        @if ($movimiento->estado_anterior)
                            <div class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">
                                {{ $movimiento->estado_anterior->etiqueta() }}
                                &rarr;
                                {{ $movimiento->estado_nuevo->etiqueta() }}
                            </div>
                        @endif

                        @if ($movimiento->notas)
                            <div class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ $movimiento->notas }}</div>
                        @endif

                        @if ($movimiento->registradoPor)
                            <div class="mt-0.5 text-xs text-gray-400 dark:text-gray-500">
                                {{ $movimiento->registradoPor->name }}
                            </div>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
    </x-filament::section>

    <x-filament-actions::modals />
</x-filament-panels::page>
