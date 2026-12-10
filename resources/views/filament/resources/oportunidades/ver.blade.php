<x-filament-panels::page>
    @php
        $o = $this->consulta();
        $contacto = $o->tercero->contactos->first();
    @endphp

    {{-- Lo primero que el vendedor tiene que saber es con qué número abrir. --}}
    @if ($o->traeCalculoDeRoi())
        <x-filament::section>
            <x-slot name="heading">Con esto llegó convencido</x-slot>
            <x-slot name="description">
                Lo calculó en el sitio. Es el número que ya tiene en la cabeza.
            </x-slot>

            <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                <div>
                    <div class="text-xs text-gray-500 dark:text-gray-400">Ahorro por mes</div>
                    <div class="font-mono text-lg font-semibold text-success-600 dark:text-success-400">
                        {{ $o->ahorroMensual()->conMoneda() }}
                    </div>
                </div>
                <div>
                    <div class="text-xs text-gray-500 dark:text-gray-400">Ahorro por año</div>
                    <div class="font-mono text-lg font-semibold">{{ $o->ahorroAnual()->conMoneda() }}</div>
                </div>
                <div>
                    <div class="text-xs text-gray-500 dark:text-gray-400">Modelo</div>
                    <div class="text-lg font-semibold">
                        {{ $o->modelo }}
                        @if ($o->equipos > 1)
                            <span class="text-sm font-normal text-gray-500">× {{ $o->equipos }}</span>
                        @endif
                    </div>
                </div>
                <div>
                    <div class="text-xs text-gray-500 dark:text-gray-400">Recupero</div>
                    <div class="text-lg font-semibold">
                        {{ $o->meses_recupero ? $o->meses_recupero.' meses' : 'no se recupera' }}
                    </div>
                </div>
            </div>

            @if ($o->horas_liberadas)
                <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">
                    Libera {{ $o->horas_liberadas }} horas de personal por mes.
                </p>
            @endif
        </x-filament::section>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        <x-filament::section>
            <x-slot name="heading">Quién consultó</x-slot>

            <dl class="space-y-3 text-sm">
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">Persona</dt>
                    <dd class="font-medium">{{ $o->nombre }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">Ficha</dt>
                    <dd class="font-medium">
                        {{ $o->tercero->razon_social }}
                        <span class="text-gray-500">({{ $o->tercero->codigo }})</span>
                    </dd>
                </div>
                @if ($o->email)
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Correo</dt>
                        <dd><a href="mailto:{{ $o->email }}" class="text-primary-600 hover:underline">{{ $o->email }}</a></dd>
                    </div>
                @endif
                @if ($o->telefono)
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Teléfono</dt>
                        <dd class="font-mono">{{ $o->telefono }}</dd>
                    </div>
                @endif
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">Qué es hoy</dt>
                    <dd class="flex flex-wrap gap-1">
                        @forelse ($o->tercero->roles as $rol)
                            <x-filament::badge :color="$rol->rol->value === 'cliente' ? 'success' : 'gray'">
                                {{ $rol->rol->etiqueta() }}
                            </x-filament::badge>
                        @empty
                            <span class="text-gray-500">sin rol</span>
                        @endforelse
                    </dd>
                </div>
            </dl>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Cómo viene</x-slot>

            <dl class="space-y-3 text-sm">
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">Estado</dt>
                    <dd>
                        <x-filament::badge :color="$o->estado->color()">{{ $o->estado->etiqueta() }}</x-filament::badge>
                    </dd>
                </div>
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">La sigue</dt>
                    <dd class="font-medium">{{ $o->asignadaA?->name ?? 'nadie todavía' }}</dd>
                </div>
                @if ($o->producto_interes)
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Preguntó por</dt>
                        <dd class="font-medium">{{ $o->producto_interes }}</dd>
                    </div>
                @endif
                @if ($o->cerrada_el)
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Cerrada</dt>
                        <dd>{{ $o->cerrada_el->format('d/m/Y H:i') }}</dd>
                    </div>
                @endif
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">Idioma de la consulta</dt>
                    <dd class="font-medium">{{ $o->idioma === 'en' ? 'Inglés' : 'Español' }}</dd>
                </div>
            </dl>
        </x-filament::section>
    </div>

    @if ($o->mensaje)
        <x-filament::section>
            <x-slot name="heading">Qué escribió</x-slot>
            <p class="whitespace-pre-line text-sm">{{ $o->mensaje }}</p>
        </x-filament::section>
    @endif

    @if ($o->notas)
        <x-filament::section>
            <x-slot name="heading">Lo que se fue anotando</x-slot>
            <p class="whitespace-pre-line text-sm">{{ $o->notas }}</p>
        </x-filament::section>
    @endif
</x-filament-panels::page>
