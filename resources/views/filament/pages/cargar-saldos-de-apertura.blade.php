<x-filament-panels::page>
    <form wire:submit.prevent>
        {{ $this->form }}

        <div class="mt-6 flex flex-wrap gap-3">
            {{ $this->revisarAction }}

            {{-- Aparece recién cuando el archivo se revisó y cuadra. --}}
            @if ($this->sePuedeCargar())
                {{ $this->cargarAction }}
            @endif
        </div>
    </form>

    @php($lectura = $this->lectura())
    @if ($lectura)
        <x-filament::section class="mt-6">
            <x-slot name="heading">Lo que dice el archivo</x-slot>

            @if (count($lectura->errores) > 0)
                <x-slot name="description">
                    No se cargó nada. Un balance a medias es peor que ninguno, porque
                    parece cargado.
                </x-slot>

                <ul class="space-y-1 text-sm text-danger-600 dark:text-danger-400">
                    @foreach ($lectura->errores as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @else
                <dl class="grid gap-4 sm:grid-cols-4">
                    <div>
                        <dt class="text-sm text-gray-500 dark:text-gray-400">Cuentas</dt>
                        <dd class="text-lg font-semibold">{{ count($lectura->saldos) }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-gray-500 dark:text-gray-400">Total al debe</dt>
                        <dd class="font-mono text-lg font-semibold">{{ $lectura->totalDebe()->escrito() }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-gray-500 dark:text-gray-400">Total al haber</dt>
                        <dd class="font-mono text-lg font-semibold">{{ $lectura->totalHaber()->escrito() }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-gray-500 dark:text-gray-400">Diferencia</dt>
                        <dd @class([
                            'font-mono text-lg font-semibold',
                            'text-success-600 dark:text-success-400' => $lectura->cuadra(),
                            'text-danger-600 dark:text-danger-400' => ! $lectura->cuadra(),
                        ])>{{ $lectura->diferencia()->escrito() }}</dd>
                    </div>
                </dl>

                <div class="mt-6 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="border-b border-gray-200 text-left dark:border-gray-700">
                            <tr>
                                <th class="py-2 pr-4 font-medium">Cuenta</th>
                                <th class="py-2 pr-4 text-right font-medium">Debe</th>
                                <th class="py-2 text-right font-medium">Haber</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach ($lectura->saldos as $saldo)
                                <tr>
                                    <td class="py-1.5 pr-4">
                                        <span class="font-mono">{{ $saldo->cuenta->codigo }}</span>
                                        <span class="text-gray-500 dark:text-gray-400">{{ $saldo->cuenta->nombre }}</span>
                                    </td>
                                    <td class="py-1.5 pr-4 text-right font-mono tabular-nums">
                                        {{ $saldo->alDebe ? $saldo->monto->escrito() : '' }}
                                    </td>
                                    <td class="py-1.5 text-right font-mono tabular-nums">
                                        {{ $saldo->alDebe ? '' : $saldo->monto->escrito() }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>
    @endif

    {{-- Sin esto los botones se dibujan pero el modal de confirmación no
         existe, y una acción que no se puede deshacer se ejecuta de una. --}}
    <x-filament-actions::modals />
</x-filament-panels::page>
