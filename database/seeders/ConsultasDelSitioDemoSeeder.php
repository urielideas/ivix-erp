<?php

namespace Database\Seeders;

use App\Dominio\Comercial\Acciones\RecibirConsultaDelSitio;
use App\Dominio\Comercial\ConsultaDelSitio;
use App\Dominio\Comercial\OrigenDeLaConsulta;
use App\Dominio\Comercial\RoiDelSitio;
use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Tres consultas como las que entran por el sitio, para poder ver la pantalla
 * con algo adentro.
 */
class ConsultasDelSitioDemoSeeder extends Seeder
{
    public function run(): void
    {
        $recibir = app(RecibirConsultaDelSitio::class);

        // La que llega convencida: calculó su propio ahorro.
        $recibir->handle(ConsultaDelSitio::de(
            origen: OrigenDeLaConsulta::CalculadorRoi,
            idEnElSitio: 418,
            nombre: 'Marcela Ibáñez',
            empresa: 'Shopping Alto Rosario S.A.',
            email: 'mibanez@altorosario.test',
            telefono: '+54 341 155-8820',
            mensaje: 'Tenemos 18.000 m² de pasillos. Quiero saber si entra en el presupuesto 2027.',
            recibidaEl: CarbonImmutable::parse('2026-12-08 11:42:00'),
            roi: RoiDelSitio::de(
                modelo: 'GS140',
                equipos: 3,
                ahorroMensual: Monto::de('4860000.00', Moneda::Ars),
                ahorroAnual: Monto::de('58320000.00', Moneda::Ars),
                mesesDeRecupero: '13.8',
                horasLiberadasPorMes: '1296.0',
            ),
            productoDeInteres: 'Pudu CC1',
        ));

        // La de contacto nomás: hay que llamarla para saber qué quiere.
        $recibir->handle(ConsultaDelSitio::de(
            origen: OrigenDeLaConsulta::Contacto,
            idEnElSitio: 1207,
            nombre: 'Diego Sarmiento',
            empresa: 'Clínica Santa Catalina',
            email: 'compras@santacatalina.test',
            telefono: '+54 11 4788-9012',
            mensaje: 'Nos interesa un robot de desinfección para quirófanos. ¿Tienen servicio técnico en CABA?',
            recibidaEl: CarbonImmutable::parse('2026-12-09 16:05:00'),
        ));

        // Sin empresa: la ficha va a nombre de la persona.
        $recibir->handle(ConsultaDelSitio::de(
            origen: OrigenDeLaConsulta::Concesionarios,
            idEnElSitio: 33,
            nombre: 'Laura Pittaluga',
            email: 'lpittaluga@correo.test',
            telefono: '+54 351 155-4477',
            mensaje: 'Quiero representar la marca en Córdoba. Tengo cartera en hotelería.',
            recibidaEl: CarbonImmutable::parse('2026-12-10 09:18:00'),
        ));
    }
}
