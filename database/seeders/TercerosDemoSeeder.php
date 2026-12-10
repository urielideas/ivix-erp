<?php

namespace Database\Seeders;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Terceros\Acciones\RegistrarTercero;
use App\Dominio\Terceros\CondicionIibb;
use App\Dominio\Terceros\CondicionIva;
use App\Dominio\Terceros\Cuit;
use App\Dominio\Terceros\Provincia;
use App\Dominio\Terceros\RolTercero;
use App\Dominio\Terceros\TerceroPedido;
use App\Dominio\Terceros\TipoDocumento;
use App\Dominio\Terceros\TipoDomicilio;
use App\Models\Terceros\Tercero;
use Illuminate\Database\Seeder;

/**
 * Terceros de ejemplo para desarrollo.
 *
 * Los CUIT son inventados pero con el verificador correcto, porque si no, no
 * pasarían la validación del dominio. No corresponden a empresas reales.
 */
class TercerosDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Tercero::query()->exists()) {
            return;
        }

        $registrar = app(RegistrarTercero::class);

        foreach ($this->fichas() as $ficha) {
            $tercero = $registrar->handle($ficha['pedido']);

            $tercero->domicilios()->create($ficha['domicilio']);

            if (isset($ficha['contacto'])) {
                $tercero->contactos()->create($ficha['contacto']);
            }
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fichas(): array
    {
        return [
            [
                'pedido' => new TerceroPedido(
                    razonSocial: 'Supermercados del Sur S.A.',
                    condicionIva: CondicionIva::ResponsableInscripto,
                    roles: [RolTercero::Cliente],
                    cuit: Cuit::de('30-71234567-1'),
                    nombreFantasia: 'Super Sur',
                    condicionIibb: CondicionIibb::ConvenioMultilateral,
                    numeroIibb: '901-123456-7',
                    limiteCredito: Monto::de('25000000.00', Moneda::Ars),
                    diasPago: 30,
                ),
                'domicilio' => [
                    'tipo' => TipoDomicilio::Legal,
                    'calle' => 'Av. Hipólito Yrigoyen',
                    'numero' => '2840',
                    'piso' => '4',
                    'localidad' => 'Lanús',
                    'provincia' => Provincia::BuenosAires,
                    'codigo_postal' => 'B1824',
                ],
                'contacto' => [
                    'nombre' => 'Mariana Acosta',
                    'cargo' => 'Jefa de compras',
                    'email' => 'compras@ejemplo.test',
                    'telefono' => '+54 11 4000-1000',
                    'es_principal' => true,
                    'recibe_comprobantes' => true,
                ],
            ],
            [
                'pedido' => new TerceroPedido(
                    razonSocial: 'Clínica Santa Lucía S.R.L.',
                    condicionIva: CondicionIva::Exento,
                    roles: [RolTercero::Cliente],
                    cuit: Cuit::de('33-12345678-0'),
                    condicionIibb: CondicionIibb::Exento,
                    diasPago: 15,
                ),
                'domicilio' => [
                    'tipo' => TipoDomicilio::Legal,
                    'calle' => 'San Martín',
                    'numero' => '455',
                    'localidad' => 'Rosario',
                    'provincia' => Provincia::SantaFe,
                    'codigo_postal' => 'S2000',
                ],
            ],
            [
                'pedido' => new TerceroPedido(
                    razonSocial: 'Taller Mecánico Rivadavia S.R.L.',
                    condicionIva: CondicionIva::ResponsableInscripto,
                    roles: [RolTercero::Cliente, RolTercero::Proveedor],
                    cuit: Cuit::de('34-56789012-2'),
                    nombreFantasia: 'Rivadavia Service',
                    condicionIibb: CondicionIibb::Local,
                    numeroIibb: '902-998877-1',
                    diasPago: 15,
                ),
                'domicilio' => [
                    'tipo' => TipoDomicilio::Comercial,
                    'calle' => 'Rivadavia',
                    'numero' => '7120',
                    'localidad' => 'Ciudad Autónoma de Buenos Aires',
                    'provincia' => Provincia::Caba,
                    'codigo_postal' => 'C1406',
                ],
            ],
            [
                'pedido' => new TerceroPedido(
                    razonSocial: 'Gausium Robotics Co., Ltd.',
                    condicionIva: CondicionIva::ProveedorDelExterior,
                    roles: [RolTercero::Proveedor],
                    documento: 'HK91440300MA5F',
                    tipoDocumento: TipoDocumento::SinIdentificar,
                    diasPago: 60,
                ),
                'domicilio' => [
                    'tipo' => TipoDomicilio::Legal,
                    'calle' => 'Nanshan District',
                    'localidad' => 'Shenzhen',
                    'provincia' => Provincia::Caba,
                    'pais' => 'China',
                    'observaciones' => 'Proveedor del exterior: la provincia no aplica.',
                ],
            ],
            [
                'pedido' => new TerceroPedido(
                    razonSocial: 'Transportes Che Flete S.A.',
                    condicionIva: CondicionIva::ResponsableInscripto,
                    roles: [RolTercero::Transportista],
                    cuit: Cuit::de('30-56789012-7'),
                    condicionIibb: CondicionIibb::ConvenioMultilateral,
                    numeroIibb: '901-556677-3',
                    diasPago: 30,
                ),
                'domicilio' => [
                    'tipo' => TipoDomicilio::Deposito,
                    'calle' => 'Ruta 8 km 60',
                    'localidad' => 'Pilar',
                    'provincia' => Provincia::BuenosAires,
                    'codigo_postal' => 'B1629',
                ],
            ],
            [
                'pedido' => new TerceroPedido(
                    razonSocial: 'Juan Pérez',
                    condicionIva: CondicionIva::ConsumidorFinal,
                    roles: [RolTercero::Cliente],
                    documento: '28.123.456',
                ),
                'domicilio' => [
                    'tipo' => TipoDomicilio::Legal,
                    'calle' => 'Belgrano',
                    'numero' => '1240',
                    'localidad' => 'Córdoba',
                    'provincia' => Provincia::Cordoba,
                    'codigo_postal' => 'X5000',
                ],
            ],
        ];
    }
}
