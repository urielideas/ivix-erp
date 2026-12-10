<x-filament-panels::page>
    {{ $this->form }}

    @php($s = $this->situacion())

    @if ($s === null)
        <x-filament::section>
            <p class="text-sm text-gray-500 dark:text-gray-400">Elegí un ejercicio.</p>
        </x-filament::section>
    @else
        {{-- Si no cuadra se dice arriba, no al final de cien números. --}}
        @unless ($s->cuadra())
            <x-filament::section>
                <div class="rounded-lg bg-danger-50 p-4 text-sm text-danger-700 dark:bg-danger-500/10 dark:text-danger-400">
                    <strong>El estado no cuadra.</strong>
                    El activo difiere del pasivo más el patrimonio neto en
                    {{ $s->diferencia()->escrito() }}. Hay asientos desbalanceados o
                    cuentas con el tipo mal asignado en el plan.
                </div>
            </x-filament::section>
        @endunless

        <x-filament::section>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <div class="text-sm text-gray-500 dark:text-gray-400">Activo</div>
                    <div class="font-mono text-2xl font-bold">{{ $s->activo()->escrito() }}</div>
                </div>
                <div>
                    <div class="text-sm text-gray-500 dark:text-gray-400">Pasivo</div>
                    <div class="font-mono text-2xl font-bold">{{ $s->pasivo()->escrito() }}</div>
                </div>
                <div>
                    <div class="text-sm text-gray-500 dark:text-gray-400">Patrimonio neto</div>
                    <div @class([
                        'font-mono text-2xl font-bold',
                        'text-danger-600 dark:text-danger-400' => $s->patrimonioEsNegativo(),
                    ])>
                        {{ $s->patrimonioNeto()->escrito() }}
                    </div>
                </div>
            </div>

            @if ($s->patrimonioEsNegativo())
                <p class="mt-3 text-sm text-danger-600 dark:text-danger-400">
                    El patrimonio neto es negativo: la empresa debe más de lo que tiene.
                </p>
            @endif
        </x-filament::section>

        <div class="grid gap-6 lg:grid-cols-2">
            @foreach ([
                ['Activo', $s->renglonesDeActivo(), $s->activo()],
                ['Pasivo', $s->renglonesDePasivo(), $s->pasivo()],
            ] as [$titulo, $renglones, $total])
                <x-filament::section>
                    <x-slot name="heading">{{ $titulo }}</x-slot>

                    @if ($renglones === [])
                        <p class="text-sm text-gray-500 dark:text-gray-400">Sin saldo.</p>
                    @else
                        <table class="w-full text-sm">
                            <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                                @foreach ($renglones as $r)
                                    <tr @class(['text-gray-500 dark:text-gray-400' => $r->cuenta->regularizadora])>
                                        <td class="py-2 pr-2 font-mono text-xs text-gray-500">{{ $r->cuenta->codigo }}</td>
                                        <td class="py-2">
                                            {{ $r->cuenta->nombre }}
                                            {{-- Que reste se ve: un paréntesis dice
                                                 lo que un signo menos se pierde. --}}
                                            @if ($r->cuenta->regularizadora)
                                                <span class="text-xs">(resta)</span>
                                            @endif
                                        </td>
                                        <td class="py-2 text-right font-mono tabular-nums">
                                            @if ($r->importe->esNegativo())
                                                ({{ $r->importe->negado()->escrito() }})
                                            @else
                                                {{ $r->importe->escrito() }}
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="border-t-2 border-gray-300 font-semibold dark:border-white/20">
                                <tr>
                                    <td colspan="2" class="py-2">Total</td>
                                    <td class="py-2 text-right font-mono tabular-nums">{{ $total->escrito() }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    @endif
                </x-filament::section>
            @endforeach
        </div>

        <x-filament::section>
            <x-slot name="heading">Patrimonio neto</x-slot>

            <table class="w-full text-sm">
                <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                    @foreach ($s->renglonesDePatrimonio() as $r)
                        <tr>
                            <td class="py-2 pr-2 font-mono text-xs text-gray-500">{{ $r->cuenta->codigo }}</td>
                            <td class="py-2">{{ $r->cuenta->nombre }}</td>
                            <td class="py-2 text-right font-mono tabular-nums">{{ $r->importe->escrito() }}</td>
                        </tr>
                    @endforeach

                    {{-- El resultado del ejercicio es patrimonio aunque no se
                         haya refundido todavía. Sin esta línea el estado no
                         cierra justo cuando más se usa: antes del cierre. --}}
                    @unless ($s->resultadoDelEjercicio()->esCero())
                        <tr>
                            <td class="py-2 pr-2 font-mono text-xs text-gray-500">—</td>
                            <td class="py-2">
                                Resultado del ejercicio
                                <span class="text-xs text-gray-500">(todavía sin refundir)</span>
                            </td>
                            <td class="py-2 text-right font-mono tabular-nums">
                                {{ $s->resultadoDelEjercicio()->escrito() }}
                            </td>
                        </tr>
                    @endunless
                </tbody>
                <tfoot class="border-t-2 border-gray-300 font-semibold dark:border-white/20">
                    <tr>
                        <td colspan="2" class="py-2">Total del patrimonio neto</td>
                        <td class="py-2 text-right font-mono tabular-nums">{{ $s->patrimonioNeto()->escrito() }}</td>
                    </tr>
                </tfoot>
            </table>
        </x-filament::section>
    @endif
</x-filament-panels::page>
