<x-filament-panels::page>
    <form wire:submit.prevent>
        {{ $this->form }}
    </form>

    @if ($this->neto()->esPositivo())
        <x-filament::section>
            <x-slot name="heading">Tiene que dar igual que el papel</x-slot>

            <div class="grid gap-4 sm:grid-cols-4">
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Neto</dt>
                    <dd class="font-mono text-lg font-semibold tabular-nums">{{ $this->neto()->escrito() }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">IVA</dt>
                    <dd class="font-mono text-lg font-semibold tabular-nums">{{ $this->iva()->escrito() }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Percepciones</dt>
                    <dd class="font-mono text-lg font-semibold tabular-nums">{{ $this->percepciones()->escrito() }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Total</dt>
                    <dd class="font-mono text-lg font-semibold tabular-nums">{{ $this->total()->conMoneda() }}</dd>
                </div>
            </div>

            <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">
                Si no coincide con la factura, algo está mal tipeado. Conviene
                encontrarlo ahora y no cuando no cierre la posición de IVA.
            </p>
        </x-filament::section>
    @endif

    @if ($this->sePuedeCargar())
        <div class="flex justify-end">
            {{ $this->cargarAction }}
        </div>
    @endif

    <x-filament-actions::modals />
</x-filament-panels::page>
