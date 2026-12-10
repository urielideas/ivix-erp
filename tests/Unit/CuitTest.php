<?php

namespace Tests\Unit;

use App\Dominio\Terceros\Cuit;
use App\Dominio\Terceros\Excepciones\CuitInvalido;
use PHPUnit\Framework\TestCase;

class CuitTest extends TestCase
{
    public function test_acepta_un_cuit_de_empresa(): void
    {
        $cuit = Cuit::de('30712345671');

        $this->assertSame('30712345671', $cuit->numero());
    }

    public function test_acepta_un_cuit_de_persona(): void
    {
        $cuit = Cuit::de('20123456786');

        $this->assertSame('20123456786', $cuit->numero());
    }

    public function test_acepta_el_formato_con_guiones_y_espacios(): void
    {
        $this->assertSame('30712345671', Cuit::de('30-71234567-1')->numero());
        $this->assertSame('30712345671', Cuit::de('30 71234567 1')->numero());
        $this->assertSame('30712345671', Cuit::de(' 30.71234567.1 ')->numero());
    }

    /**
     * El dígito verificador es la única defensa contra un número mal tipeado:
     * sin él, un error de un dígito pasa derecho a la factura.
     */
    public function test_rechaza_un_verificador_que_no_cierra(): void
    {
        $this->expectException(CuitInvalido::class);

        Cuit::de('30712345672');
    }

    public function test_rechaza_dos_digitos_transpuestos(): void
    {
        $this->expectException(CuitInvalido::class);

        // 30-71234567-1 con el 45 dado vuelta.
        Cuit::de('30712354671');
    }

    public function test_rechaza_un_largo_distinto_de_once(): void
    {
        $this->expectException(CuitInvalido::class);

        Cuit::de('3071234567');
    }

    public function test_rechaza_lo_que_no_es_numerico(): void
    {
        $this->expectException(CuitInvalido::class);

        Cuit::de('30A12345671');
    }

    public function test_rechaza_el_vacio(): void
    {
        $this->expectException(CuitInvalido::class);

        Cuit::de('');
    }

    public function test_rechaza_un_prefijo_que_no_existe(): void
    {
        $this->expectException(CuitInvalido::class);

        // El verificador de este número cierra: lo único malo es el 99, que
        // no es un prefijo que ARCA asigne.
        Cuit::de('99100000004');
    }

    public function test_se_escribe_con_guiones(): void
    {
        $this->assertSame('30-71234567-1', Cuit::de('30712345671')->escrito());
    }

    public function test_distingue_empresa_de_persona(): void
    {
        $empresa = Cuit::de('30712345671');
        $persona = Cuit::de('27123456780');

        $this->assertTrue($empresa->esDeEmpresa());
        $this->assertFalse($empresa->esDePersona());

        $this->assertTrue($persona->esDePersona());
        $this->assertFalse($persona->esDeEmpresa());
    }

    public function test_dos_cuit_con_el_mismo_numero_son_iguales(): void
    {
        $este = Cuit::de('30-71234567-1');
        $otro = Cuit::de('30712345671');

        $this->assertTrue($este->igual($otro));
        $this->assertFalse($este->igual(Cuit::de('20123456786')));
    }

    /**
     * Cuando el resto da 10 el número no es asignable con ese prefijo: ARCA
     * usa otro (23 o 24). Aceptarlo sería inventar un CUIT que no existe.
     */
    public function test_rechaza_el_caso_en_que_el_resto_da_diez(): void
    {
        $this->expectException(CuitInvalido::class);

        // Para 20-10000000-5 el resto da 10, así que no hay dígito que lo
        // haga válido: ninguna de las once variantes existe como CUIT.
        Cuit::de('20100000057');
    }

    public function test_el_mensaje_dice_cual_es_el_numero_rechazado(): void
    {
        $this->expectExceptionMessageMatches('/30712345672/');

        Cuit::de('30712345672');
    }
}
