<x-filament-panels::page>
    @php($orden = $this->record)

    <div class="grid gap-6 lg:grid-cols-3">
        <x-filament::section>
            <x-slot name="heading">Estado</x-slot>

            <dl class="space-y-4">
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">En el circuito</dt>
                    <dd class="mt-1">
                        <x-filament::badge :color="$orden->estado->color()">
                            {{ $orden->estado->etiqueta() }}
                        </x-filament::badge>
                    </dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Cliente</dt>
                    <dd class="mt-1 font-medium">{{ $orden->tercero?->razon_social ?? '—' }}</dd>
                </div>
                {{-- El depósito de la orden es el taller donde se trabajó, que
                     no es lo mismo que dónde está el equipo ahora: una vez
                     entregado volvió al cliente. Decir «Taller de service» en
                     una orden cerrada es decir algo falso. --}}
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">
                        {{ $orden->estado->estaAbierta() ? 'Dónde está' : 'Se trabajó en' }}
                    </dt>
                    <dd class="mt-1 font-medium">{{ $orden->deposito?->nombre ?? '—' }}</dd>
                </div>

                @if (! $orden->estado->estaAbierta() && $orden->serie)
                    <div>
                        <dt class="text-sm text-gray-500 dark:text-gray-400">El equipo ahora</dt>
                        <dd class="mt-1 font-medium">
                            {{ $orden->serie->estado->etiqueta() }}
                            @if ($orden->serie->deposito)
                                — {{ $orden->serie->deposito->nombre }}
                            @endif
                        </dd>
                    </div>
                @endif
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">
                        {{ $orden->estado->estaAbierta() ? 'En el taller hace' : 'Estuvo en el taller' }}
                    </dt>
                    <dd class="mt-1 font-medium tabular-nums">{{ $orden->diasEnTaller() }} días</dd>
                </div>
                @if ($orden->entregada_el)
                    <div>
                        <dt class="text-sm text-gray-500 dark:text-gray-400">Entregada el</dt>
                        <dd class="mt-1 font-medium">{{ $orden->entregada_el->format('d/m/Y') }}</dd>
                    </div>
                @endif
            </dl>
        </x-filament::section>

        {{-- La cobertura se decidió al recibir y no cambia: por eso se dice
             acá cómo estaba la garantía ese día, y no cómo está hoy. --}}
        <x-filament::section class="lg:col-span-2">
            <x-slot name="heading">Cobertura</x-slot>

            <div class="flex flex-wrap items-baseline gap-x-4 gap-y-2">
                <span @class([
                    'text-2xl font-semibold',
                    'text-success-600 dark:text-success-400' => $orden->en_garantia,
                    'text-gray-600 dark:text-gray-300' => ! $orden->en_garantia,
                ])>
                    {{ $orden->en_garantia ? 'Entró en garantía' : 'Entró fuera de garantía' }}
                </span>
            </div>

            <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">
                Se decidió el {{ $orden->recibida_el->format('d/m/Y') }}, cuando entró el equipo,
                y no cambia después.
                @if ($orden->garantia_al_recibir)
                    La garantía {{ $orden->en_garantia ? 'vencía' : 'había vencido' }}
                    el {{ $orden->garantia_al_recibir->format('d/m/Y') }}.
                @else
                    La unidad no tenía garantía cargada.
                @endif
                @if ($orden->en_garantia)
                    No se le cobra al cliente.
                @endif
            </p>
        </x-filament::section>
    </div>

    <x-filament::section class="mt-6">
        <x-slot name="heading">Qué pasó</x-slot>

        <dl class="space-y-5">
            <div>
                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">
                    Lo que dijo el cliente
                </dt>
                <dd class="mt-1 whitespace-pre-line">{{ $orden->falla_declarada }}</dd>
            </div>

            <div>
                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Diagnóstico</dt>
                <dd class="mt-1 whitespace-pre-line">
                    {{ $orden->diagnostico ?: 'Todavía sin diagnóstico.' }}
                </dd>
            </div>

            <div>
                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Qué se hizo</dt>
                <dd class="mt-1 whitespace-pre-line">
                    {{ $orden->trabajo_realizado ?: 'Todavía sin registrar.' }}
                </dd>
            </div>
        </dl>

        @if ($orden->serie)
            <div class="mt-6 border-t border-gray-100 pt-4 dark:border-gray-800">
                <a href="{{ route('filament.admin.resources.series.view', $orden->serie) }}"
                   class="text-sm font-medium text-primary-600 hover:underline dark:text-primary-400">
                    Ver toda la historia de {{ $orden->serie->numero }} &rarr;
                </a>
            </div>
        @endif
    </x-filament::section>

    <x-filament-actions::modals />
</x-filament-panels::page>
