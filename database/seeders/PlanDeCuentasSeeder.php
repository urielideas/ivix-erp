<?php

namespace Database\Seeders;

use App\Dominio\Contabilidad\TipoCuenta;
use App\Models\Contabilidad\PlanCuenta;
use Illuminate\Database\Seeder;

/**
 * El plan de cuentas con el que arranca la empresa.
 *
 * Está armado para lo que hace IVIX: importa equipos, los vende, los instala,
 * les da garantía y servicio técnico. Por eso tiene cuentas que un plan
 * genérico no trae —provisión para garantías, gastos de garantía, costo de
 * equipos vendidos separado del de repuestos— y no tiene rubros que la
 * empresa no usa.
 *
 * Se puede correr más de una vez: busca por código y actualiza.
 */
class PlanDeCuentasSeeder extends Seeder
{
    /**
     * Cada renglón es [código, nombre, tipo, regularizadora].
     *
     * El padre sale del código: `1.1.01.001` cuelga de `1.1.01`. Es imputable
     * toda cuenta que no tenga hijas, y eso se calcula, no se escribe.
     *
     * @var list<array{0: string, 1: string, 2: TipoCuenta, 3?: bool}>
     */
    private const CUENTAS = [
        // ─────────────────────────────────────────────────────────── activo
        ['1', 'Activo', TipoCuenta::Activo],
        ['1.1', 'Activo corriente', TipoCuenta::Activo],
        ['1.1.01', 'Caja y bancos', TipoCuenta::Activo],
        ['1.1.01.001', 'Caja en pesos', TipoCuenta::Activo],
        ['1.1.01.002', 'Caja en dólares', TipoCuenta::Activo],
        ['1.1.01.003', 'Valores a depositar', TipoCuenta::Activo],
        ['1.1.01.010', 'Banco cuenta corriente en pesos', TipoCuenta::Activo],
        ['1.1.01.011', 'Banco cuenta corriente en dólares', TipoCuenta::Activo],
        ['1.1.01.020', 'Cheques de terceros en cartera', TipoCuenta::Activo],

        ['1.1.02', 'Créditos por ventas', TipoCuenta::Activo],
        ['1.1.02.001', 'Deudores por ventas', TipoCuenta::Activo],
        ['1.1.02.002', 'Deudores por ventas en dólares', TipoCuenta::Activo],
        ['1.1.02.003', 'Documentos a cobrar', TipoCuenta::Activo],
        ['1.1.02.004', 'Deudores en gestión judicial', TipoCuenta::Activo],
        ['1.1.02.090', 'Previsión para deudores incobrables', TipoCuenta::Activo, true],

        ['1.1.03', 'Otros créditos', TipoCuenta::Activo],
        ['1.1.03.001', 'IVA crédito fiscal', TipoCuenta::Activo],
        ['1.1.03.002', 'Retenciones de IVA sufridas', TipoCuenta::Activo],
        ['1.1.03.003', 'Percepciones de IVA sufridas', TipoCuenta::Activo],
        ['1.1.03.004', 'Retenciones de Ganancias sufridas', TipoCuenta::Activo],
        ['1.1.03.005', 'Percepciones de IIBB sufridas', TipoCuenta::Activo],
        ['1.1.03.006', 'Saldo a favor de IVA', TipoCuenta::Activo],
        ['1.1.03.007', 'Impuesto a los débitos y créditos a computar', TipoCuenta::Activo],
        ['1.1.03.010', 'Anticipos a proveedores', TipoCuenta::Activo],
        ['1.1.03.011', 'Anticipos al personal', TipoCuenta::Activo],
        ['1.1.03.012', 'Gastos pagados por adelantado', TipoCuenta::Activo],

        ['1.1.04', 'Bienes de cambio', TipoCuenta::Activo],
        ['1.1.04.001', 'Robots para la venta', TipoCuenta::Activo],
        ['1.1.04.002', 'Repuestos y accesorios', TipoCuenta::Activo],
        ['1.1.04.003', 'Mercadería en tránsito', TipoCuenta::Activo],
        ['1.1.04.004', 'Mercadería en consignación', TipoCuenta::Activo],
        ['1.1.04.005', 'Equipos en demostración', TipoCuenta::Activo],
        ['1.1.04.006', 'Equipos en comodato', TipoCuenta::Activo],
        ['1.1.04.090', 'Previsión para desvalorización de existencias', TipoCuenta::Activo, true],

        ['1.2', 'Activo no corriente', TipoCuenta::Activo],
        ['1.2.01', 'Bienes de uso', TipoCuenta::Activo],
        ['1.2.01.001', 'Rodados', TipoCuenta::Activo],
        ['1.2.01.002', 'Muebles y útiles', TipoCuenta::Activo],
        ['1.2.01.003', 'Equipos de computación', TipoCuenta::Activo],
        ['1.2.01.004', 'Herramientas de servicio técnico', TipoCuenta::Activo],
        ['1.2.01.005', 'Instalaciones', TipoCuenta::Activo],
        ['1.2.01.090', 'Amortización acumulada de bienes de uso', TipoCuenta::Activo, true],
        ['1.2.02', 'Activos intangibles', TipoCuenta::Activo],
        ['1.2.02.001', 'Marcas y licencias', TipoCuenta::Activo],
        ['1.2.02.002', 'Software', TipoCuenta::Activo],
        ['1.2.02.090', 'Amortización acumulada de intangibles', TipoCuenta::Activo, true],

        // ─────────────────────────────────────────────────────────── pasivo
        ['2', 'Pasivo', TipoCuenta::Pasivo],
        ['2.1', 'Pasivo corriente', TipoCuenta::Pasivo],
        ['2.1.01', 'Deudas comerciales', TipoCuenta::Pasivo],
        ['2.1.01.001', 'Proveedores locales', TipoCuenta::Pasivo],
        ['2.1.01.002', 'Proveedores del exterior', TipoCuenta::Pasivo],
        ['2.1.01.003', 'Cheques propios emitidos', TipoCuenta::Pasivo],
        ['2.1.01.004', 'Fletes y despachos a pagar', TipoCuenta::Pasivo],

        ['2.1.02', 'Cargas fiscales', TipoCuenta::Pasivo],
        ['2.1.02.001', 'IVA débito fiscal', TipoCuenta::Pasivo],
        ['2.1.02.002', 'IVA a pagar', TipoCuenta::Pasivo],
        ['2.1.02.003', 'Retenciones a depositar - Ganancias', TipoCuenta::Pasivo],
        ['2.1.02.004', 'Retenciones a depositar - IVA', TipoCuenta::Pasivo],
        ['2.1.02.005', 'Retenciones a depositar - SUSS', TipoCuenta::Pasivo],
        ['2.1.02.006', 'Percepciones a depositar - IIBB', TipoCuenta::Pasivo],
        ['2.1.02.007', 'Ingresos brutos a pagar', TipoCuenta::Pasivo],
        ['2.1.02.008', 'Impuesto a las ganancias a pagar', TipoCuenta::Pasivo],
        ['2.1.02.009', 'Derechos de importación a pagar', TipoCuenta::Pasivo],
        ['2.1.02.010', 'Retenciones a depositar - IIBB', TipoCuenta::Pasivo],

        ['2.1.03', 'Cargas sociales y remuneraciones', TipoCuenta::Pasivo],
        ['2.1.03.001', 'Sueldos a pagar', TipoCuenta::Pasivo],
        ['2.1.03.002', 'Cargas sociales a pagar', TipoCuenta::Pasivo],
        ['2.1.03.003', 'Provisión para sueldo anual complementario', TipoCuenta::Pasivo],
        ['2.1.03.004', 'Provisión para vacaciones', TipoCuenta::Pasivo],

        ['2.1.04', 'Deudas financieras', TipoCuenta::Pasivo],
        ['2.1.04.001', 'Préstamos bancarios', TipoCuenta::Pasivo],
        ['2.1.04.002', 'Tarjetas de crédito a pagar', TipoCuenta::Pasivo],
        ['2.1.04.003', 'Intereses a devengar', TipoCuenta::Pasivo, true],

        ['2.1.05', 'Otros pasivos', TipoCuenta::Pasivo],
        ['2.1.05.001', 'Anticipos de clientes', TipoCuenta::Pasivo],
        ['2.1.05.002', 'Provisión para garantías', TipoCuenta::Pasivo],
        ['2.1.05.003', 'Acreedores varios', TipoCuenta::Pasivo],
        ['2.1.05.004', 'Honorarios a pagar', TipoCuenta::Pasivo],

        ['2.2', 'Pasivo no corriente', TipoCuenta::Pasivo],
        ['2.2.01', 'Deudas de largo plazo', TipoCuenta::Pasivo],
        ['2.2.01.001', 'Préstamos bancarios a largo plazo', TipoCuenta::Pasivo],

        // ──────────────────────────────────────────────── patrimonio neto
        ['3', 'Patrimonio neto', TipoCuenta::PatrimonioNeto],
        ['3.1', 'Aportes de los propietarios', TipoCuenta::PatrimonioNeto],
        ['3.1.01', 'Capital', TipoCuenta::PatrimonioNeto],
        ['3.1.01.001', 'Capital social', TipoCuenta::PatrimonioNeto],
        ['3.1.01.002', 'Ajuste de capital', TipoCuenta::PatrimonioNeto],
        ['3.1.01.003', 'Aportes irrevocables', TipoCuenta::PatrimonioNeto],
        ['3.2', 'Resultados acumulados', TipoCuenta::PatrimonioNeto],
        ['3.2.01', 'Resultados', TipoCuenta::PatrimonioNeto],
        ['3.2.01.001', 'Resultados no asignados', TipoCuenta::PatrimonioNeto],
        ['3.2.01.002', 'Resultado del ejercicio', TipoCuenta::PatrimonioNeto],
        ['3.2.01.003', 'Reserva legal', TipoCuenta::PatrimonioNeto],

        // ──────────────────────────────────────────── resultados positivos
        ['4', 'Resultados positivos', TipoCuenta::ResultadoPositivo],
        ['4.1', 'Ventas', TipoCuenta::ResultadoPositivo],
        ['4.1.01', 'Venta de equipos', TipoCuenta::ResultadoPositivo],
        ['4.1.01.001', 'Ventas de equipos', TipoCuenta::ResultadoPositivo],
        ['4.1.02', 'Venta de repuestos', TipoCuenta::ResultadoPositivo],
        ['4.1.02.001', 'Ventas de repuestos y accesorios', TipoCuenta::ResultadoPositivo],
        ['4.1.03', 'Servicios', TipoCuenta::ResultadoPositivo],
        ['4.1.03.001', 'Servicio técnico', TipoCuenta::ResultadoPositivo],
        ['4.1.03.002', 'Instalación y puesta en marcha', TipoCuenta::ResultadoPositivo],
        ['4.1.03.003', 'Capacitación', TipoCuenta::ResultadoPositivo],
        ['4.1.03.004', 'Extensiones de garantía', TipoCuenta::ResultadoPositivo],
        ['4.1.03.005', 'Alquiler de equipos', TipoCuenta::ResultadoPositivo],
        ['4.1.09', 'Ajustes de ventas', TipoCuenta::ResultadoPositivo],
        ['4.1.09.001', 'Descuentos y bonificaciones otorgados', TipoCuenta::ResultadoPositivo, true],
        ['4.1.09.002', 'Devoluciones de ventas', TipoCuenta::ResultadoPositivo, true],

        ['4.2', 'Otros ingresos', TipoCuenta::ResultadoPositivo],
        ['4.2.01', 'Resultados financieros positivos', TipoCuenta::ResultadoPositivo],
        ['4.2.01.001', 'Intereses ganados', TipoCuenta::ResultadoPositivo],
        ['4.2.01.002', 'Diferencia de cambio positiva', TipoCuenta::ResultadoPositivo],
        ['4.2.01.003', 'RECPAM', TipoCuenta::ResultadoPositivo],
        ['4.2.02', 'Ingresos varios', TipoCuenta::ResultadoPositivo],
        ['4.2.02.001', 'Descuentos obtenidos', TipoCuenta::ResultadoPositivo],
        ['4.2.02.002', 'Recupero de gastos', TipoCuenta::ResultadoPositivo],
        ['4.2.02.003', 'Resultado por venta de bienes de uso', TipoCuenta::ResultadoPositivo],

        // ──────────────────────────────────────────── resultados negativos
        ['5', 'Resultados negativos', TipoCuenta::ResultadoNegativo],
        ['5.1', 'Costo de ventas', TipoCuenta::ResultadoNegativo],
        ['5.1.01', 'Costo de mercadería vendida', TipoCuenta::ResultadoNegativo],
        ['5.1.01.001', 'Costo de equipos vendidos', TipoCuenta::ResultadoNegativo],
        ['5.1.01.002', 'Costo de repuestos vendidos', TipoCuenta::ResultadoNegativo],
        ['5.1.02', 'Costo de servicios', TipoCuenta::ResultadoNegativo],
        ['5.1.02.001', 'Mano de obra de servicio técnico', TipoCuenta::ResultadoNegativo],
        ['5.1.02.002', 'Repuestos consumidos en servicio', TipoCuenta::ResultadoNegativo],

        ['5.2', 'Gastos de comercialización', TipoCuenta::ResultadoNegativo],
        ['5.2.01', 'Logística', TipoCuenta::ResultadoNegativo],
        ['5.2.01.001', 'Fletes y transporte', TipoCuenta::ResultadoNegativo],
        ['5.2.01.002', 'Gastos de importación y despacho', TipoCuenta::ResultadoNegativo],
        ['5.2.02', 'Fuerza de venta', TipoCuenta::ResultadoNegativo],
        ['5.2.02.001', 'Comisiones de venta', TipoCuenta::ResultadoNegativo],
        ['5.2.02.002', 'Viáticos y movilidad', TipoCuenta::ResultadoNegativo],
        ['5.2.03', 'Promoción', TipoCuenta::ResultadoNegativo],
        ['5.2.03.001', 'Publicidad y marketing', TipoCuenta::ResultadoNegativo],
        ['5.2.03.002', 'Ferias y exposiciones', TipoCuenta::ResultadoNegativo],
        ['5.2.04', 'Impuestos de comercialización', TipoCuenta::ResultadoNegativo],
        ['5.2.04.001', 'Impuesto sobre los ingresos brutos', TipoCuenta::ResultadoNegativo],
        ['5.2.05', 'Posventa', TipoCuenta::ResultadoNegativo],
        ['5.2.05.001', 'Gastos de garantía', TipoCuenta::ResultadoNegativo],
        ['5.2.05.002', 'Deudores incobrables', TipoCuenta::ResultadoNegativo],

        ['5.3', 'Gastos de administración', TipoCuenta::ResultadoNegativo],
        ['5.3.01', 'Personal', TipoCuenta::ResultadoNegativo],
        ['5.3.01.001', 'Sueldos y jornales', TipoCuenta::ResultadoNegativo],
        ['5.3.01.002', 'Cargas sociales', TipoCuenta::ResultadoNegativo],
        ['5.3.01.003', 'Indemnizaciones', TipoCuenta::ResultadoNegativo],
        ['5.3.01.004', 'Capacitación del personal', TipoCuenta::ResultadoNegativo],
        ['5.3.02', 'Servicios de terceros', TipoCuenta::ResultadoNegativo],
        ['5.3.02.001', 'Honorarios profesionales', TipoCuenta::ResultadoNegativo],
        ['5.3.02.002', 'Servicios de informática', TipoCuenta::ResultadoNegativo],
        ['5.3.03', 'Estructura', TipoCuenta::ResultadoNegativo],
        ['5.3.03.001', 'Alquileres', TipoCuenta::ResultadoNegativo],
        ['5.3.03.002', 'Servicios públicos', TipoCuenta::ResultadoNegativo],
        ['5.3.03.003', 'Seguros', TipoCuenta::ResultadoNegativo],
        ['5.3.03.004', 'Mantenimiento y reparaciones', TipoCuenta::ResultadoNegativo],
        ['5.3.03.005', 'Papelería y útiles', TipoCuenta::ResultadoNegativo],
        ['5.3.04', 'Amortizaciones', TipoCuenta::ResultadoNegativo],
        ['5.3.04.001', 'Amortización de bienes de uso', TipoCuenta::ResultadoNegativo],
        ['5.3.04.002', 'Amortización de intangibles', TipoCuenta::ResultadoNegativo],

        ['5.4', 'Resultados financieros negativos', TipoCuenta::ResultadoNegativo],
        ['5.4.01', 'Financieros', TipoCuenta::ResultadoNegativo],
        ['5.4.01.001', 'Intereses perdidos', TipoCuenta::ResultadoNegativo],
        ['5.4.01.002', 'Diferencia de cambio negativa', TipoCuenta::ResultadoNegativo],
        ['5.4.01.003', 'Gastos y comisiones bancarias', TipoCuenta::ResultadoNegativo],
        ['5.4.01.004', 'Impuesto a los débitos y créditos', TipoCuenta::ResultadoNegativo],

        ['5.5', 'Impuesto a las ganancias', TipoCuenta::ResultadoNegativo],
        ['5.5.01', 'Impuesto determinado', TipoCuenta::ResultadoNegativo],
        ['5.5.01.001', 'Impuesto a las ganancias', TipoCuenta::ResultadoNegativo],
    ];

