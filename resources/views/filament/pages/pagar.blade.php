<x-filament-panels::page>
    <form wire:submit.prevent>
        {{ $this->form }}
    </form>

    @php($entregado = $this->entregado())
    @php($retenido = $this->retenido())

    @if ($entregado->esPositivo() || $this->imputado()->esPositivo())
        <x-filament::section>
            <x-slot name="heading">La orden de pago</x-slot>

            <div class="grid gap-4 sm:grid-cols-4">
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Sale del banco</dt>
                    <dd class="font-mono text-lg font-semibold tabular-nums">{{ $entregado->conMoneda() }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Se retiene</dt>
                    <dd class="font-mono text-lg font-semibold tabular-nums">{{ $retenido->escrito() }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Cancela deuda</dt>
                    <dd class="font-mono text-lg font-semibold tabular-nums">{{ $this->imputado()->escrito() }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Queda a cuenta</dt>
                    <dd class="font-mono text-lg font-semibold tabular-nums">{{ $this->anticipo()->escrito() }}</dd>
                </div>
            </div>

            @if (! $retenido->esCero())
                <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">
                    El proveedor cancela {{ $this->imputado()->escrito() }} pero se lleva
                    {{ $entregado->escrito() }}. La diferencia no es de IVIX: hay que depositarla.
                </p>
            @endif

            {{-- Cancelar más de lo que hay entre la plata y lo retenido sería
                 saldar deuda con plata que no salió de ningún lado. --}}
            @if ($this->imputado()->centavos() > $this->disponible()->centavos())
                <div class="mt-4 rounded-lg border border-danger-300 bg-danger-50 p-3 text-sm text-danger-800 dark:border-danger-700 dark:bg-danger-950/40 dark:text-danger-200">
                    Se está cancelando más de lo que sale más lo retenido. El resto sería plata que no salió de ningún lado.
                </div>
            @endif
        </x-filament::section>
    @endif

    @if ($this->sePuedePagar())
        <div class="flex justify-end">
            {{ $this->pagarAction }}
        </div>
    @endif

    <x-filament-actions::modals />
</x-filament-panels::page>
