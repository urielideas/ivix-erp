<?php

namespace App\Dominio\Comun;

/**
 * Qué hacer con el medio centavo justo.
 *
 * El resto de los casos no se discute: por encima de la mitad sube, por
 * debajo queda. La única decisión real es el empate, y se toma explícita
 * en cada cuenta en lugar de quedar a criterio del motor.
 */
enum Redondeo
{
    /**
     * Medio centavo se aleja del cero: 0,025 → 0,03 y −0,025 → −0,03.
     *
     * Es lo que hace la práctica comercial y lo que espera ARCA en los
     * totales de un comprobante.
     */
    case HaciaArriba;

    /**
     * Medio centavo va al par: 0,025 → 0,02 y 0,035 → 0,04.
     *
     * No arrastra sesgo al promediar muchas cuentas, que es lo que
     * conviene para valuación de inventario y para prorrateos largos.
     */
    case AlPar;
}