    public function run(): void
    {
        $conHijas = $this->codigosConHijas();
        $porCodigo = [];

        foreach (self::CUENTAS as $fila) {
            [$codigo, $nombre, $tipo] = $fila;
            $padre = $this->codigoDelPadre($codigo);

            $cuenta = PlanCuenta::query()->updateOrCreate(
                ['codigo' => $codigo],
                [
                    'nombre' => $nombre,
                    'tipo' => $tipo,
                    'padre_id' => $padre !== null ? ($porCodigo[$padre] ?? null) : null,
                    'imputable' => ! in_array($codigo, $conHijas, true),
                    'regularizadora' => $fila[3] ?? false,
                    'activa' => true,
                ],
            );

            $porCodigo[$codigo] = $cuenta->id;
        }
    }

    /**
     * Los códigos que tienen al menos una cuenta colgada.
     *
     * Se calcula en lugar de escribirse: así no puede quedar una cuenta de
     * agrupación marcada como imputable por una distracción al editar la
     * lista, que es el error que descuadra el saldo de un rubro.
     *
     * Los códigos van en los valores y no en las claves: PHP convierte una
     * clave como `'1'` a entero, y entonces la comparación estricta contra la
     * cadena `'1'` da falso y los rubros principales quedan imputables.
     *
     * @return list<string>
     */
    private function codigosConHijas(): array
    {
        $padres = [];

        foreach (self::CUENTAS as [$codigo]) {
            $padre = $this->codigoDelPadre($codigo);

            if ($padre !== null) {
                $padres[] = $padre;
            }
        }

        return array_values(array_unique($padres));
    }

    private function codigoDelPadre(string $codigo): ?string
    {
        $partes = explode('.', $codigo);
        array_pop($partes);

        return $partes === [] ? null : implode('.', $partes);
    }
}
