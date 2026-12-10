<?php

namespace Tests\Unit;

use App\Dominio\Inventario\EstadoSerie;
use PHPUnit\Framework\TestCase;

/**
 * El ciclo de vida de una unidad física.
 *
 * Es el centro del negocio de IVIX: la garantía, el RMA y el service cuelgan
 * de dónde está cada robot y de qué le pasó antes.
 */
class EstadoSerieTest extends TestCase
{
    public function test_una_unidad_en_stock_se_puede_reservar_entregar_o_dar_de_baja(): void
    {
        $this->assertTrue(EstadoSerie::EnStock->puedePasarA(EstadoSerie::Reservada));
        $this->assertTrue(EstadoSerie::EnStock->puedePasarA(EstadoSerie::Entregada));
        $this->assertTrue(EstadoSerie::EnStock->puedePasarA(EstadoSerie::DeBaja));
    }

    /**
     * Una unidad que todavía está en el depósito no puede volver por una
     * falla: nunca salió. Si aparece ese movimiento, lo que está mal es el
     * dato, no la regla.
     */
    public function test_una_unidad_en_stock_no_puede_entrar_por_servicio(): void
    {
        $this->assertFalse(EstadoSerie::EnStock->puedePasarA(EstadoSerie::EnServicio));
    }

    public function test_una_unidad_reservada_se_libera_o_se_entrega(): void
    {
        $this->assertTrue(EstadoSerie::Reservada->puedePasarA(EstadoSerie::EnStock));
        $this->assertTrue(EstadoSerie::Reservada->puedePasarA(EstadoSerie::Entregada));
    }

    /**
     * Reservar lo que ya está en poder del cliente es prometer dos veces la
     * misma máquina.
     */
    public function test_una_unidad_entregada_no_se_puede_reservar(): void
    {
        $this->assertFalse(EstadoSerie::Entregada->puedePasarA(EstadoSerie::Reservada));
    }

    public function test_una_unidad_entregada_vuelve_por_servicio(): void
    {
        $this->assertTrue(EstadoSerie::Entregada->puedePasarA(EstadoSerie::EnServicio));
    }

    /**
     * Una unidad que vino por garantía vuelve al cliente reparada, o se queda
     * acá si se la reemplazó.
     */
    public function test_una_unidad_en_servicio_vuelve_al_cliente_o_queda_en_casa(): void
    {
        $this->assertTrue(EstadoSerie::EnServicio->puedePasarA(EstadoSerie::Entregada));
        $this->assertTrue(EstadoSerie::EnServicio->puedePasarA(EstadoSerie::EnStock));
        $this->assertTrue(EstadoSerie::EnServicio->puedePasarA(EstadoSerie::DeBaja));
    }

    /**
     * La baja es el final. Una máquina dada de baja que reaparece en stock
     * borra el motivo por el que se la dio de baja.
     */
    public function test_la_baja_es_el_final(): void
    {
        foreach (EstadoSerie::cases() as $estado) {
            $this->assertFalse(
                EstadoSerie::DeBaja->puedePasarA($estado),
                "De baja no debería poder pasar a {$estado->value}.",
            );
        }
    }

    public function test_ningun_estado_pasa_a_si_mismo(): void
    {
        foreach (EstadoSerie::cases() as $estado) {
            $this->assertFalse(
                $estado->puedePasarA($estado),
                "{$estado->value} no debería poder pasar a sí mismo.",
            );
        }
    }

    /**
     * Para el recuento y para la vista de depósito: qué unidades están
     * físicamente en nuestro poder.
     */
    public function test_sabe_cuales_estan_en_nuestro_poder(): void
    {
        $this->assertTrue(EstadoSerie::EnStock->estaEnCasa());
        $this->assertTrue(EstadoSerie::Reservada->estaEnCasa());
        $this->assertTrue(EstadoSerie::EnServicio->estaEnCasa());

        $this->assertFalse(EstadoSerie::Entregada->estaEnCasa());
        $this->assertFalse(EstadoSerie::DeBaja->estaEnCasa());
    }

    /**
     * Disponible para vender es más angosto que estar en casa: una reservada
     * está acá pero ya tiene dueño.
     */
    public function test_solo_la_que_esta_en_stock_se_puede_vender(): void
    {
        $this->assertTrue(EstadoSerie::EnStock->estaDisponible());

        foreach ([EstadoSerie::Reservada, EstadoSerie::Entregada, EstadoSerie::EnServicio, EstadoSerie::DeBaja] as $otro) {
            $this->assertFalse($otro->estaDisponible(), "{$otro->value} no debería estar disponible.");
        }
    }

    public function test_cada_estado_tiene_etiqueta_en_castellano(): void
    {
        foreach (EstadoSerie::cases() as $estado) {
            $this->assertNotSame('', trim($estado->etiqueta()));
        }
    }
}
