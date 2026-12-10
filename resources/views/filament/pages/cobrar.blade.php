<x-filament-panels::page>
    <form wire:submit.prevent>
        {{ $this->form }}
    </form>

    @php($recibido = $this->recibido())

    @if ($recibido->esPositivo() || $this->imputado()->esPositivo())
        <x-filament::section>
            <x-slot name="heading">El recibo</x-slot>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Entra</dt>
                    <dd class="font-mono text-lg font-semibold tabular-nums">{{ $recibido->conMoneda() }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Cancela deuda</dt>
                    <dd class="font-mono text-lg font-semibold tabular-nums">{{ $this->imputado()->escrito() }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Queda como anticipo</dt>
                    <dd class="font-mono text-lg font-semibold tabular-nums">{{ $this->anticipo()->escrito() }}</dd>
                </div>
            </div>

            {{-- Imputar más de lo que entró sería cancelar deuda con plata
                 que no está: mejor decirlo antes de apretar el botón. --}}
            @if ($this->imputado()->centavos() > $recibido->centavos())
                <div class="mt-4 rounded-lg border border-danger-300 bg-danger-50 p-3 text-sm text-danger-800 dark:border-danger-700 dark:bg-danger-950/40 dark:text-danger-200">
                    Se está aplicando más de lo que entró. No se puede cancelar deuda con plata que no está.
                </div>
            @endif
        </x-filament::section>
    @endif

    @if ($this->sePuedeCobrar())
        <div class="flex justify-end">
            {{ $this->cobrarAction }}
        </div>
    @endif

    <x-filament-actions::modals />
</x-filament-panels::page>
